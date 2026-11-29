/** Nested navigation and management checks. Mutations require a disposable local QA copy. */
const {chromium,firefox,webkit,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),{execFileSync}=require('node:child_process');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Marked isolated copy required');
const report={isolated:true,checks:[],errors:[],missing:[]},out='/private/tmp/meuc-administrative-tree-review';fs.mkdirSync(out,{recursive:true});
function check(v,label){if(!v)throw Error(label);report.checks.push(label);}
function sql(query,params=[]){return JSON.parse(execFileSync('python3',['-c',"import sqlite3,json,sys; c=sqlite3.connect(sys.argv[1]);c.row_factory=sqlite3.Row;print(json.dumps([dict(r) for r in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))",root+'/database.sqlite',query,JSON.stringify(params)],{encoding:'utf8'}));}
const token=h=>h.match(/name="_token" value="([^"]+)"/)[1];
async function open(p,width,lang){await p.setViewportSize({width,height:1000});check((await p.goto(base+'/?lang='+lang,{waitUntil:'domcontentloaded'})).status()===200,'Home renders '+width+' '+lang);await p.evaluate(()=>document.fonts.ready);if(width<1280)await p.locator('#menu-toggle').click();await p.locator('[data-department-menu] > summary').click();}
(async()=>{const api=await request.newContext({baseURL:base});try{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));let html=await(await api.get('/admin/login')).text();check((await api.post('/admin/login-submit',{form:{_token:token(html),email:account.email,password:account.password},maxRedirects:0})).status()===302,'Isolated administrator signs in');
 let child,grand;const stamp=Date.now();
 for(const[name,engine,executablePath]of[['Chrome',chromium,'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'],['Firefox',firefox,'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox'],['WebKit',webkit,'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh']]){
  const b=await engine.launch({headless:true,executablePath});try{
   const c=await b.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},reducedMotion:'reduce'});await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const p=await c.newPage();p.on('pageerror',e=>report.errors.push({name,error:e.message}));p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400&&r.request().method()==='GET')report.missing.push({name,status:r.status(),url:r.url()});});
   if(name==='Chrome'){
    async function create(parent,title,english){await p.setViewportSize({width:390,height:1000});await p.goto(base+'/admin/depart/create',{waitUntil:'domcontentloaded'});await p.locator('[name=depart_title]').fill(title);await p.locator('[name=depart_title_en]').fill(english);await p.locator('#depart_category').selectOption('administration');await p.locator('#depart_type').selectOption('department');check(await p.locator('#parent_group').isVisible(),'Department parent control is visible');await p.locator('#parent_id').selectOption(String(parent));await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('form[action$="/admin/depart/store"] button[type=submit]').click()]);const rows=sql('select id,parent_id from departs where depart_title=?',[title]);check(rows.length===1&&Number(rows[0].parent_id)===parent,'Nested department saved through mobile form');return rows[0].id;}
    child=await create(31,'قسم اختبار التبعية '+stamp,'Hierarchy child '+stamp);grand=await create(child,'قسم المستوى الثالث '+stamp,'Third level '+stamp);
    await p.goto(base+'/admin/depart/edit/31',{waitUntil:'domcontentloaded'});const options=await p.locator('#parent_id option').evaluateAll(nodes=>nodes.map(n=>Number(n.value)));check(![31,32,child,grand].some(id=>options.includes(id)),'Parent chooser excludes self and every descendant');check(!options.includes(1),'Administrative parent chooser excludes academic departments');
    const parent=sql('select depart_title,depart_type,depart_category from departs where id=31')[0];html=await(await api.get('/admin/depart/edit/31')).text();check((await api.post('/admin/depart/update/31',{headers:{Accept:'application/json'},form:{_token:token(html),...parent,parent_id:grand}})).status()===422,'Server rejects descendant cycle');check(sql('select parent_id from departs where id=31')[0].parent_id===null,'Cycle attempt leaves live hierarchy in QA copy unchanged');
    await p.goto(base+'/admin/depart/edit/'+grand,{waitUntil:'domcontentloaded'});check(Number(await p.locator('#parent_id').inputValue())===child,'Editing loads the selected department parent');
   }
   const expected=sql('select count(*) as total from departs where depart_category="administration"')[0].total;
   for(const width of[320,390,768,1280,1440,1920])for(const lang of['ar','en']){
    await open(p,width,lang);const group=p.locator('[data-department-menu]');check(Number(await group.locator('.meuc-admin-panel-total').textContent())===expected,name+' total includes subdivisions');
    check(await group.locator('[data-department-search]').isVisible(),name+' search available '+width);check(await group.locator('[data-nav-department]').count()===expected,name+' all formations retained');
    const before=await group.locator('.meuc-admin-tree > [data-nav-department]').count();
    await group.locator('[data-nav-department="31"] > details > summary').click();check(await group.locator('[data-nav-department="32"] > a').isVisible(),name+' existing user child remains under its parent');
    await group.locator('[data-nav-department="'+child+'"] > details > summary').click();check(await group.locator('[data-nav-department="'+grand+'"] > a').isVisible(),name+' third-level child is accessible');
    for(const id of[31,32,child,grand])check(await group.locator('a[href="'+base+'/departs/'+id+'"]').count()===1,name+' parent and child each have one destination '+id);
    const search=group.locator('[data-department-search]');await search.fill('Third level '+stamp);check(await group.locator('[data-nav-department="'+grand+'"] > a').isVisible(),name+' searching a deep child opens ancestors');check(await group.locator('.meuc-admin-tree > [data-nav-department]:not([hidden])').count()===1,name+' search keeps only matching branch');
    check((await group.locator('[data-department-search-count]').textContent()).includes('1'),name+' localized search result count');
    await search.fill('not-a-real-department-zz');check(await group.locator('[data-department-empty]').isVisible(),name+' empty state');await search.press('Escape');check(await search.inputValue()===''&&await group.evaluate(n=>n.open),name+' Escape clears search while keeping menu open');check(await group.locator('.meuc-admin-tree > [data-nav-department]:not([hidden])').count()===before,name+' clearing restores all roots');
    await search.fill(lang==='ar'?'استعلامات':'Enquiries');check(await group.locator('[data-nav-department="32"] > a').isVisible(),name+' Arabic normalization and English search find original child');
    const dimension=await p.evaluate(()=>{const r=document.querySelector('.meuc-admin-panel').getBoundingClientRect();return{width:innerWidth,scroll:document.documentElement.scrollWidth,left:r.left,right:r.right,bottom:r.bottom}});check(dimension.scroll<=width+1&&dimension.left>=-1&&dimension.right<=width+1,name+' panel fits '+width+' '+lang);if(width>=1280)check(dimension.bottom<=1001,name+' desktop panel fits viewport height');
    if(name==='Chrome'&&[390,1440].includes(width))await p.screenshot({path:out+'/filtered-'+lang+'-'+width+'.png'});
    await group.locator('[data-department-search-clear]').click();
    const branch=group.locator('[data-nav-department="'+child+'"] > details');await branch.locator(':scope > summary').focus();await p.keyboard.press('Escape');check(!await branch.evaluate(n=>n.open)&&await group.evaluate(n=>n.open),name+' Escape closes only nearest subdivision');
    await group.locator('[data-department-search]').focus();await p.keyboard.press('Escape');check(width<1280?await p.locator('#menu-toggle').getAttribute('aria-expanded')==='false':!await group.evaluate(n=>n.open),name+' Escape then closes navigation');
   }
   if(name==='Chrome'){
    await open(p,1440,'ar');await p.locator('[data-department-search]').fill('Third level '+stamp);await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('[data-nav-department="'+grand+'"] > a').click()]);check(new URL(p.url()).pathname==='/departs/'+grand,'Child link opens its own public page');
    const plain=await b.newContext({javaScriptEnabled:false,viewport:{width:1440,height:1000}});await plain.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());const nojs=await plain.newPage();await nojs.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});await nojs.locator('[data-department-menu] > summary').click();await nojs.locator('[data-nav-department="31"] > details > summary').click();check(await nojs.locator('[data-nav-department="32"] > a').isVisible(),'Nested navigation works without JavaScript');check(!await nojs.locator('[data-department-search]').isVisible(),'Inactive search is hidden without JavaScript');await plain.close();
   }
   await c.close();
  }finally{await b.close();}console.log(name+' administrative hierarchy checked');
 }
 check(report.errors.length===0,'No JavaScript errors');check(report.missing.length===0,'No failed local GET assets');report.passed=report.checks.length;
 }finally{await api.dispose();fs.writeFileSync('storage/app/administrative-tree-browser-checks.json',JSON.stringify(report,null,2));}
 console.log(JSON.stringify({passed:report.passed,errors:report.errors,missing:report.missing}));
})().catch(e=>{console.error(e);process.exitCode=1});
