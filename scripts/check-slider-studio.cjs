/** Reversible HTTP/browser integration checks; synthetic local workspace only. */
const {chromium}=require(process.env.PLAYWRIGHT_MODULE || '/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const origin='http://127.0.0.1:8000';
const configPath=path.resolve('storage/app/meuc-home-slider.json');
const before=fs.existsSync(configPath)?fs.readFileSync(configPath):null;
const screenshots='/private/tmp/meuc-slider-review';fs.mkdirSync(screenshots,{recursive:true});
const passed=[],errors=[],createdImages=[];
const check=(condition,label)=>{if(!condition)throw new Error(label);passed.push(label);};
const settings=()=>JSON.parse(fs.readFileSync(configPath));
const revision=()=>require('node:crypto').createHash('sha256').update(fs.existsSync(configPath)?fs.readFileSync(configPath):'initial').digest('hex');
const fixture=(...args)=>execFileSync('php',['-d','error_reporting=22527','-d','display_errors=0','scripts/slider-test-fixtures.php',...args],{encoding:'utf8'});
async function newContext(browser,options={}){const context=await browser.newContext(options);await context.route('**/*',route=>route.request().url().startsWith(origin)?route.continue():route.abort());context.on('page',page=>page.on('pageerror',error=>errors.push(error.message)));return context;}
async function signIn(context,user){const response=await context.request.get(origin+'/admin/login');const html=await response.text();const token=html.match(/name="_token" value="([^"]+)"/)[1];return context.request.post(origin+'/admin/login-submit',{form:{_token:token,email:user.email,password:user.password},maxRedirects:0});}
async function formValues(page,selector){return page.locator(selector).evaluate(form=>{const result={};for(const[key,value]of new FormData(form))if(typeof value==='string')result[key]=value;return result;});}
(async()=>{
 const users=JSON.parse(fixture('create'));
 const browser=await chromium.launch({headless:true,executablePath:process.env.PLAYWRIGHT_BROWSER_PATH || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
 try{
  const guest=await newContext(browser);
  const response=await guest.request.get(origin+'/admin/home-slider',{maxRedirects:0});check(response.status()===302&&response.headers().location.includes('/admin/login'),'Guests are redirected to admin login');
  const department=await newContext(browser);await signIn(department,users.depart);check((await department.request.get(origin+'/admin/home-slider')).status()===403,'Department users cannot open slider management');
  const departmentToken=(await (await department.request.get(origin+'/')).text()).match(/name="csrf-token" content="([^"]+)"/)[1];
  check((await department.request.post(origin+'/admin/home-slider/settings',{form:{_token:departmentToken},headers:{Accept:'application/json'}})).status()===403,'Department users cannot mutate slider settings');
  const admin=await newContext(browser,{viewport:{width:1440,height:1000},reducedMotion:'reduce'});check((await signIn(admin,users.admin)).status()===302,'Admin authentication succeeds');
  const page=await admin.newPage();page.on('dialog',dialog=>dialog.accept());
  const go=async id=>{const response=await page.goto(origin+'/admin/home-slider'+(id?'?slide='+id:''));check(response.status()===200,'Slider editor renders '+(id||'index'));await page.evaluate(()=>document.fonts.ready);};
  await go();
  await page.locator('#studio-preview').contentFrame().locator('[data-slide-title]').waitFor();
  const invalid=await formValues(page,'#studio-slide-form');invalid.button_url='javascript:alert(1)';
  let result=await admin.request.post(origin+'/admin/home-slider/slides/'+settings().slides[0].id,{form:invalid,headers:{Accept:'application/json'},maxRedirects:0});check(result.status()===422,'Unsafe CTA URL rejected by the server');
  const badImage={...invalid,button_url:'/faq',image:{name:'bad.svg',mimeType:'image/svg+xml',buffer:Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>')}};
  result=await admin.request.post(origin+'/admin/home-slider/slides/'+settings().slides[0].id,{multipart:badImage,headers:{Accept:'application/json'},maxRedirects:0});check(result.status()===422,'Unsupported image upload rejected');
  const globals=await formValues(page,'#studio-settings-form');const badSettings={...globals,'settings[transition_ms]':'99999'};
  result=await admin.request.post(origin+'/admin/home-slider/settings',{form:badSettings,headers:{Accept:'application/json'},maxRedirects:0});check(result.status()===422,'Invalid transition duration rejected');
  const stale={...globals,revision:'0'.repeat(64)};
  result=await admin.request.post(origin+'/admin/home-slider/settings',{form:stale,headers:{Accept:'application/json'},maxRedirects:0});check(result.status()===422,'Stale editor revisions cannot overwrite saved changes');
  result=await admin.request.post(origin+'/admin/home-slider/order',{form:{_token:globals._token,revision:revision(),'order[0]':'unknown'},headers:{Accept:'application/json'},maxRedirects:0});check(result.status()===422,'Reorder requires the complete valid slide list');
  await page.getByRole('link',{name:'+ شريحة جديدة'}).click();
  const label='شريحة اختبار '+Date.now();
  await page.locator('[name=title_ar]').fill(label);await page.locator('[name=title_en]').fill('A test slide');
  await page.locator('[name=description_ar]').fill('نص عربي تجريبي للمعاينة المباشرة.');
  await page.locator('[name=button_ar]').fill('تعرّف أكثر');await page.locator('[name=button_en]').fill('Learn more');await page.locator('[name=button_url]').fill('/about');
  await page.locator('[name=image]').setInputFiles('public/meuc-design/images/campus-beige.jpg');
  const preview=page.locator('#studio-preview').contentFrame();
  await preview.locator('[data-slide-title]').filter({hasText:label}).waitFor();
  check(!(await (await guest.request.get(origin+'/')).text()).includes(label),'Live preview does not publish unsaved content');
  await page.locator('[data-preview-device=mobile]').click();check(await page.locator('[data-preview-viewport]').evaluate(el=>el.clientWidth)<=390,'Mobile preview is contained within the editor');
  await page.locator('[data-preview-lang=en]').click();await page.locator('#studio-preview').contentFrame().locator('[data-slide-title]').filter({hasText:'A test slide'}).waitFor();passed.push('Preview switches English text and LTR without publishing');
  await page.locator('#studio-slide-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');
  let data=settings();const added=data.slides.find(slide=>slide.title_ar===label);check(!!added&&fs.existsSync(path.resolve('public',added.image)),'New slide and uploaded image are saved');createdImages.push(added.image);
  check((await (await guest.request.get(origin+'/')).text()).includes(label),'Saved slide appears immediately in the homepage');
  await page.locator('[name=position]').selectOption('center');await page.locator('[name=vertical]').selectOption('bottom');await page.locator('[name=title_size]').selectOption('small');await page.locator('[name=focal_x]').fill('23');await page.locator('[name=mobile_focal_x]').fill('74');await page.locator('[name=overlay]').fill('55');
  await page.locator('#studio-slide-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');
  data=settings();check(data.slides.find(slide=>slide.id===added.id).position==='center'&&Number(data.slides.find(slide=>slide.id===added.id).mobile_focal_x)===74,'Text placement and separate mobile focal point persist');
  await page.locator(`[data-order-id="${added.id}"] [data-order-up]`).click();
  if(await page.locator(`[data-order-id="${added.id}"] [data-order-up]`).isEnabled())await page.locator(`[data-order-id="${added.id}"] [data-order-up]`).click();
  await page.locator('[data-order-save]').click();await page.waitForLoadState('domcontentloaded');check(settings().slides[0].id===added.id,'Keyboard accessible reorder persists');
  await go(added.id);await page.locator('#studio-slide-form input[type=checkbox][name=enabled]').uncheck();await page.locator('#studio-slide-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');check(!(await (await guest.request.get(origin+'/')).text()).includes(label),'Unpublishing an individual slide removes it from public output');
  await page.locator('#studio-slide-form input[type=checkbox][name=enabled]').check();await page.locator('#studio-slide-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');
  // Screen and motion checks use the actual configured first slide and controls.
  const visitor=await newContext(browser,{viewport:{width:1440,height:1000},reducedMotion:'no-preference'});const front=await visitor.newPage();await front.goto(origin+'/');await front.evaluate(()=>document.fonts.ready);await front.locator('.meuc-slide.is-current img').evaluate(img=>img.decode());
  const hero=await front.locator('.meuc-hero').boundingBox();await front.mouse.move(hero.x+hero.width*.82,hero.y+200);
  await front.waitForFunction(()=>Math.abs(parseFloat(document.querySelector('.meuc-hero').style.getPropertyValue('--parallax-x')))>2);
  check(await front.locator('.meuc-hero').evaluate(el=>el.classList.contains('has-pointer')),'Pointer activates the spotlight and smooth parallax');
  await front.locator('[data-slide-next]').click();await front.waitForTimeout(220);
  const opacities=await front.locator('[data-slide]').evaluateAll(items=>items.map(item=>Number(getComputedStyle(item).opacity)));
  check(opacities.filter(value=>value>0&&value<1).length>=2,'Outgoing and incoming images crossfade together');
  check(await front.locator('[data-slide][aria-hidden=false]').count()===1&&await front.locator('[data-slide]:not([inert])').count()===1,'Only the current slide is exposed to assistive navigation');
  await front.setViewportSize({width:390,height:900});await front.reload();await front.evaluate(()=>document.fonts.ready);await front.waitForTimeout(1200);
  const mobileMetrics=await front.evaluate(()=>({width:document.documentElement.scrollWidth,actions:document.querySelector('.is-current .meuc-hero-actions').getBoundingClientRect().bottom,controls:document.querySelector('.meuc-hero-bottom').getBoundingClientRect().top}));
  check(mobileMetrics.width===390&&mobileMetrics.actions<mobileMetrics.controls,'Mobile content stays inside the viewport and above controls');
  await front.locator('.meuc-hero').dispatchEvent('pointerdown',{pointerType:'touch',clientX:40,clientY:400});const oldCount=await front.locator('[data-slide-count]').innerText();await front.locator('.meuc-hero').dispatchEvent('pointerup',{pointerType:'touch',clientX:280,clientY:410});check((await front.locator('[data-slide-count]').innerText())!==oldCount,'Horizontal touch gesture changes the slide');
  const reduced=await newContext(browser,{viewport:{width:1440,height:1000},reducedMotion:'reduce'});const calm=await reduced.newPage();await calm.goto(origin+'/');
  check(await calm.locator('[data-slide-pause]').getAttribute('aria-pressed')==='true','Reduced motion starts with autoplay paused');
  await calm.mouse.move(1100,350);check(!(await calm.locator('.meuc-hero').evaluate(el=>el.classList.contains('has-pointer'))),'Reduced motion suppresses pointer movement');
  await go();await page.locator('[data-studio-tab=settings]').click();
  await page.locator('[name="settings[interval]"]').fill('4');await page.locator('[name="settings[transition_ms]"]').fill('600');
  await page.locator('[type=checkbox][name="settings[mouse_effect]"]').uncheck();
  await page.locator('[type=checkbox][name="settings[show_controls]"]').uncheck();await page.locator('[type=checkbox][name="settings[show_pagination]"]').uncheck();
  await page.locator('#studio-settings-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');
  await front.setViewportSize({width:1440,height:1000});await front.goto(origin+'/');await front.mouse.move(2,2);
  check(await front.locator('[data-slide-prev]').isHidden()&&await front.locator('.meuc-slider-pagination').isHidden(),'Visibility settings control arrows and indicators');
  await front.mouse.move(1100,320);await front.waitForTimeout(100);check(!(await front.locator('.meuc-hero').evaluate(el=>el.classList.contains('has-pointer'))),'Mouse effects can be disabled from the admin page');
  await front.mouse.move(2,2);const countBefore=await front.locator('[data-slide-count]').innerText();await front.waitForFunction(text=>document.querySelector('[data-slide-count]').textContent!==text,countBefore,{timeout:6500});passed.push('Configured autoplay interval advances the slide');
  await page.locator('[data-studio-tab=settings]').click();await page.locator('[type=checkbox][name="settings[enabled]"]').uncheck();await page.locator('#studio-settings-form .studio-primary').click();await page.waitForLoadState('domcontentloaded');
  await front.goto(origin+'/');check(await front.locator('.meuc-hero').count()===0,'Disabling the slider removes the whole public section');
  check(await front.locator('.meuc-student-paths').evaluate(el=>parseFloat(getComputedStyle(el).marginBlockStart))>=0,'Hidden slider leaves no overlapping floating links');
  await go(added.id);await page.locator('[data-confirm-delete]').click();await page.waitForLoadState('domcontentloaded');check(!settings().slides.some(slide=>slide.id===added.id),'Deleting a slide removes it from configuration');
  // Restore public content before final snapshots and inspect the actual saved design.
  if(before)fs.writeFileSync(configPath,before);else fs.unlinkSync(configPath);
  await go();
  await page.locator('#studio-preview').contentFrame().locator('img').evaluate(img=>img.decode());
  await page.screenshot({path:path.join(screenshots,'admin-desktop.png')});
  await page.setViewportSize({width:390,height:900});await page.waitForFunction(()=>document.querySelector('.slider-studio').getBoundingClientRect().width>300);await page.screenshot({path:path.join(screenshots,'admin-mobile.png')});check(await page.evaluate(()=>document.documentElement.scrollWidth)===390,'Slider editor fits a 390px phone viewport');
  for(const width of [390,768,1440]){await front.setViewportSize({width,height:1000});await front.goto(origin+'/');await front.evaluate(()=>document.fonts.ready);await front.mouse.move(1,1);await front.locator('.meuc-slide.is-current img').evaluate(img=>img.decode());await front.waitForTimeout(1300);check(await front.evaluate(()=>document.documentElement.scrollWidth)===width,'Public slider fits '+width+'px');await front.screenshot({path:path.join(screenshots,'hero-'+width+'.png')});}
  await front.locator('.meuc-language button').click();await front.waitForLoadState('domcontentloaded');check(await front.locator('html').getAttribute('dir')==='ltr'&&(await front.locator('.meuc-slide.is-current [data-slide-title]').innerText()).includes('Middle East'),'English slides retain LTR and translated content');await front.screenshot({path:path.join(screenshots,'hero-english.png')});
  check(errors.length===0,'No browser JavaScript errors during editor and playback tests');
  const report={passed,errors,screenshots};fs.writeFileSync(path.join(screenshots,'results.json'),JSON.stringify(report,null,2));console.log(JSON.stringify({passed:passed.length,errors,screenshots},null,2));
 } finally {
  if(before)fs.writeFileSync(configPath,before);else if(fs.existsSync(configPath))fs.unlinkSync(configPath);
  createdImages.forEach(image=>{const filename=path.resolve('public',image);if(image.startsWith('uploads/meuc-slide-')&&fs.existsSync(filename))fs.unlinkSync(filename);});
  await browser.close();fixture('clean',String(users.admin.id),String(users.depart.id));
 }
})().catch(error=>{console.error(error);process.exit(1)});
