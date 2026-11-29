/** Mutations are confined to a marked isolated QA copy on port8001. */
const pw=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),{execFileSync}=require('node:child_process');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001',engine=process.argv[2]||'chromium';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||!fs.existsSync(root+'/.meuc-admin-test'))throw Error('Marked isolated QA copy required');
if(fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('QA marker does not match this project');
const liveConfig=process.cwd()+'/storage/app/meuc-content-links.json',qaConfig=root+'/app/meuc-content-links.json';
if(fs.existsSync(liveConfig))fs.copyFileSync(liveConfig,qaConfig);else fs.rmSync(qaConfig,{force:true});
const paths={chromium:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',firefox:'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox',webkit:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh'};
const passed=[],errors=[],shots='/private/tmp/meuc-important-links-review';fs.mkdirSync(shots,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
const saved=()=>JSON.parse(fs.readFileSync(root+'/app/meuc-content-links.json','utf8')).items;
(async()=>{const b=await pw[engine].launch({headless:true,executablePath:paths[engine]});try{
 const c=await b.newContext({viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
 await c.route('**/*',route=>route.request().url().startsWith(base+'/')?route.continue():route.abort());
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const login=await(await c.request.get(base+'/admin/login')).text();
 const auth=await c.request.post(base+'/admin/login-submit',{form:{_token:login.match(/name="_token" value="([^"]+)"/)[1],email:account.email,password:account.password},maxRedirects:0});
 check(auth.status()===302,'Administrator signs in to isolated preview');
 const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));
 async function editor(){const r=await p.goto(base+'/admin/content/links',{waitUntil:'domcontentloaded'});check(r.status()===200,'Dedicated important links editor opens');}
 async function save(){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'حفظ الروابط المهمة',exact:true}).click()]);check(await p.locator('.alert-danger').count()===0,'Save completes without validation errors');}
 await editor();const initial=await p.locator('[data-important-link-row]').count();
 check(initial>0,'Current home links are prefilled');
 check(await p.locator('.sidebar-menu a[href$="/admin/content/links"]').count()===1,'Separate sidebar entry is visible');
 check(await p.locator('.meuc-content-tabs a.active').innerText()==='الروابط المهمة','Dedicated content tab is active');
 for(const width of [390,768,1440]){
  await p.setViewportSize({width,height:1000});check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Editor fits '+width);
  await p.screenshot({path:shots+'/'+engine+'-editor-'+width+'.png'});
 }
 const prior=await p.locator('[name=revision]').inputValue();
 await p.locator('[data-add-important-link]').click();let row=p.locator('[data-important-link-row]').last();
 const id=await row.locator('[data-link-field=id]').inputValue();
 row=p.locator('[data-important-link-row]').filter({has:p.locator('input[data-link-field=id][value="'+id+'"]')});
 check(!!id,'New card gets a unique stable ID');
 await row.locator('[data-link-field=title_ar]').fill('رابط فحص الروابط المهمة');await row.locator('[data-link-field=title_en]').fill('Important links browser check');
 await row.locator('[data-link-field=description_ar]').fill('وصف مخصص للبطاقة');await row.locator('[data-link-field=description_en]').fill('A customized quick-access card');
 await row.locator('[data-link-field=url]').fill('https://meuc.edu.iq/');await row.locator('[data-link-field=url_en]').fill('https://meuc.edu.iq/en/');
 await row.locator('[data-link-field=icon]').selectOption('laptop');
 await row.locator('input[type=checkbox][data-link-field=featured]').check();await row.locator('input[type=checkbox][data-link-field=open_new_tab]').check();
 check(await row.locator('[data-link-icon-preview]').getAttribute('class')==='fas fa-laptop','Icon preview follows selection');
 for(let i=0;i<initial;i++)await row.locator('[data-move-link=up]').click();
 check(await p.locator('[data-important-link-row]').first().locator('[data-link-field=id]').inputValue()===id,'Card moves to the first position');
 await save();check(saved().length===initial+1&&saved()[0].id===id,'Addition, order, and all existing cards are saved');
 const changedRevision=await p.locator('[name=revision]').inputValue();
 const csrf=await p.locator('[name=_token]').inputValue();
 const stale=await c.request.post(base+'/admin/content/links',{data:{_token:csrf,revision:prior,items:[]},headers:{Accept:'application/json'}});
 check(stale.status()===422&&await p.locator('[name=revision]').inputValue()===changedRevision,'A stale editor cannot overwrite the saved list');
 for(const lang of ['ar','en'])for(const width of [390,768,1440]){
  await p.setViewportSize({width,height:1000});await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'});
  const card=p.locator('[data-important-link="'+id+'"]');check(await card.count()===1,'Saved card appears '+lang+' '+width);
  check(await card.getAttribute('href')===(lang==='ar'?'https://meuc.edu.iq/':'https://meuc.edu.iq/en/'),'Language-specific destination '+lang+' '+width);
  check((await card.innerText()).includes(lang==='ar'?'رابط فحص':'Important links browser check'),'Translated label appears '+lang+' '+width);
  check(await card.getAttribute('target')==='_blank'&&(await card.getAttribute('rel')).includes('noopener'),'New tab has correct link attributes');
  check(await p.locator('[data-important-link]').first().getAttribute('data-important-link')===id,'Public order matches admin order');
  check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Home links fit '+lang+' '+width);
  await p.locator('#important-links').scrollIntoViewIfNeeded();await p.locator('#important-links').screenshot({path:shots+'/'+engine+'-home-'+lang+'-'+width+'.png'});
 }
 await editor();const first=p.locator('[data-important-link-row]').first();
 await first.locator('input[type=checkbox][data-link-field=enabled]').uncheck();await save();check(!saved()[0].enabled,'Hide switch saves independently');
 await p.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});check(await p.locator('[data-important-link="'+id+'"]:visible').count()===0,'Hidden card disappears publicly');
 check(await p.locator('.meuc-footer-organization').isVisible(),'Footer organization link remains available');
 await editor();const added=p.locator('[data-important-link-row]').first();
 await added.locator('[data-link-field=source]').selectOption('admissions');
 check(!await added.locator('[data-custom-link-fields]').isVisible()&&!await added.locator('[data-link-field=url]').evaluate(el=>el.required),'Selecting an existing page removes custom URL requirement');
 await added.locator('input[type=checkbox][data-link-field=enabled]').check();await save();
 check(saved()[0].source==='admissions'&&!!saved()[0].title_ar,'Existing site page is selected and named automatically');
 await editor();const before=fs.readFileSync(root+'/app/meuc-content-links.json','utf8');
 const values=await p.locator('[data-important-links-editor]').evaluate(form=>Object.fromEntries(new FormData(form)));
 const bad=await c.request.post(base+'/admin/content/links',{form:{...values,'items[0][source]':'custom','items[0][url]':'javascript:alert(1)'},headers:{Accept:'application/json'}});
 check(bad.status()===422&&fs.readFileSync(root+'/app/meuc-content-links.json','utf8')===before,'Unsafe URL is rejected without losing saved content');
 // Removing every card saves an explicit empty list and removes the entire public section.
 while(await p.locator('[data-remove-important-link]').count())await p.locator('[data-remove-important-link]').first().click();
 check(await p.locator('[data-important-links-empty]').isVisible(),'Empty editor explains the result');await save();
 check(saved().length===0,'Empty list is saved without restoring default links');
 await p.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});check(await p.locator('#important-links').count()===0,'Empty links section leaves no heading or blank gap');
 check(await p.locator('.meuc-footer-organization').count()===1,'Clearing home links preserves the footer binding');
 await p.goto(base+'/admin/editorial/revisions?type=site_content',{waitUntil:'domcontentloaded'});check(await p.locator('a').filter({hasText:'قبل وبعد'}).count()>0,'Changes appear in revision history');
 check(errors.length===0,'No browser JavaScript errors');console.log(JSON.stringify({engine,checks:passed.length,errors}));
}finally{await b.close();fs.writeFileSync('storage/app/important-links-'+engine+'-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
