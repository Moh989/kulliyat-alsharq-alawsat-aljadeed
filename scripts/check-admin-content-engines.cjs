/** Read/write checks are confined to the marked QA clone on port 8001. */
const {firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Isolated QA copy required');
const report={checks:[],errors:[],badFiles:[],overflows:[],isolated:true};
const feeId=JSON.parse(execFileSync('python3',['-c',"import sqlite3,json,sys; c=sqlite3.connect(sys.argv[1]); print(json.dumps(c.execute(\"select id from institutional_resources where kind='admissions' and metadata like '%fee_rows%' order by id desc limit 1\").fetchone()[0]))",root+'/database.sqlite'],{encoding:'utf8'}));
const feeEditor='/admin/ministry/resources/'+feeId+'/edit';
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
(async()=>{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const api=await request.newContext({baseURL:base});
 const login=await(await api.get('/admin/login')).text(),token=login.match(/name="_token" value="([^"]+)"/)[1];
 check((await api.post('/admin/login-submit',{form:{_token:token,email:account.email,password:account.password},maxRedirects:0})).status()===302,'Isolated admin signs in');
 try{
 for(const [name,engine,executablePath]of[
  ['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],
  ['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']
 ]){
  const browser=await engine.launch({executablePath,headless:true});
  try{
   const context=await browser.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
   await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
   const p=await context.newPage();p.on('pageerror',e=>report.errors.push({name,message:e.message}));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)report.badFiles.push({name,url:r.url(),status:r.status()});});
   const ready=()=>p.waitForFunction(()=>document.querySelectorAll('.note-editor').length===2);
   check((await p.goto(base+'/admin/ministry/resources/new')).status()===200,name+' resource editor opens');await ready();
   const editor=p.locator('.note-editor').first();await editor.getByRole('button',{name:'تنسيق',exact:true}).click();check(await editor.locator('.note-style .dropdown-menu').isVisible(),name+' formatting menu opens');await p.keyboard.press('Escape');
   const marker='FORMAT-'+name+'-'+Date.now();
   await p.locator('#title-ar').fill('فحص تنسيق '+marker);await p.locator('#title-en').fill(marker);
   await p.evaluate(marker=>{
    const fields=window.jQuery('[data-content-editor]');
    fields.eq(0).summernote('code','<p dir="rtl" style="text-align: center"><strong>'+marker+'</strong></p><p><img src="/uploads/favicon.png" alt="test" style="float: right; width: 50%"></p>');
    fields.eq(1).summernote('code','<p dir="ltr" style="text-align: left">'+marker+'</p>');
   },marker);
   await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'حفظ المادة',exact:true}).click()]);await ready();
   const content=await p.evaluate(()=>window.jQuery('[data-content-editor]').first().summernote('code'));
   check(content.includes(marker)&&content.includes('text-align: center')&&content.includes('dir="rtl"')&&content.includes('<strong>'),name+' text alignment, direction and bold persist after saving');
   check(content.includes('width: 50%')&&content.includes('float: right'),name+' picture sizing and alignment persist');
   const editorUrl=new URL(p.url()).pathname;
   for(const width of[390,1440]){
    await p.setViewportSize({width,height:1000});
    for(const url of['/admin/content','/admin/content/home','/admin/content/bindings','/admin/content/directory','/admin/content/contact',editorUrl,feeEditor,'/faq?lang=ar','/?lang=ar','/institution/faculty?lang=en']){
     check((await p.goto(base+url,{waitUntil:'domcontentloaded'})).status()===200,name+' '+width+' '+url);await p.evaluate(()=>document.fonts.ready);
     if(url.includes('/resources/'))await ready();if(url.endsWith('/home'))await p.waitForFunction(()=>document.querySelectorAll('.note-editor').length===10);
     const sw=await p.evaluate(()=>document.documentElement.scrollWidth);if(sw>width+1)report.overflows.push({name,width,url,scrollWidth:sw});
     if(width===390&&url===feeEditor)await p.screenshot({path:'/private/tmp/meuc-admin-content-review/'+name+'-390-fee-editor.png',fullPage:true});
    }
   }
   await p.goto(base+'/admin/setting#home-video-settings');check(await p.locator('#home-video-settings').count()===1,name+' main video shortcut reaches its form');
  }finally{await browser.close();}
 }
 check(report.errors.length===0,'No JavaScript errors');check(report.badFiles.length===0,'No failed local assets');check(report.overflows.length===0,'No horizontal document overflow');
 report.passed=report.checks.length;fs.writeFileSync('storage/app/admin-content-engines-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{await api.dispose();}
})().catch(error=>{console.error(error);console.error(JSON.stringify(report,null,2));process.exitCode=1;});
