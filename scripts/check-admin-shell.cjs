const {chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process'),fs=require('node:fs');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Isolated QA copy required');
const report={isolated:true,checks:[],errors:[],files:[],overflows:[],overlaps:[]};
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
async function login(account){const api=await request.newContext({baseURL:base});const html=await(await api.get('/admin/login')).text();const response=await api.post('/admin/login-submit',{form:{_token:html.match(/name="_token" value="([^"]+)"/)[1],email:account.email,password:account.password},maxRedirects:0});check(response.status()===302,'Isolated '+account.role+' login');return api;}
function newAccount(role){const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));execFileSync('python3',['-c',"import sqlite3,sys; c=sqlite3.connect(sys.argv[1]); c.execute('update admins set user_type=? where id=?',(sys.argv[2],sys.argv[3])); c.commit()",root+'/database.sqlite',role,String(account.id)]);return {...account,role};}
(async()=>{
 const api=await login(newAccount('admin'));
 fs.mkdirSync('/private/tmp/meuc-admin-shell-review',{recursive:true});
 try{
 for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
  const browser=await engine.launch({executablePath,headless:true});try{
   const context=await browser.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},reducedMotion:'reduce',locale:'ar-IQ'});
   await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
   const p=await context.newPage();p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)report.files.push({name,status:r.status(),url:r.url()});});
   await p.goto(base+'/admin',{waitUntil:'domcontentloaded'});
   const destinations=await p.locator('.sidebar-menu a').evaluateAll(links=>[...new Set(links.map(a=>new URL(a.href).pathname))]);
   if(name==='Chrome')for(const path of destinations){const response=await api.get(path);check(response.status()===200,'Navigation destination '+path);}
   for(const width of[390,768,1440]){
    await p.setViewportSize({width,height:1000});
    for(const path of['/admin','/admin/post/show','/admin/post/create','/admin/content/home','/admin/content/links','/admin/content/chat','/admin/home-slider','/admin/department-sliders','/admin/faculty','/admin/editorial/revisions']){
     check((await p.goto(base+path,{waitUntil:'domcontentloaded'})).status()===200,name+' '+width+' '+path);
     await p.evaluate(()=>document.fonts.ready);
     if(path==='/admin/post/create'){await p.waitForFunction(()=>document.querySelectorAll('.note-editor').length===2);check(true,name+' rich text editors initialize');}
     if(path==='/admin/home-slider'){
      await p.waitForFunction(()=>document.querySelector('#studio-preview')?.contentDocument?.querySelector('.meuc-hero'));
      check(true,name+' slider live preview renders');
     }
     const dims=await p.evaluate(()=>({width:innerWidth,scrollWidth:document.documentElement.scrollWidth,header:document.querySelector('.main-navbar').getBoundingClientRect().bottom,heading:document.querySelector('.section-header').getBoundingClientRect().top,headingWidth:document.querySelector('.section-header').getBoundingClientRect().width,main:document.querySelector('.main-content').getBoundingClientRect().toJSON()}));
     if(dims.scrollWidth>width+1)report.overflows.push({name,path,...dims});if(dims.heading<dims.header)report.overlaps.push({name,path,...dims});
     if(name==='Chrome'&&[390,1440].includes(width)&&['/admin','/admin/post/show','/admin/home-slider','/admin/content/home'].includes(path))await p.screenshot({path:'/private/tmp/meuc-admin-shell-review/'+name+'-'+width+'-'+(path.split('/').filter(Boolean).slice(1).join('-')||'overview')+'.png',fullPage:true});
    }
    await p.goto(base+'/admin/content/chat',{waitUntil:'domcontentloaded'});
    const menu=p.locator('[data-admin-menu-toggle]');
    if(width<=1050){
     check(await menu.getAttribute('aria-expanded')==='false',name+' mobile menu starts closed '+width);await menu.click();
     await p.waitForFunction(()=>document.querySelector('#admin-sidebar').getBoundingClientRect().right<=innerWidth+1);
     check(await p.locator('#admin-main').evaluate(el=>el.inert),name+' background inert while menu open');
     check(await p.locator('#admin-nav-search').evaluate(el=>el===document.activeElement),name+' menu search focused');
    }else{await menu.click();check(await menu.getAttribute('aria-expanded')==='false',name+' desktop sidebar hides');await menu.click();check(await menu.getAttribute('aria-expanded')==='true',name+' desktop sidebar restores');}
    const search=p.locator('#admin-nav-search');await search.fill('الاوائل');check(await p.locator('[data-admin-nav-item]:visible').count()===1,name+' Arabic normalized navigation search '+width);check(await p.locator('[data-admin-nav-item]:visible a').getAttribute('href')===base+'/admin/top-student/show',name+' search returns correct tool');
    await search.fill('تجربة غير موجودة xyz');check(await p.locator('[data-admin-search-empty]').isVisible(),name+' empty navigation search state');await p.locator('[data-admin-search-clear]').click();check(!(await p.locator('[data-admin-search-empty]').isVisible()),name+' clear restores navigation');
    if(width<=1050){
     await p.keyboard.press('Escape');check(await menu.getAttribute('aria-expanded')==='false',name+' Escape closes mobile menu');check(await menu.evaluate(el=>el===document.activeElement),name+' focus restored');
     await p.locator('[data-admin-search-trigger]').click();check(await search.evaluate(el=>el===document.activeElement),name+' header search opens mobile navigation');
     await p.locator('.admin-mobile-close').click();check(!(await p.locator('#admin-main').evaluate(el=>el.inert)),name+' background restored');
     await menu.click();await p.locator('.admin-menu-backdrop').click({position:{x:10,y:500}});check(await menu.getAttribute('aria-expanded')==='false',name+' backdrop closes mobile menu');
    }
    await p.locator('.admin-account-toggle').click();check(await p.locator('.admin-account .dropdown-menu').isVisible(),name+' account dropdown works '+width);await p.keyboard.press('Escape');
   }
   if(name==='Chrome'){
    for(const width of[320,1050,1051,1920]){await p.setViewportSize({width,height:900});await p.goto(base+'/admin',{waitUntil:'domcontentloaded'});check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),name+' boundary width '+width);check((await p.locator('[data-admin-menu-toggle]').getAttribute('aria-expanded'))===(width<=1050?'false':'true'),name+' responsive breakpoint '+width);}
    await p.setViewportSize({width:1440,height:1000});await p.keyboard.press('Control+k');check(await searchFocused(p),name+' keyboard tool search');
   }
   await context.close();
  }finally{await browser.close();}
  console.log(name+' layout and interactions checked');
 }
 // Menus and compact workspace tabs must match the existing editorial permissions.
 for(const role of['publisher','auditor']){
  const roleApi=await login(newAccount(role));try{
   const html=await(await roleApi.get('/admin/editorial')).text();check(!html.includes('href="'+base+'/admin/setting"'),role+' settings not exposed');check(html.includes('href="'+base+'/admin/faculty"'),role+' faculty accessible');
   const home=await roleApi.get('/admin',{maxRedirects:0});check(home.status()===302&&home.headers().location.endsWith('/admin/editorial'),role+' existing editorial landing preserved');
   const contact=await roleApi.get('/admin/content/contact');check(contact.status()===(role==='auditor'?200:403),role+' existing contact permissions');
   if(role==='auditor'){const content=await(await roleApi.get('/admin/content/contact')).text();const tabs=content.match(/<nav class="meuc-content-tabs[^\"]*"[\s\S]*?<\/nav>/)[0];check(!tabs.includes('/admin/content/bindings')&&!tabs.includes('/admin/content/chat')&&!tabs.includes('/admin/ministry/feedback'),'Auditor compact tabs contain authorized destinations only');}
  }finally{await roleApi.dispose();}
 }
 check(report.errors.length===0,'No JavaScript errors across three engines');check(report.files.length===0,'All local assets load');check(report.overflows.length===0,'No document overflow across tested pages and viewports');check(report.overlaps.length===0,'Header and page heading remain separate');
 report.passed=report.checks.length;fs.writeFileSync('storage/app/admin-shell-browser-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify({passed:report.passed,errors:report.errors,files:report.files,overflows:report.overflows,overlaps:report.overlaps}));
 }finally{await api.dispose();}
})().catch(e=>{console.error(e);fs.writeFileSync('storage/app/admin-shell-browser-checks.json',JSON.stringify(report,null,2));console.error(JSON.stringify({checks:report.checks.length,errors:report.errors,files:report.files,overflows:report.overflows,overlaps:report.overlaps}));process.exitCode=1;});
async function searchFocused(p){return p.locator('#admin-nav-search').evaluate(el=>document.activeElement===el);}
