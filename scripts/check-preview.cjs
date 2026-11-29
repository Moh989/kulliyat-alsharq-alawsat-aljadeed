const { chromium } = require(process.env.PLAYWRIGHT_MODULE || '/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs = require('node:fs');
(async () => {
 const browser = await chromium.launch({headless:true,executablePath:process.env.PLAYWRIGHT_BROWSER_PATH || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
 const errors=[], failed=[], results=[];
 const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
 const page=await context.newPage();
 page.on('pageerror',error=>errors.push(error.message));
 page.on('response',response=>{if(response.url().startsWith('http://127.0.0.1:8000/')&&response.status()>=400) failed.push({url:response.url(),status:response.status()});});
 await context.route('**/*',route=>route.request().url().startsWith('http://127.0.0.1:8000')?route.continue():route.abort());
 for(const width of [1440,768,390]) {
  await page.setViewportSize({width,height:1000});
  for(const path of ['/','/faq','/departs/1','/category/1','/news-detail/1','/page-detail/1','/about','/contact','/terms-and-conditions','/graduates','/album-gallery','/video-gallery','/sis/home','/sis/depart/1','/sitemap','/activity','/bologna','/privacy-policy','/disclaimer']) {
   const response=await page.goto('http://127.0.0.1:8000'+path,{waitUntil:'domcontentloaded'});
   await page.evaluate(()=>document.fonts.ready);
   const dimensions=await page.evaluate(()=>({width:innerWidth,scrollWidth:document.documentElement.scrollWidth,h1:document.querySelector('h1')?.innerText,bodyText:document.body.innerText.slice(0,160)}));
   results.push({width,path,status:response.status(),...dimensions});
   if(['/','/faq','/departs/1','/category/1','/news-detail/1'].includes(path)) { await page.locator('img[loading=lazy]').evaluateAll(images=>images.forEach(image=>image.loading='eager')); await page.evaluate(()=>Promise.all([...document.images].map(img=>img.complete?Promise.resolve():new Promise(resolve=>{img.onload=resolve;img.onerror=resolve})))); await page.screenshot({path:`/private/tmp/meuc-review/${width}-${path==='/'?'home':path.slice(1).replaceAll('/','-')}.png`,fullPage:true}); }
  }
 }
 await page.goto('http://127.0.0.1:8000/');
 await page.locator('#menu-toggle').click();
 const menuOpen=await page.locator('#meuc-navigation').isVisible();
 await page.getByText('المزيد',{exact:true}).click();
 await page.getByText('الاقسام الادارية',{exact:true}).click();
 await page.getByText('شؤون الطلبة',{exact:true}).click();
 await page.getByText('شعبة التسجيل',{exact:true}).click();
 const nestedLink=await page.getByRole('link',{name:'وحدة المتابعة'}).isVisible();
 await page.screenshot({path:'/private/tmp/meuc-review/390-menu.png',fullPage:false});
 await page.keyboard.press('Escape');
 const closed=await page.locator('#menu-toggle').getAttribute('aria-expanded');
 await page.locator('.meuc-language button').click();
 await page.waitForLoadState('domcontentloaded');
 await page.locator('[data-slide-next]').click();
 const slideNext=await page.locator('[data-slide-count]').innerText();
 await page.locator('[data-slide-prev]').click();
 const slidePrev=await page.locator('[data-slide-count]').innerText();
 const language=await page.locator('html').getAttribute('lang');
 const dir=await page.locator('html').getAttribute('dir');
 await page.screenshot({path:'/private/tmp/meuc-review/390-home-en.png',fullPage:true});
 await page.setViewportSize({width:1440,height:1000});
 await page.screenshot({path:'/private/tmp/meuc-review/1440-home-en.png',fullPage:true});
 for (const width of [390,768,1440]) {
  await page.setViewportSize({width,height:1000});
  for (const path of ['/','/faq','/departs/1','/category/1','/news-detail/1','/page-detail/1','/graduates','/sis/home']) {
   const response=await page.goto('http://127.0.0.1:8000'+path,{waitUntil:'domcontentloaded'});
   await page.evaluate(()=>document.fonts.ready);
   results.push({language:'en',width,path,status:response.status(),scrollWidth:await page.evaluate(()=>document.documentElement.scrollWidth)});
  }
 }
 await page.goto('http://127.0.0.1:8000/');
 const video=await page.locator('[data-meuc-wide-stage]').boundingBox();
 const videoRatio=video.width/video.height;
 const containerWidth=await page.locator('.meuc-video-section .meuc-container').evaluate(el=>el.clientWidth);
 const fullWidthVideo=Math.abs(video.width-containerWidth)<1;
 const font=await page.locator('body').evaluate(el=>getComputedStyle(el).fontFamily);
 await page.goto('http://127.0.0.1:8000/contact');
 await page.locator('.form_contact_ajax [name=email]').fill('review@example.test');
 await page.locator('[name=message]').fill('Local preview form validation');
 await page.locator('.form_contact_ajax button').click();
 await page.waitForFunction(()=>document.querySelector('.name_error').textContent.trim().length>0);
 const contactValidation=await page.locator('.name_error').innerText();
 await page.locator('.meuc-newsletter [name=email]').fill('review@example.test');
 await page.locator('.meuc-newsletter button').click();
 await page.waitForFunction(()=>document.querySelector('.meuc-form-feedback').textContent.trim().length>0&&!/Submitting|جارٍ/.test(document.querySelector('.meuc-form-feedback').textContent));
 const newsletterFeedback=await page.locator('.meuc-form-feedback').innerText();
 const searchToggle=page.locator('#search-toggle'); await searchToggle.click();
 await page.locator('#site-search').fill('Campus');
 await page.locator('#meuc-search [type=submit]').click();
 await page.waitForLoadState('domcontentloaded');
 const searchResult=page.url().endsWith('/search/result');
 const interactions={menuOpen,nestedLink,closed,language,dir,slideNext,slidePrev,videoRatio,fullWidthVideo,font,contactValidation,newsletterFeedback,searchResult};
 fs.writeFileSync('/private/tmp/meuc-review/results.json',JSON.stringify({results,errors,failed,interactions},null,2));
 console.log(JSON.stringify({pages:results.length,failures:results.filter(x=>x.status!==200||x.scrollWidth>x.width),errors,failed,interactions},null,2));
 if(results.some(x=>x.status!==200||x.scrollWidth>x.width)||errors.length||failed.length||!nestedLink||closed!=='false'||dir!=='ltr'||!fullWidthVideo||Math.abs(videoRatio-16/9)>.01||!searchResult) process.exitCode=1;
 await browser.close();
})().catch(error=>{console.error(error);process.exit(1)});
