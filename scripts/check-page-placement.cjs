/** End-to-end placement checks against the disposable, marked QA copy only. */
const {chromium,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process');const fs=require('node:fs');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Isolated QA copy required');
const report={checks:[],errors:[],badFiles:[],overflows:[],isolated:true};
const shot='/private/tmp/meuc-page-placement-review';fs.mkdirSync(shot,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
function rows(sql,params=[]){return JSON.parse(execFileSync('python3',['-c','import sqlite3,json,sys; c=sqlite3.connect(sys.argv[1]); c.row_factory=sqlite3.Row; print(json.dumps([dict(r) for r in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))',root+'/database.sqlite',sql,JSON.stringify(params)],{encoding:'utf8'}));}
(async()=>{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const api=await request.newContext({baseURL:base});const login=await(await api.get('/admin/login')).text();
 const token=login.match(/name="_token" value="([^"]+)"/)[1];
 check((await api.post('/admin/login-submit',{form:{_token:token,email:account.email,password:account.password},maxRedirects:0})).status()===302,'Isolated administrator signs in');
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 try{
  const context=await browser.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
  await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
  const p=await context.newPage();p.on('pageerror',e=>report.errors.push(e.message));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)report.badFiles.push({url:r.url(),status:r.status()});});
  async function go(url){check((await p.goto(base+url,{waitUntil:'domcontentloaded'})).status()===200,'Page responds: '+url);await p.evaluate(()=>document.fonts.ready);}
  async function save(){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'حفظ الصفحة',exact:true}).click()]);}
  const law=rows("select id from departs where depart_title='قسم القانون'")[0].id;
  const administrative=rows("select id from departs where depart_category='administration' order by id limit 1")[0].id;
  const marker='PLACEMENT-'+Date.now(),title='الرؤية والرسالة '+marker;
  await go('/admin/dynamicPages/create');await p.waitForSelector('.note-editor');
  await p.locator('.note-editor').getByRole('button',{name:'صورة',exact:true}).click();await p.locator('.modal.show').waitFor();
  await p.locator('.modal.show input[type=file]').setInputFiles(root+'/public/uploads/favicon.png');
  await p.waitForFunction(()=>[...document.querySelectorAll('.note-editable img')].some(img=>img.getAttribute('src')?.startsWith('/uploads/institution-')));
  check(true,'Page editor uploads through its authenticated image endpoint');
  if(await p.locator('.modal.show').count())await p.locator('.modal.show [data-bs-dismiss=modal]').first().click();
  check(await p.locator('#page-location option').count()===3,'Create form offers three destinations');
  check(await p.locator('#page-department').isDisabled(),'Home destination has no department');
  await p.locator('#page-location').selectOption('educational');
  check(await p.locator('#page-department option[data-category=administration]').evaluateAll(options=>options.every(o=>o.hidden&&o.disabled)),'Academic selection excludes administrative departments');
  await p.locator('#page-department').selectOption(String(law));await p.locator('#dynamic-page-title').fill(title);await p.locator('.note-editable').fill('رسالة اختبار معزولة '+marker);await p.locator('#show_on_home').selectOption('1');await p.locator('#dynamic-page-tags').fill('رؤية,رسالة');await p.locator('#dynamic-page-icon').setInputFiles(root+'/public/uploads/favicon.png');await save();
  let page=rows('select * from dynamic_pages where page_title=?',[title])[0];check(!!page&&Number(page.depart_id)===law,'Academic page is saved against Law department');
  check(await p.getByText(title,{exact:true}).count()===1,'Administrator list includes a department page');
  await go('/departs/'+law+'?lang=ar');check(await p.locator('a[href$="/page-detail/'+page.id+'"]').count()===1,'Law department displays the assigned page link');
  check(!(await(await api.get('/?lang=ar')).text()).includes(title),'Academic page is absent from homepage links');
  await go('/page-detail/'+page.id+'?lang=ar');check(await p.locator('.meuc-breadcrumb a[href$="/departs/'+law+'"]').count()===1,'Page breadcrumb points to its actual department');
  await go('/admin/dynamicPages/edit/'+page.id);check(await p.locator('#page-location').inputValue()==='educational'&&await p.locator('#page-department').inputValue()===String(law),'Edit form preserves the selected destination');
  await p.locator('#page-location').selectOption('home');await save();page=rows('select * from dynamic_pages where id=?',[page.id])[0];
  check(Number(page.depart_id)===0&&!!page.page_icon,'Moving to home clears department and keeps icon');
  check((await(await api.get('/?lang=ar')).text()).includes(title),'Moved page appears in homepage links');
  check(!(await(await api.get('/departs/'+law+'?lang=ar')).text()).includes(title),'Previous department no longer displays the page');
  await go('/admin/dynamicPages/edit/'+page.id);await p.locator('#page-location').selectOption('administration');
  check(await p.locator('#page-department').inputValue()==='','Switching destination does not retain a previous department');
  await p.locator('#page-department').selectOption(String(administrative));await save();
  check(Number(rows('select depart_id from dynamic_pages where id=?',[page.id])[0].depart_id)===administrative,'Moving to administrative department is saved');
  check((await(await api.get('/departs/'+administrative+'?lang=ar')).text()).includes(title),'Administrative department displays the assigned page');
  check(!(await(await api.get('/?lang=ar')).text()).includes(title),'Administrative page is absent from homepage');
  await go('/admin/dynamicPages/show?page_location=administration&depart_id='+administrative);check(await p.getByText(title,{exact:true}).count()===1,'Category and department filter finds its page');
  await go('/admin/dynamicPages/show?page_location=educational');check(await p.getByText(title,{exact:true}).count()===0,'Other category filter excludes the page');
  await go('/admin/dynamicPages/edit/'+page.id);await p.locator('#show_on_home').selectOption('0');await save();
  check(!(await(await api.get('/departs/'+administrative+'?lang=ar')).text()).includes(title),'Hiding link removes it from its department');
  check((await api.get('/page-detail/'+page.id+'?lang=ar')).status()===200,'Hidden link retains the direct page');
  check(rows('select page_icon from dynamic_pages where id=?',[page.id])[0].page_icon===page.page_icon,'Hiding link preserves the uploaded icon');
  check(rows('select count(*) as n from tags where page_id=?',[page.id])[0].n===2,'Relocation preserves page tags without duplicates');
  for(const width of[390,1440]){
   await p.setViewportSize({width,height:1000});
   for(const url of['/admin/dynamicPages/create','/admin/dynamicPages/edit/'+page.id,'/admin/dynamicPages/show','/departs/'+law+'?lang=ar','/departs/'+administrative+'?lang=ar','/page-detail/'+page.id+'?lang=ar']){
    await go(url);if(url.includes('/create')||url.includes('/edit/'))await p.waitForSelector('.note-editor');
    const sw=await p.evaluate(()=>document.documentElement.scrollWidth);if(sw>width+1)report.overflows.push({url,width,scrollWidth:sw});
    if(url.includes('/edit/'))await p.screenshot({path:shot+'/'+width+'-edit.png',fullPage:true});
   }
  }
  check(report.errors.length===0,'No browser JavaScript errors');check(report.badFiles.length===0,'No failed local resources');check(report.overflows.length===0,'No document overflow on phone or desktop');
  report.passed=report.checks.length;fs.writeFileSync('storage/app/page-placement-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{await browser.close();await api.dispose();}
})().catch(e=>{console.error(e);console.error(JSON.stringify(report,null,2));process.exitCode=1;});
