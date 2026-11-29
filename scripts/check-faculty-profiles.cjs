/** Read-only against port8000; administrative writes require the marked clone on port8001. */
const {chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process');const fs=require('node:fs');
const isolated=process.argv.includes('--admin'),root=process.env.MEUC_ADMIN_TEST_ROOT;
if(isolated&&(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||!fs.existsSync(root+'/.meuc-admin-test')))throw Error('Marked isolated clone required');
const base='http://127.0.0.1:'+(isolated?'8001':'8000'),passed=[],errors=[],badFiles=[];
const shot='/private/tmp/meuc-faculty-review';fs.mkdirSync(shot,{recursive:true});
const db=isolated?root+'/database.sqlite':'database/database.sqlite';
function rows(sql,params=[]){return JSON.parse(execFileSync('python3',['-c',`import sqlite3,json,sys
c=sqlite3.connect(sys.argv[1]);c.row_factory=sqlite3.Row;print(json.dumps([dict(r)for r in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))`,db,sql,JSON.stringify(params)],{encoding:'utf8'}));}
function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
const token=html=>html.match(/name="_token" value="([^"]+)"/)[1];
(async()=>{
 const engine=process.argv.find(a=>a==='firefox'||a==='webkit')||'chromium';
 const paths={chromium:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',firefox:'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox',webkit:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh'};
 const browser=await ({chromium,firefox,webkit})[engine].launch({executablePath:paths[engine],headless:true});
 const api=await request.newContext({baseURL:base});
 try{
  if(isolated){const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));const r=await api.get('/admin/login');const auth=await api.post('/admin/login-submit',{form:{_token:token(await r.text()),email:account.email,password:account.password},maxRedirects:0});check(auth.status()===302,'Isolated administrator signs in');}
  const context=await browser.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
  await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
  const p=await context.newPage();p.on('pageerror',e=>errors.push(e.message));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)badFiles.push({url:r.url(),status:r.status()});});
  async function go(url){const r=await p.goto(base+url,{waitUntil:'domcontentloaded'});check(r.status()===200,'HTTP200 '+url);await p.evaluate(()=>document.fonts.ready);}
  async function submit(){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'حفظ المادة',exact:true}).click()]);}
  if(!isolated){
   const profiles=rows("select slug,title_ar,image,department_id from institutional_resources where kind='faculty' and status='published' and reviewed_at is not null");
   const order=JSON.parse(fs.readFileSync('storage/app/meuc-home-departments.json')).order;
   await go('/institution/faculty?lang=ar');check(await p.locator('.meuc-faculty-card').count()===Math.min(12,profiles.length),'Directory pagination first page');
   const deptIds=await p.locator('.meuc-faculty-departments a[href*="department="]').evaluateAll(els=>els.map(el=>Number(new URL(el.href).searchParams.get('department'))));
   check(JSON.stringify(deptIds)===JSON.stringify(order.filter(id=>profiles.some(row=>row.department_id===id))),'Department order matches college homepage');
   await p.screenshot({path:shot+'/'+engine+'-1440-directory.png',fullPage:true});
   const next=p.locator('.meuc-pagination a[href*="page=2"]');
   check(await next.count()>0,'Pagination link available');await next.first().click();await p.waitForLoadState('domcontentloaded');check(await p.locator('.meuc-faculty-card').count()===profiles.length-12,'Directory second page');
   await go('/institution/faculty?lang=ar&department=6');check(await p.locator('.meuc-faculty-card').count()===profiles.filter(r=>r.department_id===6).length,'Anesthesia profiles linked to canonical department');
   await p.locator('#faculty-q').fill('اية');await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('.meuc-faculty-search button').click()]);check(await p.locator('.meuc-faculty-card').count()===1,'Arabic search tolerates hamza');
   await go('/institution/faculty?q=no-such-faculty-2026');check(await p.locator('.meuc-empty').count()===1&&await p.locator('.meuc-faculty-card').count()===0,'Empty search state');
   for(const profile of profiles){await go('/resource/'+profile.slug+'?lang=ar');check(await p.locator('h1').textContent()===profile.title_ar,'Profile name '+profile.slug);check(await p.locator('.meuc-faculty-identity').count()===1,'Dedicated profile '+profile.slug);
    check(await p.locator('a[href*="10.0.2.81"],.meuc-faculty-network[href*="www.google.com"]').count()===0,'No private CV or invalid placeholder '+profile.slug);
    if(profile.image){await p.locator('.meuc-faculty-profile-photo img').evaluate(img=>img.decode());check(await p.locator('.meuc-faculty-profile-photo img').evaluate(img=>img.naturalWidth>0),'Portrait loads '+profile.slug);}else check(await p.locator('.meuc-faculty-profile-photo .meuc-faculty-placeholder').count()===1,'Honest missing portrait placeholder');
   }
   await go('/resource/faculty-185?lang=ar');check(await p.locator('.meuc-faculty-network').count()===4&&await p.locator('.meuc-faculty-works>li').count()===8,'Source research profiles and works retain distinct sections');
   await p.screenshot({path:shot+'/'+engine+'-1440-profile.png',fullPage:true});
   for(const lang of ['ar','en'])for(const width of [320,390,768,1440])for(const url of ['/institution/faculty','/resource/faculty-185','/resource/faculty-221']){
    await p.setViewportSize({width,height:1000});await go(url+'?lang='+lang);check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'No horizontal overflow '+lang+'/'+width+url);
    check(await p.locator('html').getAttribute('lang')===lang,'Correct language '+lang+'/'+width+url);
    if(width===390&&lang==='ar'&&url!=='/resource/faculty-221')await p.screenshot({path:shot+'/'+engine+'-390-'+(url.includes('institution')?'directory':'profile')+'.png',fullPage:true});
   }
   await p.setViewportSize({width:390,height:900});await go('/institution/faculty?lang=ar');await p.locator('#menu-toggle').click();check(await p.locator('#menu-toggle').getAttribute('aria-expanded')==='true','Mobile menu opens');
   const link=p.locator('#meuc-navigation a[href="'+base+'/institution/faculty"]');await link.evaluate(el=>{let parent=el.parentElement;while(parent){if(parent.tagName==='DETAILS')parent.open=true;parent=parent.parentElement;}});check(await link.isVisible(),'Academic menu points inside current website');await link.click();await p.waitForLoadState('domcontentloaded');check(p.url().includes('/institution/faculty'),'Academic mobile link works');
  }else{
   const original=rows("select * from institutional_resources where slug='faculty-185'")[0],originalMetadata=JSON.parse(original.metadata);const marker='Academic QA '+Date.now();
   await go('/admin/ministry/resources/'+original.id+'/edit');await p.waitForFunction(()=>document.querySelectorAll('.note-editor').length===2);
   check(await p.locator('[data-faculty-field] input:enabled').count()===5,'Five structured research account fields');check((await p.locator('#metadata-scholar_url').inputValue()).includes('scholar.google.com'),'Legacy source link prefilled in editor');
   await p.locator('#title-ar').fill('اسم تحقق أكاديمي');await p.locator('#title-en').fill(marker);await p.locator('.note-editable').nth(0).fill('نبذة تحقق أكاديمي من لوحة الإدارة');await p.locator('.note-editable').nth(1).fill('Verified academic biography from CMS');
   await p.locator('#resource-order').fill('1');await p.locator('#resource-department').selectOption('6');await p.locator('#metadata-scholar_url').fill('');await p.locator('#metadata-orcid_url').fill('https://orcid.org/https://orcid.org/0000-0002-6890-7085');
   await p.locator('#resource-image').setInputFiles(root+'/public/uploads/favicon.png');await submit();
   const saved=rows('select * from institutional_resources where id=?',[original.id])[0],metadata=JSON.parse(saved.metadata);
   check(saved.title_en===marker&&saved.sort_order===1&&saved.department_id===6,'Names, department and order save');check(saved.image!==original.image,'New portrait saved');check(metadata.scholar_url===''&&metadata.orcid_url==='https://orcid.org/0000-0002-6890-7085','Account clear and canonical override save');
   for(const key of Object.keys(originalMetadata).filter(k=>!['scholar_url','orcid_url'].includes(k)))check(JSON.stringify(metadata[key])===JSON.stringify(originalMetadata[key]),'Preserved metadata '+key);
   await go('/resource/'+saved.slug+'?lang=ar');check((await p.locator('.meuc-faculty-bio').textContent()).includes('نبذة تحقق أكاديمي'),'Arabic biography displayed immediately');check(await p.locator('.meuc-faculty-network[href*="scholar.google"]').count()===0,'Cleared Scholar account hidden');check(await p.locator('.meuc-faculty-network[href="https://orcid.org/0000-0002-6890-7085"]').count()===1,'Updated ORCID shown');
   await go('/resource/'+saved.slug+'?lang=en');check((await p.locator('.meuc-faculty-bio').textContent()).includes('Verified academic biography'),'English biography displayed immediately');
   const editPath='/admin/ministry/resources/'+saved.id+'/edit';let html=await(await api.get(editPath)).text();const form={_token:token(html),kind:'faculty',title_ar:saved.title_ar,title_en:saved.title_en,body_ar:saved.body_ar,body_en:saved.body_en,status:'published',reviewed:'1',source_url:saved.source_url,'metadata[official_email]':metadata.official_email,'metadata[orcid_url]':'https://orcid.org.evil.test/0000-0002-6890-7085'};
   const invalid=await api.post('/admin/ministry/resources/'+saved.id,{form,headers:{Accept:'application/json'},maxRedirects:0});check(invalid.status()===422,'Spoofed account domain rejected by server');
   await go(editPath);await p.locator('#status').selectOption('draft');await submit();check((await api.get('/resource/'+saved.slug)).status()===404,'Draft profile is private');
   await go('/institution/faculty?q='+encodeURIComponent(marker));check(await p.locator('.meuc-faculty-card').count()===0,'Draft excluded from directory');
   await go(editPath);await p.locator('#status').selectOption('published');await p.locator('[name=reviewed]').check();await submit();check((await api.get('/resource/'+saved.slug)).status()===200,'Profile republishes');
   check(rows("select id from content_revisions where entity_type='resource' and entity_id=?",[saved.id]).length>=3,'Profile edits retain audit history');
   await go('/admin/ministry/resources/new?kind=guidance');check(await p.locator('[data-faculty-field] input:enabled').count()===0,'Research fields disabled for other material kinds');await p.locator('#kind').selectOption('faculty');check(await p.locator('[data-faculty-field] input:enabled').count()===5,'Changing content kind enables research fields');
   for(const width of [390,768,1440]){await p.setViewportSize({width,height:1000});await go(editPath);check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Faculty editor fits '+width);await p.screenshot({path:shot+'/admin-'+width+'.png',fullPage:true});}
  }
  check(errors.length===0,'No browser JavaScript errors');check(badFiles.length===0,'No missing local assets');
 }finally{await browser.close();await api.dispose();fs.writeFileSync('storage/app/faculty-'+(isolated?'admin':engine)+'-checks.json',JSON.stringify({date:new Date().toISOString(),base,passed,errors,badFiles},null,2));}
 console.log(JSON.stringify({base,checks:passed.length,errors,badFiles}));
})().catch(e=>{console.error(e);process.exitCode=1});
