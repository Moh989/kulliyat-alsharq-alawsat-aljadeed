/** Read-only checks against the active local preview; no forms or administration are submitted. */
const {chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),base='http://127.0.0.1:8000',out='/private/tmp/meuc-student-navigation-review';fs.mkdirSync(out,{recursive:true});
const report={read_only:true,checks:[],errors:[],missing:[],links:{}};
function check(v,label){if(!v)throw Error(label);report.checks.push(label);}
async function size(p,label){check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),label+' has no horizontal overflow');}
async function home(p,width,lang,height=1000){await p.setViewportSize({width,height});check((await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'})).status()===200,'Home opens '+width+' '+lang);await p.evaluate(()=>document.fonts.ready);if(width<1280)await p.locator('#menu-toggle').click();}
(async()=>{const api=await request.newContext({baseURL:base});try{
 for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
  const b=await engine.launch({headless:true,executablePath});try{const c=await b.newContext({reducedMotion:'reduce'});await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const p=await c.newPage();p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400)report.missing.push({name,url:r.url(),status:r.status()});});
   for(const width of[320,390,768,1280,1440,1920])for(const lang of['ar','en']){
    await home(p,width,lang);
    check(await p.evaluate(()=>{const rows=[...document.querySelectorAll('.meuc-nav-list > li')];const a=rows.findIndex(n=>n.querySelector(':scope > [data-department-menu]'));return rows[a+1]?.querySelector('[data-faculty-menu]')&&rows[a+2]?.querySelector('[data-student-menu]')?true:false;}),name+' administrative → faculty → students order');
    check(await p.locator('[data-faculty-menu]').count()===1&&await p.locator('[data-student-menu]').count()===1,name+' top-level groups appear once');
    await p.locator('[data-faculty-menu] > summary').click();check(await p.locator('[data-faculty-menu] a[href$="/institution/faculty"]').isVisible(),name+' faculty profiles available from top menu');check(await p.locator('[data-faculty-menu] a').count()===(lang==='ar'?6:5),name+' existing faculty destinations retained');
    await p.locator('[data-student-menu] > summary').click();await p.waitForFunction(()=>!document.querySelector('[data-faculty-menu]').open);check(await p.locator('[data-student-menu]').evaluate(n=>n.open),name+' student menu opens');
    const menu=p.locator('[data-student-menu]');check(await menu.locator('.meuc-student-menu-group').count()===4,name+' four student categories');
    const destinations=await menu.locator('.meuc-student-menu-group a').evaluateAll(nodes=>nodes.map(n=>new URL(n.href).pathname+new URL(n.href).hash));
    check(new Set(destinations).size===destinations.length&&destinations.length>=30,name+' unique student destinations');
    for(const path of['/page-detail/123','/page-detail/14','/page-detail/16','/page-detail/120','/page-detail/121','/page-detail/125','/page-detail/127','/page-detail/130','/page-detail/131','/page-detail/133','/page-detail/9','/resource/document-76-1','/resource/document-76-2','/resource/student-discipline'])check(destinations.includes(path),name+' required student destination '+path);
    check(!destinations.includes('/resource/academic-portal')&&!destinations.includes('/resource/document-76-3')&&!destinations.includes('/resource/document-76-4'),name+' staff-only resources kept out of student categories');
    await size(p,name+' menu '+width+' '+lang);if(width>=1280){const r=await menu.locator('.meuc-student-panel').boundingBox();check(r.x>=0&&r.x+r.width<=width+1&&r.y+r.height<=1001,name+' student panel stays in desktop viewport');}
    if(name==='Chrome'&&[390,1440].includes(width))await p.screenshot({path:out+'/menu-'+lang+'-'+width+'.png'});
    await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),menu.locator('.meuc-student-menu-all').click()]);check(new URL(p.url()).pathname==='/students',name+' all-student-services link opens hub');
    check(await p.locator('.meuc-student-hub > section').count()===4,name+' student hub shows all categories');const links=await p.locator('.meuc-student-hub .meuc-resource').evaluateAll(nodes=>nodes.map(n=>({url:n.href,title:n.textContent.trim()})));
    check(links.length===destinations.length,name+' hub and dropdown stay synchronized');await size(p,name+' hub '+width+' '+lang);
    const law=p.locator('.meuc-student-hub a[href$="/page-detail/133"] small');check((await law.textContent()).includes(lang==='ar'?'القانون':'Law'),name+' law timetables retain department label');
    if(name==='Chrome'&&width===390)await p.screenshot({path:out+'/hub-'+lang+'-390.png',fullPage:true});
    if(name==='Chrome'&&width===1440){report.links[lang]=links;for(const link of links){const url=new URL(link.url);check(url.origin===base,'Student hub keeps local canonical destinations');const response=await api.get(url.pathname+'?lang='+lang);check(response.status()===200,'Student destination opens '+lang+' '+url.pathname);}}
   }
   await home(p,1280,'en',720);await p.locator('[data-student-menu] > summary').click();check(await p.locator('.meuc-student-menu-all').isVisible(),name+' student shortcut visible on short desktop');await size(p,name+' short desktop');await p.keyboard.press('Escape');check(!await p.locator('[data-student-menu]').evaluate(n=>n.open),name+' Escape closes student group');
   if(name==='Chrome'){
    const plain=await b.newContext({javaScriptEnabled:false,viewport:{width:1440,height:1000}});await plain.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const q=await plain.newPage();await q.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});await q.locator('[data-student-menu] > summary').click();check(await q.locator('.meuc-student-menu-all').isVisible(),'Student group works without JavaScript');await plain.close();
   }
   await c.close();
  }finally{await b.close();}console.log(name+' faculty/student menus and student hub checked');
 }
 check(report.errors.length===0,'No JavaScript errors');check(report.missing.length===0,'No failed local responses or assets');report.passed=report.checks.length;
 }finally{await api.dispose();fs.writeFileSync('storage/app/student-navigation-browser-checks.json',JSON.stringify(report,null,2));}
 console.log(JSON.stringify({passed:report.passed,student_links:report.links.ar?.length,errors:report.errors,missing:report.missing}));
})().catch(e=>{console.error(e);process.exitCode=1});
