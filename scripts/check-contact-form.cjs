/** Contact regression checks: all POSTs use a marked disposable copy and the array mailer. */
const {chromium,firefox,webkit}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),{execFileSync}=require('node:child_process');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Marked isolated copy required');
const report={isolated:true,checks:[],errors:[],missing:[]},out='/private/tmp/meuc-contact-submit-review';fs.mkdirSync(out,{recursive:true});
function check(value,label){if(!value)throw Error(label);report.checks.push(label);}
function count(){return Number(execFileSync('python3',['-c',"import sqlite3,sys; print(sqlite3.connect(sys.argv[1]).execute('select count(*) from institutional_feedback').fetchone()[0])",root+'/database.sqlite'],{encoding:'utf8'}));}
async function fill(p,consent=true){await p.locator('#contact-name').fill('Isolated contact check');await p.locator('#contact-email').fill('contact-ui@example.test');await p.locator('#contact-message').fill('Temporary contact regression message.');await p.locator('[name=privacy_consent]').setChecked(consent);}
async function settled(p){await p.waitForFunction(()=>document.querySelector('[data-contact-form]')?.getAttribute('aria-busy')==='false');}
async function dimensions(p,label){check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),label+' no overflow');}
function observe(p,name){p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400&&r.request().method()==='GET')report.missing.push({name,url:r.url(),status:r.status()});});}
(async()=>{try{
 for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
  const b=await engine.launch({headless:true,executablePath});try{
   const c=await b.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
   for(const width of[390,1440])for(const lang of['ar','en']){
    const p=await c.newPage();observe(p,name);await p.setViewportSize({width,height:1000});await p.goto(base+'/contact?lang='+lang,{waitUntil:'domcontentloaded'});await p.evaluate(()=>document.fonts.ready);
    const before=count();await fill(p);let requests=0,release;const gate=new Promise(resolve=>{release=resolve;});
    await p.route('**/contact/send-email',async route=>{requests++;await gate;await route.continue();});
    await p.locator('[data-contact-form] button[type=submit]').click();await p.waitForFunction(()=>document.querySelector('[data-contact-form] button').disabled);
    check(await p.locator('[data-contact-submit-label]').textContent()===(lang==='ar'?'جارٍ الإرسال…':'Sending…'),name+' '+width+' '+lang+' pending label');
    await p.locator('[data-contact-form]').dispatchEvent('submit');check(requests===1,name+' repeated submission is blocked');
    const response=p.waitForResponse(r=>r.url().endsWith('/contact/send-email')&&r.request().method()==='POST');release();check((await response).status()===200,name+' '+width+' '+lang+' real submission succeeds');await settled(p);
    const status=p.locator('[data-contact-feedback]');check(await status.getAttribute('data-state')==='success',name+' success shown inside form');
    check((await status.textContent()).includes(lang==='ar'?'تم استلام رسالتك':'Your message has been received'),name+' localized receipt');
    check(/[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}/.test(await status.textContent()),name+' tracking reference shown');
    check(count()===before+1,name+' message stored once');check(await p.locator('#contact-message').inputValue()==='',name+' draft clears only after confirmation');
    check(await p.locator('#loader').count()===0,name+' no full-page loader');check(await p.locator('button[type=submit]').first().isEnabled(),name+' submit enabled again');await dimensions(p,name+' '+width+' '+lang);
    if(name==='Chrome')await p.locator('.meuc-form-card').screenshot({path:out+'/success-'+lang+'-'+width+'.png'});
    await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'});check(await p.locator('#loader').count()===0,name+' homepage has no stuck overlay');await p.goBack({waitUntil:'domcontentloaded'});check(await p.locator('[data-contact-form] button[type=submit]').isEnabled(),name+' returning to contact does not restore loading');
    await p.close();
   }
   for(const scenario of['validation','server','malformed','network','session','rate']){
    const p=await c.newPage();observe(p,name);await p.setViewportSize({width:390,height:1000});await p.goto(base+'/contact?lang=ar',{waitUntil:'domcontentloaded'});await fill(p,scenario!=='validation');const before=count();
    if(scenario!=='validation')await p.route('**/contact/send-email',route=>scenario==='network'?route.abort('failed'):route.fulfill({status:scenario==='server'?500:scenario==='session'?419:scenario==='rate'?429:200,contentType:scenario==='malformed'?'text/html':'application/json',body:scenario==='malformed'?'<html>Unexpected response</html>':JSON.stringify({message:'Synthetic error'})}));
    await p.locator('[data-contact-form] button[type=submit]').click();await settled(p);
    check(await p.locator('[data-contact-feedback]').getAttribute('data-state')==='error',name+' '+scenario+' explains failure');check(await p.locator('[data-contact-form] button[type=submit]').isEnabled(),name+' '+scenario+' stops loading');
    check(await p.locator('#contact-message').inputValue()==='Temporary contact regression message.',name+' '+scenario+' preserves text');check(count()===before,name+' '+scenario+' adds no message');
    if(scenario==='validation')check((await p.locator('[data-contact-error=privacy_consent]').textContent()).length>0,name+' consent validation shown under field');
    await dimensions(p,name+' '+scenario);await p.close();
   }
   if(name==='Chrome'){
    const p=await c.newPage();observe(p,name);await p.goto(base+'/contact?lang=ar',{waitUntil:'domcontentloaded'});await p.clock.install();await fill(p);let held;await p.route('**/contact/send-email',route=>{held=route;});
    await p.locator('[data-contact-form] button[type=submit]').click();await p.waitForFunction(()=>document.querySelector('[data-contact-form] button').disabled);await p.clock.fastForward(31000);await settled(p);
    check(await p.locator('[data-contact-feedback]').getAttribute('data-state')==='error','Timeout displays unconfirmed status');check(await p.locator('#contact-message').inputValue()!==''&&await p.locator('[data-contact-form] button').isEnabled(),'Timeout keeps draft and releases send button');await held?.abort().catch(()=>{});await p.close();
   }
   await c.close();
   const plain=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:1000}});await plain.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const p=await plain.newPage();observe(p,name);
   await p.goto(base+'/contact?lang=ar',{waitUntil:'domcontentloaded'});await fill(p);const before=count();await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('[data-contact-form] button[type=submit]').click()]);
   check(await p.locator('[data-contact-feedback]').getAttribute('data-state')==='success'&&count()===before+1,name+' form works without JavaScript');await dimensions(p,name+' no JS');await plain.close();
  }finally{await b.close();}console.log(name+' contact submission and recovery checked');
 }
 check(report.errors.length===0,'No JavaScript errors');check(report.missing.length===0,'No failed local GET assets');report.passed=report.checks.length;
 }finally{fs.writeFileSync('storage/app/contact-submit-browser-checks.json',JSON.stringify(report,null,2));}
 console.log(JSON.stringify({passed:report.passed,errors:report.errors,missing:report.missing}));
})().catch(e=>{console.error(e);process.exitCode=1});
