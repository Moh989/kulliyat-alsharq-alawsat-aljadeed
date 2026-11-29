/** Read-only checks of the real public student categories; no content or accounts are created. */
const pw=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),engine=process.argv[2]||'chromium',base='http://127.0.0.1:8000';
const paths={chromium:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',firefox:'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox',webkit:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh'};
const passed=[],errors=[],shots='/private/tmp/meuc-top-student-buttons-review';fs.mkdirSync(shots,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
(async()=>{const b=await pw[engine].launch({headless:true,executablePath:paths[engine]});try{
 const c=await b.newContext({viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
 await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
 const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));let documents=0;
 p.on('request',r=>{if(r.isNavigationRequest()&&r.frame()===p.mainFrame())documents++;});
 for(const lang of ['ar','en'])for(const width of [390,768,1440]){
  await p.setViewportSize({width,height:1000});
  const response=await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'});check(response.status()===200,'Homepage loads '+lang+' '+width);
  const section=p.locator('[data-top-students]'),filters=section.locator('[data-student-filters]');
  await filters.scrollIntoViewIfNeeded();
  check(await filters.locator('select').count()===0,'Categories are visible buttons, without dropdowns');
  check(await filters.locator('[data-student-filter]').evaluateAll(links=>links.every(link=>getComputedStyle(link).transitionDuration.split(',').every(value=>parseFloat(value)===0))),'Category buttons respect reduced-motion preferences');
  const years=await filters.locator('[data-student-filter=year]').evaluateAll(links=>links.map(link=>link.dataset.filterValue));
  const departments=await filters.locator('[data-student-filter=department]').evaluateAll(links=>links.map(link=>link.dataset.filterValue));
  const entries=await section.locator('[data-student-card]').evaluateAll(cards=>cards.map(card=>({year:card.dataset.year,department:card.dataset.department})));
  check(years.length>1&&departments.length>1,'Actual academic years and departments have buttons');
  const initialDocuments=documents;
  for(const year of years)for(const department of departments){
   await filters.locator('[data-student-filter=year][data-filter-value="'+year+'"]').click();
   await filters.locator('[data-student-filter=department][data-filter-value="'+department+'"]').click();
   const expected=entries.filter(e=>(year==='all'||e.year===year)&&(department==='all'||e.department===department)).length;
   const state=await section.evaluate(el=>({visible:[...el.querySelectorAll('[data-student-card]')].filter(card=>!card.hidden).length,count:Number(el.querySelector('[data-student-count]').textContent),empty:!el.querySelector('[data-student-empty]').hidden,year:[...el.querySelectorAll('[data-student-filter=year][aria-current=true]')].map(link=>link.dataset.filterValue),department:[...el.querySelectorAll('[data-student-filter=department][aria-current=true]')].map(link=>link.dataset.filterValue)}));
   check(state.visible===expected&&state.count===expected&&state.empty===(expected===0),'Combined categories and empty state '+lang+' '+width+' '+year+' '+department);
   check(state.year.length===1&&state.year[0]===year&&state.department.length===1&&state.department[0]===department,'Exactly one button in each group is selected');
   const url=new URL(p.url());check(url.searchParams.get('student_year')===year&&url.searchParams.get('student_department')===department&&url.searchParams.get('lang')===lang,'Filter URL retains both categories and language');
   const correctDestinations=await filters.evaluate((el,{year,department})=>[...el.querySelectorAll('[data-student-filter]')].every(link=>{
    const isYear=link.dataset.studentFilter==='year';
    const url=new URL(link.href);
    return url.searchParams.get(isYear?'student_department':'student_year')===(isYear?department:year);
   }),{year,department});check(correctDestinations,'New-tab destinations match the other selected category');
  }
  await section.locator('[data-student-reset]').click();
  check(await section.locator('[data-student-count]').textContent()===String(entries.length),'Reset displays all students');
  check(documents===initialDocuments,'Category clicks filter immediately without reloading');
  check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'No horizontal page overflow '+lang+' '+width);
  const sizes=await filters.locator('[data-student-filter]').evaluateAll(links=>links.map(link=>link.getBoundingClientRect().height));
  check(sizes.every(height=>height>=44),'Category buttons have comfortable touch targets');
  check(await filters.locator('[data-filter-count]').count()===0,'Repeated category counters are removed');
  const track=section.locator('[data-student-track]'),next=section.locator('[data-student-next]'),previous=section.locator('[data-student-prev]');
  await section.locator('[data-student-navigation]:not([hidden])').waitFor();
  check(await previous.isDisabled()&&!await next.isDisabled(),'Gallery starts at the first student');
  const firstBefore=await track.locator('[data-student-card]').first().evaluate(card=>card.getBoundingClientRect().left);
  await next.click();await p.waitForFunction(({language,left})=>Math.abs(document.querySelector('[data-student-track] [data-student-card]').getBoundingClientRect().left-left)>20,{language:lang,left:firstBefore});
  check(await track.locator('[data-student-card]').first().evaluate((card,left)=>Math.abs(card.getBoundingClientRect().left-left)>20,firstBefore),'Next arrow browses the gallery in '+lang);
  await p.waitForFunction(()=>!document.querySelector('[data-student-prev]').disabled);
  await previous.click();await p.waitForFunction(()=>Math.abs(document.querySelector('[data-student-track]').scrollLeft)<4&&document.querySelector('[data-student-prev]').disabled);
  check(await previous.isDisabled(),'Previous arrow returns to the first student');
  check(await track.evaluate(el=>el.scrollWidth>el.clientWidth),'Student cards scroll within their own row');
  await track.locator('img').evaluateAll(images=>{images.forEach(img=>img.loading='eager');return Promise.all(images.map(img=>img.decode().catch(()=>{})));});
  await section.screenshot({path:'/private/tmp/meuc-top-students-simple-review/'+engine+'-'+lang+'-'+width+'.png'});
  await filters.screenshot({path:shots+'/'+engine+'-'+lang+'-'+width+'.png'});
  const chosen=filters.locator('[data-student-filter=department]').last();await chosen.focus();await p.keyboard.press('Enter');
  check(await chosen.getAttribute('aria-current')==='true','Categories work with keyboard Enter');
 }
 // The links remain functional with JavaScript disabled and when opened directly.
 const nojs=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:1000}});
 await nojs.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
 const q=await nojs.newPage();await q.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});
 const section=q.locator('[data-top-students]');
 const yearLink=section.locator('[data-student-filter=year]').last();const year=await yearLink.getAttribute('data-filter-value');
 await q.goto(await yearLink.getAttribute('href'),{waitUntil:'domcontentloaded'});
 const departmentLink=section.locator('[data-student-filter=department]').last();const department=await departmentLink.getAttribute('data-filter-value');
 await q.goto(await departmentLink.getAttribute('href'),{waitUntil:'domcontentloaded'});
 const correct=await section.locator('[data-student-card]:not([hidden])').evaluateAll((cards,{year,department})=>cards.every(card=>(year==='all'||card.dataset.year===year)&&(department==='all'||card.dataset.department===department)),{year,department});
 check(correct&&new URL(q.url()).searchParams.get('student_year')===year,'Both server filters work without JavaScript');
 check(await section.locator('[data-student-filter=year][aria-current=true]').getAttribute('data-filter-value')===year,'Direct/server page highlights the selected year');
 check(await section.locator('[data-student-filter=department][aria-current=true]').getAttribute('data-filter-value')===department,'Direct/server page highlights the selected department');
 check(errors.length===0,'No browser JavaScript errors');console.log(JSON.stringify({engine,checks:passed.length,errors}));
}finally{await b.close();fs.writeFileSync('storage/app/top-student-buttons-'+engine+'-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
