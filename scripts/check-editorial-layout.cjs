const{chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const{execFileSync}=require('node:child_process'),fs=require('node:fs');const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Isolated QA root required');
const report={checks:[],errors:[],badFiles:[],overflows:[],overlaps:[],isolated:true};function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
const ids=JSON.parse(execFileSync('python3',['-c',"import sqlite3,json,sys; c=sqlite3.connect(sys.argv[1]); r=c.execute('select id,request_id from content_revisions where request_id is not null order by id desc limit 1').fetchone(); print(json.dumps(r))",root+'/database.sqlite'],{encoding:'utf8'}));
(async()=>{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));const api=await request.newContext({baseURL:base});
 const html=await(await api.get('/admin/login')).text();await api.post('/admin/login-submit',{form:{_token:html.match(/name="_token" value="([^"]+)"/)[1],email:account.email,password:account.password},maxRedirects:0});
 try{
  for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
   const b=await engine.launch({executablePath,headless:true});try{
    const context=await b.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},reducedMotion:'reduce',locale:'ar-IQ'});await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());const p=await context.newPage();p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)report.badFiles.push({name,url:r.url(),status:r.status()});});
    for(const width of[390,768,1440]){await p.setViewportSize({width,height:1000});for(const url of['/admin/editorial','/admin/editorial/requests','/admin/editorial/requests/'+ids[1],'/admin/editorial/revisions/'+ids[0],'/admin/user/create','/admin/post/create']){
     check((await p.goto(base+url,{waitUntil:'domcontentloaded'})).status()===200,name+' '+width+' '+url);await p.evaluate(()=>document.fonts.ready);
     if(url.endsWith('/post/create'))await p.waitForFunction(()=>document.querySelectorAll('.note-editor').length===2);
     if(url==='/admin/editorial/revisions/'+ids[0]||url==='/admin/editorial/requests/'+ids[1]){
      check(await p.locator('.meuc-audit-file img').count()>=2,name+' comparison renders image previews');await p.waitForFunction(()=>Array.from(document.querySelectorAll('.meuc-audit-file img')).every(i=>i.complete&&i.naturalWidth>0));check(true,name+' original and replacement previews decode');
      if([390,1440].includes(width))await p.screenshot({path:'/private/tmp/meuc-editorial-review/'+name+'-'+width+'-'+(url.includes('/revisions/')?'revision':'request')+'.png',fullPage:true});
     }
     const dims=await p.evaluate(()=>({width:document.documentElement.scrollWidth,header:document.querySelector('.section-header').getBoundingClientRect().top,buttons:Array.from(document.querySelectorAll('.main-navbar .navbar-right>.nav-link>a.btn')).map(a=>a.getBoundingClientRect().bottom)}));
     if(dims.width>width+1)report.overflows.push({name,width,url,scrollWidth:dims.width});if(dims.buttons.some(bottom=>bottom>dims.header+1))report.overlaps.push({name,width,url,...dims});
    }}
   }finally{await b.close();}
  }
  check(report.errors.length===0,'No JavaScript errors in three engines');check(report.badFiles.length===0,'All local files respond');check(report.overflows.length===0,'No horizontal document overflow');check(report.overlaps.length===0,'Header actions do not overlap page heading');report.passed=report.checks.length;fs.writeFileSync('storage/app/editorial-layout-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{await api.dispose();}
})().catch(e=>{console.error(e);console.error(JSON.stringify(report,null,2));process.exitCode=1;});
