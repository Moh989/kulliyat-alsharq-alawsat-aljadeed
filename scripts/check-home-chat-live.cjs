/** Explicit opt-in, read-only check of the real Tawk widget using WebKit. */
const{webkit}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');const fs=require('node:fs');
if(process.env.MEUC_TEST_LIVE_CHAT!=='1')throw Error('Set MEUC_TEST_LIVE_CHAT=1 to check the real service; no messages are submitted.');
(async()=>{
 const b=await webkit.launch({executablePath:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh',headless:true});const report={checks:[],csp:[],errors:[],externalMessagesSent:false,engine:"WebKit"};const dir='/private/tmp/meuc-chat-review';fs.mkdirSync(dir,{recursive:true});
 try{
  const c=await b.newContext({viewport:{width:390,height:844},locale:'ar-IQ',reducedMotion:'reduce'});let requested=0;
  await c.route('**/*',r=>{const u=new URL(r.request().url());if(u.origin==='http://127.0.0.1:8000')return r.continue();if(u.hostname==='tawk.to'||u.hostname.endsWith('.tawk.to')||u.hostname==='tawk.link'||u.hostname.endsWith('.tawk.help')||u.hostname==='cdn.jsdelivr.net'){requested++;return r.continue();}return r.abort();});
  await c.addInitScript(()=>document.addEventListener('securitypolicyviolation',e=>{(window.meucCspIssues??=[]).push({directive:e.violatedDirective,url:e.blockedURI.split('?')[0]});}));
  const p=await c.newPage();p.on('pageerror',e=>report.errors.push(e.message));
  const response=await p.goto('http://127.0.0.1:8000/?lang=ar',{waitUntil:'domcontentloaded'});if(response.status()!==200)throw Error('Homepage '+response.status());await p.evaluate(()=>document.fonts.ready);
  if(requested)throw Error('Chat loaded before visitor click');report.checks.push('No Tawk network request before click');await p.screenshot({path:dir+'/390-launcher-live.png'});
  await p.locator('#meuc-chat-launcher').click();await p.waitForFunction(()=>typeof window.Tawk_API?.isChatMaximized==='function'&&window.Tawk_API.isChatMaximized(),{timeout:30000});
  report.checks.push('Real Tawk SDK loads and opens from launcher');report.status=await p.evaluate(()=>window.Tawk_API.getStatus());await p.waitForTimeout(1500);if(!await p.evaluate(()=>!window.Tawk_API.isChatHidden()&&[...document.querySelectorAll('iframe[title="Chat widget"]')].some(f=>{const r=f.getBoundingClientRect();return r.width>200&&r.height>200&&r.left>=0&&r.right<=innerWidth&&r.top>=0&&r.bottom<=innerHeight;})))throw Error('Native conversation panel is not visible within viewport');report.checks.push('Real conversation panel fits the mobile viewport');
  await p.screenshot({path:dir+'/390-tawk-webkit-live.png'});await p.locator('#menu-toggle').click();await p.waitForFunction(()=>!window.Tawk_API.isChatMaximized()&&document.querySelector('#meuc-chat').inert);report.checks.push('Opening the mobile menu minimizes the native chat without losing the conversation');await p.keyboard.press('Escape');await p.locator('#meuc-chat-launcher').waitFor({state:'visible'});report.checks.push('Native minimize restores branded launcher');
  await p.setViewportSize({width:1440,height:1000});await p.locator('#meuc-chat-launcher').click();await p.waitForFunction(()=>window.Tawk_API.isChatMaximized());await p.waitForTimeout(1500);await p.screenshot({path:dir+'/1440-tawk-webkit-live.png'});report.checks.push('Real widget opens on desktop');
  await p.evaluate(()=>window.Tawk_API.minimize());report.csp=await p.evaluate(()=>window.meucCspIssues||[]);report.requests=requested;
  if(report.csp.length)throw Error('CSP blocked resources');if(report.errors.length)throw Error('Page JavaScript errors');
  report.passed=report.checks.length;fs.writeFileSync('storage/app/home-chat-live-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }catch(e){report.failure=e.message;console.log(JSON.stringify(report,null,2));throw e;}finally{await b.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1});
