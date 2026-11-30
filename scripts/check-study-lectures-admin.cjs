/** Mutations are restricted to the marked localhost:8001 SQLite/storage clone. */
const {chromium,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process'),fs=require('node:fs'),crypto=require('node:crypto');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8')!==process.cwd())throw Error('Isolated test clone required');
const report={isolated:true,checks:[],errors:[],missing:[]},out='/private/tmp/meuc-study-lectures-admin-review';fs.mkdirSync(out,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
function rows(sql,params=[]){return JSON.parse(execFileSync('python3',['-c','import sqlite3,json,sys;c=sqlite3.connect(sys.argv[1]);c.row_factory=sqlite3.Row;print(json.dumps([dict(x) for x in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))',root+'/database.sqlite',sql,JSON.stringify(params)],{encoding:'utf8'}));}
const token=html=>html.match(/name="_token" value="([^"]+)"/)[1];
(async()=>{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['-d','display_errors=0','-d','log_errors=0','scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const api=await request.newContext({baseURL:base});
 const login=await api.get('/admin/login');check((await api.post('/admin/login-submit',{form:{_token:token(await login.text()),email:account.email,password:account.password},maxRedirects:0})).status()===302,'Isolated test login');
 const b=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
 try {
  const c=await b.newContext({storageState:await api.storageState(),reducedMotion:'reduce',viewport:{width:1440,height:1000}});await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const p=await c.newPage();
  p.on('pageerror',e=>report.errors.push(e.message));p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400)report.missing.push({url:r.url(),status:r.status()});});
  async function go(path){check((await p.goto(base+path,{waitUntil:'domcontentloaded'})).status()===200,'Editor page '+path);await p.evaluate(()=>document.fonts.ready);}
  async function save(){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'حفظ المادة',exact:true}).click()]);check(await p.locator('.alert-danger').count()===0,'Form saves without validation errors');}
  await go('/admin/ministry/resources?kind=lecture');
  check(await p.locator('.meuc-resource-table tbody tr').count()===25,'All imported lectures are manageable');
  check(await p.locator('.sidebar-menu a[href$="/admin/ministry/resources?kind=lecture"]').count()===1,'Independent lecture navigation entry');
  check(await p.locator('.sidebar-menu a[href$="/admin/ministry/resources?kind=lecture"]').evaluate(n=>n.classList.contains('is-active')),'Lecture navigation is active');
  await p.getByRole('link',{name:'إضافة مادة',exact:true}).click();check(await p.locator('#kind').inputValue()==='lecture','Add shortcut selects lecture kind');
  await p.locator('#title-ar').fill('محاضرة تحقق معزولة');await p.locator('#title-en').fill('Isolated lecture QA');await p.locator('#metadata-faculty_id').selectOption('60');await p.locator('#resource-department').selectOption('1');await p.locator('#resource-order').fill('0');await p.locator('#source-url').fill('https://academic.meuc.edu.iq/showlectures');
  await save();let item=rows("select * from institutional_resources where title_en='Isolated lecture QA'")[0];check(item.status==='draft','New lecture saves as draft');
  await p.locator('#status').selectOption('published');await p.locator('[name=reviewed]').check();await p.locator('#resource-document').setInputFiles('storage/app/lecture-source-20261130/lecture-657.pdf');await save();item=rows('select * from institutional_resources where id=?',[item.id])[0];check(item.status==='published'&&JSON.parse(item.metadata).faculty_id==='60','New lecture publishes with faculty association');
  const missing=rows("select * from institutional_resources where slug='study-lecture-707'")[0];await go('/admin/ministry/resources/'+missing.id+'/edit');check(await p.locator('[data-lecture-field] .alert-warning').isVisible(),'Missing source file can be completed in editor');
  await p.locator('#resource-document').setInputFiles('storage/app/lecture-source-20261130/lecture-657.pdf');await p.locator('#lecture-document-en').setInputFiles('storage/app/lecture-source-20261130/lecture-659.docx');await save();
  const updated=rows('select * from institutional_resources where id=?',[missing.id])[0];check(Boolean(updated.document&&updated.document_en),'Arabic/default and English files save independently');
  for(const[lang,file]of[['ar','lecture-657.pdf'],['en','lecture-659.docx']]){
   const r=await api.get('/resource/study-lecture-707/document?lang='+lang);check(r.status()===200,'Newly attached '+lang+' document downloads');check(crypto.createHash('sha256').update(await r.body()).digest('hex')===crypto.createHash('sha256').update(fs.readFileSync('storage/app/lecture-source-20261130/'+file)).digest('hex'),'Correct attachment selected for '+lang);
  }
  check(rows("select * from content_revisions where entity_id=? and entity_type='resource'",[missing.id]).length>=2,'Before/after history includes imported and replaced attachment');
  await p.locator('#kind').selectOption('guidance');check(!await p.locator('[data-lecture-field]').isVisible()&&await p.locator('#metadata-faculty_id').isDisabled(),'Lecture fields disable on other content kinds');await p.locator('#kind').selectOption('lecture');check(await p.locator('#metadata-faculty_id').isEnabled(),'Lecture controls restore when selected');
  for(const width of [320,390,768,1440]){
   await p.setViewportSize({width,height:1000});await go('/admin/ministry/resources?kind=lecture');check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'List fits '+width);await go('/admin/ministry/resources/'+missing.id+'/edit');check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Editor fits '+width);if([390,1440].includes(width))await p.screenshot({path:out+'/editor-'+width+'.png',fullPage:true});
  }
  check(report.errors.length===0,'No admin JavaScript errors');check(report.missing.length===0,'No failed admin pages or local assets');await c.close();
 }finally{await b.close();await api.dispose();report.passed=report.checks.length;fs.writeFileSync('storage/app/study-lectures-admin-checks.json',JSON.stringify(report,null,2));}
 console.log(JSON.stringify({passed:report.passed,errors:report.errors,missing:report.missing}));
})().catch(e=>{console.error(e);process.exitCode=1;});
