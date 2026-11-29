/** Read-only public crawl and temporary admin fixture checks against the isolated local preview. */
const {chromium,request}=require(process.env.PLAYWRIGHT_MODULE||'/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process');const fs=require('node:fs');
const root=process.cwd(),base='http://127.0.0.1:8000',passed=[],errors=[],badResponses=[],overflows=[];
function check(value,label){if(!value)throw new Error(label);passed.push(label);}
const token=html=>{const match=html.match(/name="_token" value="([^"]+)"/);if(!match)throw new Error('CSRF token absent');return match[1];};
const fixture=(...args)=>JSON.parse(execFileSync('/opt/homebrew/bin/php',['-d','error_reporting=22527','-d','display_errors=0','-d','log_errors=0','scripts/content-test-fixtures.php',...args],{encoding:'utf8'})||'null');
const data=JSON.parse(execFileSync('python3',['-c',`import sqlite3,json
c=sqlite3.connect('database/database.sqlite')
print(json.dumps({'resources':c.execute("select slug,document from institutional_resources where status='published' and reviewed_at is not null").fetchall(),'posts':[r[0]for r in c.execute('select id from posts')],'departs':[r[0]for r in c.execute('select id from departs')],'albums':[r[0]for r in c.execute('select slug from albums')]}))`],{encoding:'utf8'}));
(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
 const context=await browser.newContext({viewport:{width:390,height:900},reducedMotion:'reduce',locale:'ar-IQ'});
 await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
 const page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));
 page.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400&&!r.url().includes('/contact-submit'))badResponses.push({url:r.url(),status:r.status()});});
 const localLinks=new Set();fs.mkdirSync('/private/tmp/meuc-ministry-review',{recursive:true});let users;
 try{
  const api=await request.newContext({baseURL:base});
  const routes=['/','/about','/faq','/contact','/privacy-policy','/graduates','/album-gallery','/photo-gallery','/video-gallery','/sis/home','/sis/depart/1','/bologna','/sitemap','/college-directory','/enquiries','/feedback/alumni','/feedback/employer',...data.departs.map(id=>'/departs/'+id),...data.posts.map(id=>'/news-detail/'+id),...data.albums.map(slug=>'/album/'+slug),...data.resources.map(([slug])=>'/resource/'+slug)];
  for(const lang of ['ar','en']){
   for(const path of routes){const r=await api.get(path+'?lang='+lang);if(r.status()!==200)throw new Error('Public route '+r.status()+': '+path+' '+lang);}
   check(true,`All ${routes.length} public routes return 200 in ${lang}`);
  }
  for(const [slug,doc]of data.resources.filter(([,doc])=>doc)){const r=await api.get('/resource/'+slug+'/document');check(r.status()===200,'Published attachment: '+slug);}
  const xml=await api.get('/sitemap.xml');check(xml.status()===200&&(await xml.text()).includes('xmlns'),'XML sitemap responds');
  check((await (await api.get('/robots.txt')).text()).includes('Disallow: /'),'Local preview remains excluded from indexing');
  const selected=['/','/faq','/about','/departs/1','/departs/2','/departs/3','/news-detail/'+data.posts.at(-1),'/graduates','/album-gallery','/album/'+data.albums.at(-1),'/video-gallery','/college-directory','/institution/programmes','/institution/faculty','/institution/repository','/institution/statistics','/institution/related-sites','/resource/admissions-2026-2027','/resource/faculty-185','/resource/programme-39','/resource/academic-calendar-2024-2025','/enquiries','/feedback/employer','/contact','/bologna'];
  for(const lang of ['ar','en'])for(const width of [390,768,1440]){
   await page.setViewportSize({width,height:900});
   for(const path of selected){
    const r=await page.goto(base+path+'?lang='+lang,{waitUntil:'domcontentloaded'});if(r.status()!==200)throw new Error('Visual page failed: '+path);
    await page.evaluate(()=>document.fonts.ready);
    const dim=await page.evaluate(()=>({w:innerWidth,sw:document.documentElement.scrollWidth}));
    if(dim.sw>dim.w+1)overflows.push({lang,width,path,...dim});
    const links=await page.locator('a[href]').evaluateAll(nodes=>nodes.map(n=>n.href));for(const l of links)if(l.startsWith(base)){const u=new URL(l);localLinks.add(u.pathname+u.search);}
    if(['/','/faq','/institution/faculty','/resource/admissions-2026-2027'].includes(path)) {
     await page.locator('img[loading=lazy]').evaluateAll(ns=>ns.forEach(n=>n.loading='eager'));
     await page.evaluate(()=>Promise.all([...document.images].map(img=>img.complete?Promise.resolve():new Promise(resolve=>{img.addEventListener('load',resolve,{once:true});img.addEventListener('error',resolve,{once:true});setTimeout(resolve,8000)}))));
     const broken=await page.locator('img').evaluateAll(ns=>ns.filter(n=>n.src.startsWith(location.origin)&&(!n.complete||!n.naturalWidth)).map(n=>n.src));
     if(broken.length)throw new Error('Broken local images: '+JSON.stringify(broken));
    }
    if(['/','/faq','/institution/faculty','/resource/admissions-2026-2027'].includes(path))await page.screenshot({path:`/private/tmp/meuc-ministry-review/${lang}-${width}-${path==='/'?'home':path.slice(1).replaceAll('/','-')}.png`,fullPage:true});
   }
   check(true,`Visual routes rendered: ${lang} ${width}`);
  }
  check(overflows.length===0,'No horizontal overflow at 390/768/1440 in both languages: '+JSON.stringify(overflows));
  check(errors.length===0,'No JavaScript page errors: '+JSON.stringify(errors));
  await page.setViewportSize({width:390,height:900});await page.goto(base+'/?lang=ar');
  const sections=await page.locator('[data-home-section]').evaluateAll(ns=>ns.map(n=>n.dataset.homeSection));
  check(sections.join(',')==='counters,about,why,news,announcements,links,numbers,top-students,videos','Homepage order is preserved');
  check(await page.locator('[data-home-video]').count()===5,'Homepage shows exactly the latest five videos');
  check(await page.locator('[data-meuc-counter=labs] strong').innerText()==='29','Laboratories use the official value 29');
  check(await page.locator('.meuc-preview-label').count()===0,'Preview label has been removed');
  check(await page.locator('[data-student-card]:visible').count()>=9,'Sourced honours are visible without an invented academic year');
  await page.locator('#menu-toggle').click();check(await page.locator('#menu-toggle').getAttribute('aria-expanded')==='true','Mobile menu opens');
  await page.screenshot({path:'/private/tmp/meuc-ministry-review/ar-390-menu.png'});await page.keyboard.press('Escape');
  check(await page.locator('#menu-toggle').getAttribute('aria-expanded')==='false','Mobile menu closes with Escape');
  await page.goto(base+'/institution/faculty?lang=ar&q=Farid&department=24');
  await page.locator('.meuc-language button').click();await page.waitForLoadState('domcontentloaded');
  check(new URL(page.url()).pathname==='/institution/faculty'&&new URL(page.url()).searchParams.get('q')==='Farid'&&await page.locator('html').getAttribute('lang')==='en','Language switch retains the current page and filters');
  // Forms validate client/server consent without delivering an external message.
  await page.goto(base+'/contact?lang=ar');await page.locator('#contact-name').fill('Local consent check');await page.locator('#contact-email').fill('qa@example.test');await page.locator('#contact-message').fill('Temporary consent validation only.');
  await page.locator('.form_contact_ajax button').click();await page.waitForFunction(()=>document.querySelector('.privacy_consent_error').textContent.trim());check(!!await page.locator('.privacy_consent_error').innerText(),'Contact requires explicit privacy consent');
  for(const url of localLinks){const r=await api.get(url);if(r.status()>=400)throw new Error('Broken internal link '+r.status()+': '+url);}
  check(true,`All ${localLinks.size} discovered internal links respond`);
  users=fixture('create');const admin=await request.newContext({baseURL:base});
  const login=await admin.get('/admin/login');const result=await admin.post('/admin/login-submit',{form:{_token:token(await login.text()),email:users.admin.email,password:users.admin.password},maxRedirects:0});check(result.status()===302,'Temporary administrator can sign in');
  for(const path of ['/admin/ministry','/admin/ministry/resources','/admin/ministry/resources/new','/admin/ministry/statistics','/admin/ministry/feedback','/admin/setting','/admin/video/create','/admin/album/create','/admin/photo/create','/admin/post/show','/admin/dynamicPages/show']){const r=await admin.get(path);check(r.status()===200,'Admin page: '+path);}
  for(const [field,path]of [['caption_en','/admin/video/create'],['name_en','/admin/album/create'],['caption_en','/admin/photo/create']])check((await (await admin.get(path)).text()).includes('name="'+field+'"'),'Media English field is editable: '+path);
  for(const [slug]of data.resources){const id=JSON.parse(execFileSync('python3',['-c',`import sqlite3,json
c=sqlite3.connect('database/database.sqlite');print(json.dumps(c.execute('select id from institutional_resources where slug=?',(${JSON.stringify(slug)},)).fetchone()[0]))`],{encoding:'utf8'}));const r=await admin.get('/admin/ministry/resources/'+id+'/edit');if(r.status()!==200)throw new Error('Resource editor failed '+slug);}
  check(true,'All imported resources remain editable');
  await api.dispose();await admin.dispose();
  const report={passed:passed.length,checks:passed,publicRoutes:routes.length,languages:2,visualPages:selected.length*6,internalLinks:localLinks.size,errors,badResponses,overflows,screenshots:'/private/tmp/meuc-ministry-review'};
  fs.writeFileSync('storage/app/ministry-preview-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{if(users)fixture('clean',String(users.admin.id),String(users.author.id));await browser.close();}
})().catch(e=>{console.error(e);console.error(JSON.stringify({passed,overflows,errors,badResponses},null,2));process.exit(1)});
