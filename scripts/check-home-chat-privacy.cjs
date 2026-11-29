/** Tests the anonymous integration boundary with a mocked SDK. No external messages or session-store reads. */
const {chromium}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs');const base='http://127.0.0.1:8000',embed='https://embed.tawk.to/6b085667862c143cb4175021/1k8c931o4';
const passed=[],errors=[];function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
const mock=`(()=>{
 const api=window.Tawk_API;
 if(api.visitor||api.userId||api.email||api.name)throw Error('Preset shared visitor identity reached SDK');
 window.meucPrivacySdkLoads=(window.meucPrivacySdkLoads||0)+1;
 let visible=false;
 Object.assign(api,{getStatus:()=>'online',hideWidget:()=>{visible=false;api.onChatHidden?.();},showWidget:()=>{visible=true;},maximize:()=>{visible=true;api.onChatMaximized?.();},minimize:()=>{visible=false;api.onChatMinimized?.();},isChatMaximized:()=>visible});
 api.onBeforeLoad?.();api.onLoad?.();
})();`;
(async()=>{const browser=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});try{
 const pages=[];
 for(const label of ['A','B']){
  const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
  // Reproduce a legacy snippet that wrongly supplies one common identity to every visitor.
  await context.addInitScript(()=>{window.Tawk_API={visitor:{name:'Shared legacy visitor',email:'shared-legacy@example.test'},userId:'shared-legacy-user'};});
  await context.route('**/*',route=>route.request().url()===embed?route.fulfill({contentType:'application/javascript',headers:{'Access-Control-Allow-Origin':'*'},body:mock}):route.request().url().startsWith(base)?route.continue():route.abort());
  const page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));const response=await page.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});
  check(response.status()===200,label+': homepage loads');check((await page.locator('#meuc-chat-status').textContent()).includes('محادثة خاصة'),label+': launcher explains private support chat');
  check(await page.evaluate(()=>!window.Tawk_API.visitor&&!window.Tawk_API.userId),label+': preset common visitor identity removed');check(await page.locator('#meuc-tawk-embed').count()===0,label+': SDK waits for visitor click');pages.push(page);
 }
 await pages[0].locator('#meuc-chat-launcher').click();await pages[0].waitForFunction(()=>window.Tawk_API.isChatMaximized?.());check(await pages[1].locator('#meuc-tawk-embed').count()===0,'Opening A does not initialize B');
 await pages[0].evaluate(()=>window.Tawk_API.minimize());await pages[0].locator('#meuc-chat-launcher').click();check(await pages[0].evaluate(()=>window.meucPrivacySdkLoads)===1,'Reopening preserves the same SDK session');
 await pages[0].evaluate(()=>window.Tawk_API.minimize());await pages[1].locator('#meuc-chat-launcher').click();await pages[1].waitForFunction(()=>window.Tawk_API.isChatMaximized?.());check(!(await pages[0].evaluate(()=>window.Tawk_API.isChatMaximized())),'Opening B does not reopen A');
 check(errors.length===0,'No JavaScript errors or inherited identity reaches the SDK');
 console.log(JSON.stringify({checks:passed.length,errors,sdkSimulated:true,externalMessagesSent:false}));
}finally{await browser.close();fs.writeFileSync('storage/app/chat-privacy-integration-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors,sdkSimulated:true,externalMessagesSent:false,scope:'Anonymous SDK initialization and window separation; service-side transcript isolation is provided by Tawk.'},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
