/** Read-only public acceptance checks. No forms post to the active preview. */
const {chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),crypto=require('node:crypto');
const base='http://127.0.0.1:8000',out='/private/tmp/meuc-study-lectures-review';
fs.mkdirSync(out,{recursive:true});
const manifest=JSON.parse(fs.readFileSync('storage/app/lecture-source-20261130/manifest.json'));
const report={read_only:true,checks:[],errors:[],missing:[]};
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
async function fits(p,label){check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),label+' fits the viewport');}
(async()=>{
 const api=await request.newContext({baseURL:base});
 try {
  for(const lang of ['ar','en'])for(const row of manifest.lectures){
   const slug='study-lecture-'+row.source_id;
   const page=await api.get('/resource/'+slug+'?lang='+lang);
   check(page.status()===200,'Lecture detail '+row.source_id+' '+lang);
   const body=await page.text();
   check(!body.includes('192.168.')&&!body.includes('المحتوى الأصلي'),'No private or original-content link '+row.source_id+' '+lang);
   if(row.file){
    const file=await api.get('/resource/'+slug+'/document?lang='+lang);
    check(file.status()===200,'Local download '+row.source_id+' '+lang);
    check(crypto.createHash('sha256').update(await file.body()).digest('hex')===row.sha256,'Exact source attachment '+row.source_id+' '+lang);
    check(file.headers()['content-disposition'].startsWith('attachment;'),'Download disposition '+row.source_id+' '+lang);
    if(row.file.endsWith('.pdf')){
     const preview=await api.get('/resource/'+slug+'/document?preview=1&lang='+lang);
     check(preview.status()===200&&preview.headers()['content-type'].includes('application/pdf'),'PDF preview '+row.source_id+' '+lang);
    }
   }else{
    check(body.includes(lang==='ar'?'ملف المحاضرة غير متوفر حالياً':'The lecture file is currently unavailable'),'Missing-file explanation '+row.source_id+' '+lang);
    check((await api.get('/resource/'+slug+'/document?lang='+lang)).status()===404,'Missing files do not produce fake downloads '+row.source_id+' '+lang);
   }
  }
  check((await api.get('/showlectures?lang=en',{maxRedirects:0})).status()===301,'Legacy local lecture path redirects');
  for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
   const b=await engine.launch({headless:true,executablePath});
   try {
    const c=await b.newContext({reducedMotion:'reduce'});
    await c.route('**/*',r=>r.request().url().startsWith(base+'/')&&['GET','HEAD'].includes(r.request().method())?r.continue():r.abort());
    const p=await c.newPage();p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400)report.missing.push({name,url:r.url(),status:r.status()});});
    for(const width of [320,390,768,1280,1440])for(const lang of ['ar','en']){
     await p.setViewportSize({width,height:1000});
     check((await p.goto(base+'/institution/lectures?lang='+lang,{waitUntil:'domcontentloaded'})).status()===200,name+' library '+width+' '+lang);
     await p.evaluate(()=>document.fonts.ready);
     check(await p.locator('.meuc-lecture').count()===25,name+' all 25 lectures');
     check(await p.locator('.meuc-lecture-group').count()===4,name+' four linked departments');
     check(await p.locator('.meuc-lecture-missing').count()===12,name+' twelve missing source attachments');
     check(await p.locator('.meuc-lecture-action.is-primary').count()===13,name+' thirteen local downloads');
     await fits(p,name+' library '+width+' '+lang);
     const ids=await p.locator('[data-lecture]').evaluateAll(nodes=>nodes.map(n=>Number(n.dataset.lecture.replace('study-lecture-',''))));
     for(const lecturer of [...new Set(manifest.lectures.map(r=>r.lecturer))]){
      const expected=manifest.lectures.filter(r=>r.lecturer===lecturer).map(r=>r.source_id);
      check(JSON.stringify(ids.filter(id=>expected.includes(id)))===JSON.stringify(expected),name+' source order retained for '+lecturer);
     }
     if(width<1280)await p.locator('#menu-toggle').click();
     await p.locator('[data-faculty-menu] > summary').click();
     check(await p.locator('[data-faculty-menu] a[href$="/institution/lectures"]').isVisible(),name+' local lecture menu '+width+' '+lang);
     if(width<1280)await p.locator('#menu-toggle').click();else await p.keyboard.press('Escape');
     if(name==='Chrome'&&[390,1440].includes(width))await p.screenshot({path:out+'/library-'+lang+'-'+width+'.png',fullPage:true});
    }
    await p.goto(base+'/institution/lectures?lang=ar');await p.locator('#lectures-q').fill('احصاء');
    await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('.meuc-lectures-filter button[type=submit]').click()]);
    check(await p.locator('.meuc-lecture').count()===1,name+' normalized Arabic form search');
    await p.goto(base+'/institution/lectures?lang=en&department=1');check(await p.locator('.meuc-lecture').count()===12,name+' department filter');
    await p.goto(base+'/institution/lectures?lang=ar&q=zz_no_results');check(await p.locator('.meuc-empty').isVisible()&&await p.locator('.meuc-lecture').count()===0,name+' empty search and reset');
    for(const lang of ['ar','en'])for(const width of [390,1440]){
     await p.setViewportSize({width,height:1000});
     for(const path of ['/resource/study-lecture-657','/resource/study-lecture-659','/resource/study-lecture-707','/resource/faculty-195']){
      check((await p.goto(base+path+'?lang='+lang,{waitUntil:'domcontentloaded'})).status()===200,name+' public page '+path+' '+lang);await fits(p,name+' '+path+' '+width+' '+lang);
      if(path.includes('faculty-195'))check(await p.locator('#faculty-lectures .meuc-lecture').count()===5,name+' linked lectures in faculty profile');
      if(name==='Chrome'&&width===390)await p.screenshot({path:out+'/'+path.split('/').pop()+'-'+lang+'.png',fullPage:true});
     }
    }
    if(name==='Chrome'){
     const plain=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}});const q=await plain.newPage();await plain.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
     await q.goto(base+'/institution/lectures?lang=ar');await q.locator('#lectures-q').fill('رياضيات');await Promise.all([q.waitForNavigation({waitUntil:'domcontentloaded'}),q.locator('.meuc-lectures-filter button[type=submit]').click()]);check(await q.locator('.meuc-lecture').count()===1,'Search works without JavaScript');await plain.close();
    }
    await c.close();
   } finally {await b.close();}
   console.log(name+' lecture library, filters, profiles and responsive layouts checked');
  }
  check(report.errors.length===0,'No JavaScript errors');check(report.missing.length===0,'No failed local page or asset responses');
 }finally{await api.dispose();report.passed=report.checks.length;fs.writeFileSync('storage/app/study-lectures-browser-checks.json',JSON.stringify(report,null,2));}
 console.log(JSON.stringify({passed:report.passed,errors:report.errors,missing:report.missing}));
})().catch(e=>{console.error(e);process.exitCode=1;});
