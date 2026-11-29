/** Writes only to the marked clone on port8001. Never run against the active preview. */
const{chromium,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const{execFileSync}=require('node:child_process');const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||!fs.existsSync(root+'/.meuc-admin-test'))throw new Error('Marked isolated test root required');
const passed=[],pageErrors=[],badFiles=[],overflows=[];const shot='/private/tmp/meuc-admin-content-review';fs.mkdirSync(shot,{recursive:true});
const marker='CMS-'+Date.now();
function check(ok,label){if(!ok)throw new Error(label);passed.push(label);}
function rows(sql,params=[]){return JSON.parse(execFileSync('python3',['-c',`import sqlite3,json,sys
c=sqlite3.connect(sys.argv[1]);c.row_factory=sqlite3.Row;print(json.dumps([dict(r)for r in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))`,root+'/database.sqlite',sql,JSON.stringify(params)],{encoding:'utf8'}));}
function csrf(html){return html.match(/name="_token" value="([^"]+)"/)[1];}
(async()=>{
 const baseline=rows('select logo,favicon,theme_color_1,theme_color_2,video_status from settings where id=1')[0];
 const slider=fs.readFileSync(root+'/app/meuc-home-slider.json','utf8');
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const api=await request.newContext({baseURL:base});let r=await api.get('/admin/login');const auth=await api.post('/admin/login-submit',{form:{_token:csrf(await r.text()),email:account.email,password:account.password},maxRedirects:0});check(auth.status()===302,'Isolated administrator signs in');
 const b=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const c=await b.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
 await c.route('**/*',route=>route.request().url().startsWith(base)?route.continue():route.abort());
 const p=await c.newPage();p.on('pageerror',e=>pageErrors.push(e.message));p.on('response',res=>{if(res.url().startsWith(base)&&res.status()>=400)badFiles.push({url:res.url(),status:res.status()});});
 async function go(url){const response=await p.goto(base+url,{waitUntil:'domcontentloaded'});check(response.status()===200,'Page responds: '+url);await p.evaluate(()=>document.fonts.ready);return response;}
 async function submit(label){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:label,exact:true}).click()]);}
 async function editorReady(n){await p.waitForFunction(count=>document.querySelectorAll('.note-editor').length===count,n);}
 async function snapshot(name,full=false){await p.screenshot({path:shot+'/'+name+'.png',fullPage:full});}
 try{
  await go('/admin/content');check(await p.getByRole('heading',{name:'إدارة محتوى الموقع',exact:true}).count()===1,'Content centre is visible');
  await snapshot('1440-content-centre',true);
  // Test the actual offline editor, cover/file uploads, draft/public access, and homepage links.
  await go('/admin/ministry/resources/new');await editorReady(2);const ed=p.locator('.note-editor').first();
  await ed.getByRole('button',{name:'تنسيق',exact:true}).click();check(await ed.locator('.note-style .dropdown-menu').isVisible(),'Rich-text format dropdown works');await p.keyboard.press('Escape');
  await ed.getByRole('button',{name:'صورة',exact:true}).click();await p.locator('.modal.show').waitFor();
  await p.locator('.modal.show input[type=file]').setInputFiles(root+'/public/uploads/favicon.png');
  await p.waitForFunction(()=>[...document.querySelectorAll('.note-editable img')].some(img=>img.getAttribute('src')?.startsWith('/uploads/institution-')));check(true,'Editor picture uploads to a local file');
  if(await p.locator('.modal.show').count())await p.locator('.modal.show [data-bs-dismiss=modal]').first().click();
  await p.locator('#title-ar').fill('دليل تحكم '+marker);await p.locator('#title-en').fill('CMS control guide '+marker);
  await p.locator('.note-editable').nth(0).fill('محتوى الدليل '+marker);await p.locator('.note-editable').nth(1).fill('English guide '+marker);
  await p.locator('#source-url').fill('https://meuc.edu.iq/about');await p.locator('[name=show_on_home][type=checkbox]').check();await p.locator('#resource-order').fill('1');
  await p.locator('#resource-image').setInputFiles(root+'/public/uploads/favicon.png');
  const document=fs.readdirSync(root+'/app/institutional-documents').map(n=>({n,size:fs.statSync(root+'/app/institutional-documents/'+n).size})).sort((a,b)=>b.size-a.size)[0];
  await p.locator('#resource-document').setInputFiles(root+'/app/institutional-documents/'+document.n);await submit('حفظ المادة');
  let resource=rows('select * from institutional_resources where title_en=?',['CMS control guide '+marker])[0];check(!!resource&&resource.status==='draft','Draft content is saved');
  check((await api.get('/resource/'+resource.slug)).status()===404,'Draft page is private');check((await api.get('/resource/'+resource.slug+'/document')).status()===404,'Draft document is private');
  check((await api.get('/admin/ministry/resources/'+resource.id+'/document')).status()===200,'Administrator can download draft attachment');
  check(!(await (await api.get('/?lang=ar')).text()).includes('دليل تحكم '+marker),'Draft link does not appear on homepage');
  await editorReady(2);await p.locator('#status').selectOption('published');await p.locator('[name=reviewed]').check();await submit('حفظ المادة');
  resource=rows('select * from institutional_resources where id=?',[resource.id])[0];
  const download=await api.get('/resource/'+resource.slug+'/document');const original=fs.readFileSync(root+'/app/institutional-documents/'+document.n);
  check(download.status()===200&&crypto.createHash('sha256').update(await download.body()).digest('hex')===crypto.createHash('sha256').update(original).digest('hex'),'Published large document is byte-identical');
  check((await api.get('/'+resource.image)).status()===200,'Editable cover image is accessible');
  const homeHtml=await(await api.get('/?lang=ar')).text();check(homeHtml.includes('دليل تحكم '+marker),'Published featured link appears on homepage');
  await go('/admin/content/bindings');await p.locator('#binding-about').selectOption(resource.slug);await submit('حفظ ربط الصفحات وعناوينها');
  check((await(await api.get('/about?lang=ar')).text()).includes('محتوى الدليل '+marker),'About page reads the selected resource');
  let token=csrf(await(await api.get('/admin/ministry/resources/'+resource.id+'/edit')).text());
  r=await api.post('/admin/ministry/resources/'+resource.id,{form:{_token:token,kind:'guidance',title_ar:resource.title_ar,title_en:resource.title_en,status:'published',reviewed:'1',source_url:resource.source_url,body_ar:'<p>تعديل مباشر '+marker+'</p>',body_en:'<p>Live English '+marker+'</p>'},maxRedirects:0});check(r.status()===302,'Resource updates through the same editor endpoint');
  check((await(await api.get('/about?lang=ar')).text()).includes('تعديل مباشر '+marker),'About page changes immediately after resource edit');
  check((await(await api.get('/about?lang=en')).text()).includes('Live English '+marker),'Corresponding English page changes immediately');
  const legacy=await api.get('/admin/page/about',{maxRedirects:0});check(legacy.status()===302&&legacy.headers().location.includes('/resources/'+resource.id+'/edit'),'Old About menu opens the connected editor');
  // Structured admissions table, rows, poster upload and corresponding public admissions page.
  await go('/admin/ministry/resources/new?kind=admissions');await editorReady(2);
  await p.locator('#title-ar').fill('قبول تحكم '+marker);await p.locator('#title-en').fill('CMS admissions '+marker);await p.locator('#resource-year').fill('2026-2027');
  await p.locator('.note-editable').nth(0).fill('مقدمة قبول '+marker);await p.locator('.note-editable').nth(1).fill('Admissions intro '+marker);await p.locator('#source-url').fill('https://meuc.edu.iq/news-detail/944');
  await p.locator('[data-manage-fees]').check();let fee=p.locator('[data-fee-row]').nth(0);await fee.locator('[data-fee-field=department_id]').selectOption('5');await fee.locator('[data-fee-field=annual_iqd]').fill('1234567');await fee.locator('[data-fee-field=morning_cutoff]').fill('67.5');await fee.locator('[data-fee-field=evening_cutoff]').fill('64.5');await fee.locator('[data-fee-poster]').setInputFiles(root+'/public/uploads/favicon.png');
  await p.waitForFunction(()=>document.querySelector('[data-poster-url]').value.startsWith('/uploads/institution-'));check(true,'Fee poster uploads without requiring a remote URL');
  await p.locator('[data-add-fee]').click();fee=p.locator('[data-fee-row]').nth(1);await fee.locator('[data-fee-field=department_id]').selectOption('24');await fee.locator('[data-fee-field=annual_iqd]').fill('2345678');
  await p.locator('#status').selectOption('published');await p.locator('[name=reviewed]').check();await submit('حفظ المادة');
  const admission=rows('select * from institutional_resources where title_en=?',['CMS admissions '+marker])[0];check(!!admission,'Structured admissions resource saves');
  check(JSON.parse(admission.metadata).fee_rows.length===2,'Both fee rows are persisted');
  await go('/admin/content/bindings');await p.locator('#binding-admissions').selectOption(admission.slug);await submit('حفظ ربط الصفحات وعناوينها');
  check((await(await api.get('/faq?lang=ar')).text()).includes('1,234,567'),'Admissions page uses the selected fee table');
  await go('/admin/ministry/resources/'+admission.id+'/edit');await editorReady(2);await p.locator('[data-fee-field=annual_iqd]').first().fill('3456789');await submit('حفظ المادة');
  for(const lang of['ar','en']){const html=await(await api.get('/faq?lang='+lang)).text();check(html.includes('3,456,789')&&!html.includes('1,234,567'),'Updated fees replace previous figures in '+lang);}
  // Homepage settings and copy preserve the slider, images, colours and unrelated fields.
  await go('/admin/content/home');await editorReady(10);const linkRow=p.locator('[name="blocks[links][title_ar]"]').locator('..').locator('..').locator('..');
  await p.locator('[name="blocks[links][title_ar]"]').fill('روابط تحكم '+marker);await p.locator('[name="blocks[news][enabled]"][type=checkbox]').uncheck();
  for(let n=0;n<6;n++)await p.getByRole('button',{name:'رفع روابط مهمة',exact:true}).click();
  await submit('حفظ ترتيب الرئيسية وعناوينها');
  await go('/?lang=ar');const sections=await p.locator('[data-home-section]').evaluateAll(ns=>ns.map(n=>n.dataset.homeSection));check(sections[0]==='links'&&!sections.includes('news'),'Homepage order, title and visibility follow admin settings');
  check(await p.getByRole('heading',{name:'روابط تحكم '+marker,exact:true}).count()===1,'Custom homepage heading is visible');
  await go('/admin/content/home');await editorReady(10);await p.locator('#copy-home_mission').locator('..').locator('.note-editable').fill('نبذة تحكم '+marker);await p.locator('#copy-home_mission_en').locator('..').locator('.note-editable').fill('Home introduction '+marker);await p.locator('#copy-ranking_overview_text').locator('..').locator('.note-editable').fill('لماذا تحكم '+marker);await submit('حفظ محتوى الرئيسية');
  check((await(await api.get('/?lang=ar')).text()).includes('نبذة تحكم '+marker),'Home introduction is edited independently from the full About page');
  check((await(await api.get('/?lang=ar')).text()).includes('لماذا تحكم '+marker),'Why-our-college content changes');
  check(JSON.stringify(rows('select logo,favicon,theme_color_1,theme_color_2,video_status from settings where id=1')[0])===JSON.stringify(baseline),'Homepage edits preserve logo, palette and video setting');
  check(fs.readFileSync(root+'/app/meuc-home-slider.json','utf8')===slider,'Existing slider settings are untouched');
  await go('/admin/content/directory');await p.locator('[name="blocks[faculty][title_ar]"]').fill('تدريسيو تحكم '+marker);await p.locator('[name="blocks[related-sites][enabled]"][type=checkbox]').uncheck();await submit('حفظ أبواب الدليل');
  check((await(await api.get('/institution/faculty?lang=ar')).text()).includes('تدريسيو تحكم '+marker),'Directory title is used on public section');
  check((await api.get('/institution/related-sites')).status()===404,'Disabled directory section is not public');
  check(!(await(await api.get('/?lang=ar')).text()).includes('/institution/related-sites'),'Disabled section is removed from footer links');
  // Contact data and footer copy are controlled from the same form.
  await go('/admin/content/contact');await p.locator('#address-ar').fill('عنوان تحكم '+marker);await p.locator('#address-en').fill('CMS address '+marker);await p.locator('#footer-ar').fill('فوتر تحكم '+marker);await submit('حفظ بيانات الاتصال والفوتر');
  let html=await(await api.get('/contact?lang=ar')).text();check(html.includes('عنوان تحكم '+marker)&&html.includes('فوتر تحكم '+marker),'Contact and footer share current address/copy');
  // Annual records support explicit editing, publishing and hiding.
  await go('/admin/ministry/statistics');await p.locator('#stat-year').fill('2026-2027');await p.locator('#stat-students').fill('123');await p.locator('#stat-source').fill('https://meuc.edu.iq/');await submit('حفظ السجل');
  const stat=rows('select * from institutional_statistics where academic_year=?',['2026-2027'])[0];check(!!stat&&stat.faculty===null,'Unknown statistics remain null');
  check(await p.locator('#stat-students').inputValue()==='123','Statistics editor pre-fills the selected record');
  await p.locator('#stat-students').fill('321');await p.locator('#stat-status').selectOption('published');await submit('حفظ السجل');
  check(rows('select students from institutional_statistics where id=?',[stat.id])[0].students===321,'Editing changes the selected statistical record');
  r=await api.post('/admin/ministry/statistics/'+stat.id+'/hide',{form:{_token:csrf(await(await api.get('/admin/ministry/statistics')).text())},maxRedirects:0});check(r.status()===302&&rows('select status from institutional_statistics where id=?',[stat.id])[0].status==='draft','A published statistic can be hidden without deleting it');
  // Follow-up notes stay private and encrypted; test mail transport is array.
  await go('/feedback/alumni?lang=ar');await p.locator('#feedback-name').fill('خريج تحكم '+marker);await p.locator('#feedback-email').fill('qa@example.test');await p.locator('#feedback-year').fill('2025');await p.locator('#feedback-message').fill('رسالة تحقق معزولة '+marker);await p.locator('[name=privacy_consent]').check();await submit('إرسال المشاركة');
  await go('/admin/ministry/feedback?kind=alumni');const message=p.locator('details.card').first();await message.locator('summary').click();await message.locator('[name=status]').selectOption('in_progress');await message.locator('[name=internal_notes]').fill('ملاحظة داخلية '+marker);await submit('حفظ المتابعة');
  const feedback=rows('select status,internal_notes from institutional_feedback order by id desc limit 1')[0];check(feedback.status==='in_progress'&&!feedback.internal_notes.includes('ملاحظة داخلية'),'Follow-up status is saved and notes are encrypted');
  // Administrative and public layouts fit phone, tablet and desktop after the edits.
  for(const width of[390,768,1440]){
   await p.setViewportSize({width,height:1000});for(const url of['/admin/content','/admin/content/home','/admin/content/bindings','/admin/content/directory','/admin/content/contact','/admin/ministry/resources/'+admission.id+'/edit','/admin/ministry/statistics','/admin/ministry/feedback','/?lang=ar','/faq?lang=ar','/institution/faculty?lang=en']){
    await go(url);await p.waitForTimeout(50);const sw=await p.evaluate(()=>document.documentElement.scrollWidth);if(sw>width+1)overflows.push({width,url,scrollWidth:sw});
    if([390,1440].includes(width)&&['/admin/content','/admin/ministry/resources/'+admission.id+'/edit','/faq?lang=ar'].includes(url))await snapshot(width+'-'+url.split('?')[0].replaceAll('/','-'),true);
   }
  }
  check(overflows.length===0,'No horizontal overflow on admin/public pages: '+JSON.stringify(overflows));
  check(pageErrors.length===0,'No browser JavaScript errors: '+JSON.stringify(pageErrors));check(badFiles.length===0,'All local browser resources respond: '+JSON.stringify(badFiles));
  // Unpublishing linked content also removes it from the connected page and homepage.
  token=csrf(await(await api.get('/admin/ministry/resources/'+resource.id+'/edit')).text());await api.post('/admin/ministry/resources/'+resource.id+'/archive',{form:{_token:token},maxRedirects:0});
  check((await api.get('/resource/'+resource.slug)).status()===404,'Archived resource page is hidden');check((await api.get('/resource/'+resource.slug+'/document')).status()===404,'Archived attachment is hidden');
  check(!(await(await api.get('/about?lang=ar')).text()).includes('تعديل مباشر '+marker),'Archived bound content is not replaced by stale page copy');
  const report={passed:passed.length,checks:passed,pageErrors,badFiles,overflows,testServer:base,isolated:true,screenshots:shot};
  fs.writeFileSync('storage/app/admin-content-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{await api.dispose();await b.close();}
})().catch(error=>{console.error(error);console.error(JSON.stringify({passed,pageErrors,badFiles,overflows},null,2));process.exit(1)});
