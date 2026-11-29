/** Toggle tests write only to the marked isolated QA copy on port8001. */
const {chromium}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),{execFileSync}=require('node:child_process');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001',passed=[],errors=[],external=[];
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||!fs.existsSync(root+'/.meuc-admin-test')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Marked isolated QA copy required');
const shots='/private/tmp/meuc-chat-toggle-review';fs.mkdirSync(shots,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
const enabled=()=>JSON.parse(fs.readFileSync(root+'/app/meuc-content-chat.json','utf8')).enabled;
(async()=>{const b=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});try{
 const c=await b.newContext({viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
 await c.route('**/*',r=>{if(r.request().url().startsWith(base+'/'))return r.continue();external.push(r.request().url());return r.abort();});
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const login=await(await c.request.get(base+'/admin/login')).text();
 const auth=await c.request.post(base+'/admin/login-submit',{form:{_token:login.match(/name="_token" value="([^"]+)"/)[1],email:account.email,password:account.password},maxRedirects:0});
 check(auth.status()===302,'Sign in to isolated administration');
 const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 async function editor(){const r=await p.goto(base+'/admin/content/chat',{waitUntil:'domcontentloaded'});check(r.status()===200,'Chat controls open');}
 async function toggle(){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('#chat-toggle').click()]);check(await p.locator('.alert-danger').count()===0,'Chat state saves successfully');}
 await editor();check(await p.locator('.sidebar-menu a[href$="/admin/content/chat"]').count()===1,'Chat has a direct sidebar entry');
 if(await p.locator('#chat-toggle').getAttribute('value')==='1')await toggle();
 check(await p.locator('[data-chat-current-state]').getAttribute('data-chat-current-state')==='enabled','Current enabled state is clear');
 for(const width of [390,1440]){await p.setViewportSize({width,height:1000});check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Chat controls fit '+width);await p.screenshot({path:shots+'/admin-'+width+'.png'});}
 await toggle();check(enabled()===false,'Disable button saves false');
 check((await p.locator('#chat-toggle').innerText()).trim()==='تشغيل الجات بوت','Disabled state offers the enable button');
 for(const lang of ['ar','en'])for(const width of [390,1440]){
  await p.setViewportSize({width,height:1000});const r=await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'});
  check(r.status()===200,'Disabled home loads '+lang+' '+width);
  check(await p.locator('#meuc-chat').count()===0,'Disabled launcher is absent '+lang+' '+width);
  check(await p.locator('script[src*="home-chat.js"],link[href*="home-chat.css"]').count()===0,'Disabled chat assets are not loaded');
  check(!r.headers()['content-security-policy'].includes('tawk'),'Disabled page has no chat network permissions');
  check(await p.locator('link[href*="top-students.css"]').count()===1&&await p.locator('script[src*="hero-slider.js"]').count()===1,'Other home assets remain available');
 }
 await editor();await p.reload({waitUntil:'domcontentloaded'});check(await p.locator('[data-chat-current-state]').getAttribute('data-chat-current-state')==='disabled','Disabled choice persists after reload');
 await toggle();check(enabled()===true,'Enable button saves true');
 check((await p.locator('#chat-toggle').innerText()).trim()==='تعطيل الجات بوت','Enabled state offers the disable button');
 for(const lang of ['ar','en']){
  const r=await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'});
  check(await p.locator('#meuc-chat-launcher').isVisible(),'Enabled launcher appears in '+lang);
  check(await p.locator('script[src*="home-chat.js"]').count()===1,'Enabled chat script is included');
  check(r.headers()['content-security-policy'].includes('https://*.tawk.to'),'Enabled page restores chat network permissions');
 }
 await p.goto(base+'/departs/5?lang=ar',{waitUntil:'domcontentloaded'});check(await p.locator('#meuc-chat,script[src*="home-chat.js"]').count()===0,'Enabled chat remains scoped to the homepage');
 const history=await c.request.get(base+'/admin/editorial/revisions?type=site_content');check(history.status()===200,'Chat state changes are available in revision history');
 check(!external.some(url=>/tawk/.test(url)),'No chat SDK requests or messages are sent during these tests');
 check(errors.length===0,'No JavaScript errors');console.log(JSON.stringify({checks:passed.length,errors}));
}finally{await b.close();fs.writeFileSync('storage/app/chat-toggle-browser-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
