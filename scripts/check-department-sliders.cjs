/** All uploads, posts, and configuration changes use the marked isolated QA copy. */
const pw=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs=require('node:fs'),crypto=require('node:crypto'),{execFileSync}=require('node:child_process');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001',engine=process.argv[2]||'chromium';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||!fs.existsSync(root+'/.meuc-admin-test')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Marked isolated QA copy required');
const paths={chromium:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',firefox:'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox',webkit:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh'};
const passed=[],errors=[],missing=[],shots='/private/tmp/meuc-department-sliders-review';fs.mkdirSync(shots,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);passed.push(label);}
function hash(path){return fs.existsSync(path)?crypto.createHash('sha256').update(fs.readFileSync(path)).digest('hex'):'absent';}
const configPath=id=>root+'/app/meuc-department-sliders/'+id+'.json';
const config=id=>JSON.parse(fs.readFileSync(configPath(id),'utf8'));
(async()=>{const b=await pw[engine].launch({headless:true,executablePath:paths[engine]});try{
 const c=await b.newContext({viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
 await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
 const u=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 let html=await(await c.request.get(base+'/admin/login')).text();
 const auth=await c.request.post(base+'/admin/login-submit',{form:{_token:html.match(/name="_token" value="([^"]+)"/)[1],email:u.email,password:u.password},maxRedirects:0});check(auth.status()===302,'Isolated administrator signs in');
 const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));p.on('dialog',dialog=>dialog.accept());
 p.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400&&r.request().resourceType()!=='document')missing.push(r.status()+' '+r.url());});
 const homeBefore=hash(root+'/app/meuc-home-slider.json'),otherBefore=hash(configPath(1));
 const picker=await p.goto(base+'/admin/department-sliders',{waitUntil:'domcontentloaded'});check(picker.status()===200,'Department slider tab opens');
 check(await p.locator('.sidebar-menu a[href$="/admin/department-sliders"]').count()===1,'Dedicated sidebar tab is visible');
 await p.locator('#slider-department').selectOption('5');await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:'فتح سلايدر القسم',exact:true}).click()]);
 check(new URL(p.url()).pathname==='/admin/department-sliders/5','Department chooser opens the correct studio');
 check((await p.locator('#studio-slide-form').getAttribute('action')).includes('/admin/department-sliders/5/'),'Slide editor posts only to the selected department');
 check((await p.locator('#studio-preview').getAttribute('src')).includes('/admin/department-sliders/5/preview'),'Live preview stays within the selected department');
 const title='فحص سلايدر القانون '+engine+' '+Date.now(),english='Law department '+engine;
 async function openNew(){await p.goto(base+'/admin/department-sliders/5?slide=new',{waitUntil:'domcontentloaded'});}
 async function saveSlide(label){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name:label,exact:true}).click()]);check(await p.locator('.studio-error').count()===0,'Slide saves without validation errors');}
 await openNew();await p.locator('#slide-title-ar').fill(title);await p.locator('#slide-title-en').fill(english);
 await p.locator('#studio-image').setInputFiles(root+'/public/meuc-design/images/campus-beige.jpg');
 await p.waitForFunction(text=>document.querySelector('#studio-preview')?.contentDocument?.querySelector('[data-slide-title]')?.textContent===text,title);
 check((await p.frameLocator('#studio-preview').locator('[data-slide-title]').textContent())===title,'Arabic live preview reflects unsaved text');
 await p.locator('[data-preview-lang=en]').click();await p.waitForFunction(text=>document.querySelector('#studio-preview')?.contentDocument?.querySelector('[data-slide-title]')?.textContent===text,english);
 check((await p.frameLocator('#studio-preview').locator('[data-slide-title]').textContent())===english,'English live preview reflects unsaved text');
 for(const width of [390,1440]){await p.setViewportSize({width,height:1000});check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Studio fits '+width);await p.screenshot({path:shots+'/'+engine+'-studio-'+width+'.png'});}
 await saveSlide('إضافة الشريحة');const first=config(5).slides.find(slide=>slide.title_ar===title);check(!!first,'Custom slide is saved for Law');
 check(first.image.startsWith('uploads/meuc-dept-slide-5-'),'Uploaded image is associated with Law');
 check(hash(root+'/app/meuc-home-slider.json')===homeBefore&&hash(configPath(1))===otherBefore,'Saving Law leaves home and Dentistry unchanged');
 await openNew();await p.locator('#slide-title-ar').fill(title+' ثانية');await p.locator('#slide-title-en').fill(english+' second');await p.locator('#studio-image').setInputFiles(root+'/public/meuc-design/images/campus-beige.jpg');await saveSlide('إضافة الشريحة');
 const second=config(5).slides.find(slide=>slide.title_ar===title+' ثانية');
 while((await p.locator('[data-order-id]').first().getAttribute('data-order-id'))!==second.id)await p.locator('[data-order-id="'+second.id+'"] [data-order-up]').click();
 await p.locator('[data-order-save]').scrollIntoViewIfNeeded();
 await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('[data-order-save]').click()]);check(config(5).slides[0].id===second.id,'Department slide ordering is saved');
 for(const lang of ['ar','en'])for(const width of [390,768,1440]){
  await p.setViewportSize({width,height:1000});const r=await p.goto(base+'/departs/5?lang='+lang,{waitUntil:'domcontentloaded'});check(r.status()===200,'Law page opens '+lang+' '+width);
  const hero=p.locator('[data-department-slider="5"]');check(await hero.count()===1,'Own department carousel is present');
  await p.locator('[data-slide].is-current img').evaluate(img=>img.decode());
  check(await hero.locator('[data-slide]').first().getAttribute('data-slide-id')===second.id,'Public carousel respects department ordering');
  await hero.locator('[data-slide-next]').click();check(await hero.locator('[data-slide].is-current').getAttribute('data-slide-id')!==second.id,'Carousel controls change slides');
  check(await p.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Department page has no horizontal overflow '+lang+' '+width);
  check(await p.locator('#department-overview').count()===1,'Department content remains below the carousel');
  check(await p.locator('[data-home-chat]').count()===0,'Home chat integration stays scoped to home');
  await hero.screenshot({path:shots+'/'+engine+'-law-'+lang+'-'+width+'.png'});
 }
 await p.goto(base+'/departs/1?lang=ar',{waitUntil:'domcontentloaded'});check(await p.locator('[data-slide-id="'+first.id+'"]').count()===0,'Law slide never appears in Dentistry');
 await p.goto(base+'/admin/department-sliders/5',{waitUntil:'domcontentloaded'});
 async function saveSettings(enabled,news=false){
  await p.locator('[data-studio-tab=settings]').click();const panel=p.locator('#studio-settings-form');
  await panel.locator('input[type=checkbox][name="settings[enabled]"]').setChecked(enabled);await panel.locator('input[type=checkbox][name="settings[include_news]"]').setChecked(news);
  await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),panel.getByRole('button',{name:'حفظ إعدادات العرض',exact:true}).click()]);
  check(await p.locator('.studio-error').count()===0,'Department display settings save');
 }
 await saveSettings(false);await p.goto(base+'/departs/5?lang=ar',{waitUntil:'domcontentloaded'});
 check(await p.locator('[data-department-slider]').count()===0&&await p.locator('#department-overview').count()===1,'Hiding the department carousel retains page content');
 await p.goto(base+'/admin/department-sliders/5',{waitUntil:'domcontentloaded'});await saveSettings(true,true);
 const fixtures=JSON.parse(execFileSync('python3',['-c',`import sqlite3,json,sys,datetime
from pathlib import Path
r=Path(sys.argv[1]);assert (r/'.meuc-admin-test').read_text().strip()==str(Path.cwd())
c=sqlite3.connect(r/'database.sqlite');c.row_factory=sqlite3.Row;original=dict(c.execute('select * from posts order by id limit 1').fetchone());result={}
for department in [5,1]:
 row={key:value for key,value in original.items() if key!='id'};row.update(depart_id=department,is_slider=1,post_title='خبر فحص القسم '+str(department),post_title_en='Department test news '+str(department),created_at=datetime.datetime.now().isoformat(' '),updated_at=datetime.datetime.now().isoformat(' '))
 sql='insert into posts ('+','.join(row)+') values ('+','.join('?' for _ in row)+')';cursor=c.execute(sql,list(row.values()));result[str(department)]=cursor.lastrowid
c.commit();c.close();print(json.dumps(result))`,root],{encoding:'utf8'}));
 await p.goto(base+'/departs/5?lang=ar',{waitUntil:'domcontentloaded'});
 check(await p.locator('[data-slide-id="news-'+fixtures['5']+'"]').count()===1,'Enabled news integration includes Law news');
 check(await p.locator('[data-slide-id="news-'+fixtures['1']+'"]').count()===0,'Department carousel excludes other department news');
 await p.goto(base+'/admin/department-sliders/5?slide='+first.id,{waitUntil:'domcontentloaded'});
 await p.locator('#slide-title-ar').fill(title+' معدل');await saveSlide('حفظ الشريحة');check(config(5).slides.find(slide=>slide.id===first.id).title_ar===title+' معدل','Editing a department slide changes the intended slide');
 await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.locator('[data-confirm-delete]').click()]);check(!config(5).slides.some(slide=>slide.id===first.id),'Deleting a slide removes only that department slide');
 const revisionLink=await c.request.get(base+'/admin/editorial/revisions?type=site_content');check(revisionLink.status()===200&&(await revisionLink.text()).includes('سلايدر القسم'),'Department changes are in the revision history');
 check(hash(root+'/app/meuc-home-slider.json')===homeBefore&&hash(configPath(1))===otherBefore,'All department operations preserve home and other department settings');
 await p.goto(base+'/admin/depart/edit/5',{waitUntil:'domcontentloaded'});check(await p.locator('a[href$="/admin/department-sliders/5"]').count()===1,'Department editor has a direct slider shortcut');
 await p.goto(base+'/admin/home-slider',{waitUntil:'domcontentloaded'});
 check((await p.locator('#studio-slide-form').getAttribute('action')).includes('/admin/home-slider/'),'Home studio still posts to home routes');
 await p.frameLocator('#studio-preview').locator('[data-slide]').first().waitFor();
 check((await p.locator('#studio-preview').getAttribute('src')).includes('/admin/home-slider/preview'),'Home live preview stays separate from department previews');
 await p.goto(base+'/?lang=ar',{waitUntil:'domcontentloaded'});check(await p.locator('[data-department-slider]').count()===0,'Department slider is not injected into the homepage');
 check(errors.length===0,'No browser JavaScript errors');check(missing.length===0,'No failed local preview or image assets');
 console.log(JSON.stringify({engine,checks:passed.length,errors,missing}));
}finally{await b.close();fs.writeFileSync('storage/app/department-sliders-'+engine+'-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors,missing},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
