/** Real role/approval UI checks; writes only into a marked, disposable clone on port8001. */
const{chromium,request}=require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const{execFileSync}=require('node:child_process');const fs=require('node:fs'),crypto=require('node:crypto');
const root=process.env.MEUC_ADMIN_TEST_ROOT,base='http://127.0.0.1:8001';
if(!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root||'')||fs.readFileSync(root+'/.meuc-admin-test','utf8').trim()!==process.cwd())throw Error('Isolated QA copy required');
const report={checks:[],errors:[],badFiles:[],overflows:[],isolated:true};const screenshots='/private/tmp/meuc-editorial-review';fs.mkdirSync(screenshots,{recursive:true});
function check(ok,label){if(!ok)throw Error(label);report.checks.push(label);}
function rows(sql,params=[]){return JSON.parse(execFileSync('python3',['-c','import sqlite3,json,sys; c=sqlite3.connect(sys.argv[1]); c.row_factory=sqlite3.Row; print(json.dumps([dict(r) for r in c.execute(sys.argv[2],json.loads(sys.argv[3]))]))',root+'/database.sqlite',sql,JSON.stringify(params)],{encoding:'utf8'}));}
const sha=bytes=>crypto.createHash('sha256').update(bytes).digest('hex');
const token=html=>html.match(/name="_token" value="([^"]+)"/)[1];
(async()=>{
 const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const contexts=[];
 async function session(credentials){const api=await request.newContext({baseURL:base});const login=await(await api.get('/admin/login')).text();check((await api.post('/admin/login-submit',{form:{_token:token(login),email:credentials.email,password:credentials.password},maxRedirects:0})).status()===302,'Role signs in');
  const context=await browser.newContext({storageState:await api.storageState(),viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});await context.route('**/*',r=>r.request().url().startsWith(base)?r.continue():r.abort());
  const p=await context.newPage();p.on('pageerror',e=>report.errors.push(e.message));p.on('response',r=>{if(r.url().startsWith(base)&&r.status()>=400)report.badFiles.push({url:r.url(),status:r.status()});});contexts.push({api,context});return{p,api};}
 async function go(p,url){check((await p.goto(base+url,{waitUntil:'domcontentloaded'})).status()===200,'Page responds: '+url);await p.evaluate(()=>document.fonts.ready);}
 async function submit(p,name){await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),p.getByRole('button',{name,exact:true}).click()]);}
 const marker='EDITORIAL-'+Date.now(),title='خبر أصلي '+marker,corrected='خبر مصحح '+marker;
 try{
  const admin=await session(account),publisher={email:'publisher-'+marker.toLowerCase()+'@example.test',password:crypto.randomBytes(18).toString('hex')},auditor={email:'auditor-'+marker.toLowerCase()+'@example.test',password:crypto.randomBytes(18).toString('hex')};
  for(const [role,person]of[['publisher',publisher],['auditor',auditor]]){
   await go(admin.p,'/admin/user/create');check(await admin.p.locator('#user_type option').count()===3,'Account form exposes three roles');await admin.p.locator('#user-name').fill('اختبار '+role);await admin.p.locator('#user-email').fill(person.email);await admin.p.locator('#user-password').fill(person.password);await admin.p.locator('#user-password-confirm').fill(person.password);await admin.p.locator('#user_type').selectOption(role);await submit(admin.p,'حفظ المستخدم');
   check(rows('select user_type from admins where email=?',[person.email])[0]?.user_type===role,'Administrator creates '+role+' through the actual UI');
  }
  const pub=await session(publisher),review=await session(auditor);await go(pub.p,'/admin');check(pub.p.url().endsWith('/admin/editorial'),'Publisher lands on publishing dashboard');
  check((await pub.api.get('/admin/user/show')).status()===403&&(await pub.api.post('/admin/setting/update',{form:{_token:token(await(await pub.api.get('/admin/post/create')).text())},maxRedirects:0})).status()===403,'Publisher cannot manage users or settings');
  await go(pub.p,'/admin/post/create');await pub.p.waitForSelector('.note-editor');
  await pub.p.locator('#post_title').fill(title);await pub.p.locator('#post_title_en').fill('Original '+marker);await pub.p.locator('.note-editable').nth(0).fill('نص المنشور قبل التصحيح '+marker);await pub.p.locator('.note-editable').nth(1).fill('Original English body '+marker);
  const category=rows('select id from sub_categories order by id limit 1')[0].id,language=rows("select id from languages where short_name='ar'")[0].id;
  await pub.p.locator('#post-category').selectOption(String(category));await pub.p.locator('#post-language').selectOption(String(language));
  const docs=fs.readdirSync(root+'/app/institutional-documents').map(n=>({n,size:fs.statSync(root+'/app/institutional-documents/'+n).size})).sort((a,b)=>b.size-a.size);const oldDoc=docs[0],newDoc=docs.find(d=>d.size!==oldDoc.size);
  const photo=fs.readdirSync(root+'/public/uploads').find(n=>/\.jpe?g$/i.test(n));await pub.p.locator('#post-photo').setInputFiles(root+'/public/uploads/'+photo);await pub.p.locator('#post-attachment').setInputFiles(root+'/app/institutional-documents/'+oldDoc.n);await pub.p.locator('#post-tags').fill('تحقق,خبر');await submit(pub.p,'نشر الخبر');
  const post=rows('select * from posts where post_title=?',[title])[0];check(!!post&&!!post.editorial_locked_at,'Publisher publishes a locked post with a large attachment');
  check(await pub.p.getByRole('link',{name:'تعديل',exact:true}).count()===0,'Publisher list offers requests instead of direct editing');
  const csrf=token(await(await pub.api.get('/admin/post/create')).text());check((await pub.api.post('/admin/post/update/'+post.id,{form:{_token:csrf,post_title:'bypass'},maxRedirects:0})).status()===403,'Direct post update is blocked immediately after publication');
  const oldDownload=await pub.api.get('/news-detail/'+post.id+'/attachment');check(oldDownload.status()===200&&sha(await oldDownload.body())===sha(fs.readFileSync(root+'/app/institutional-documents/'+oldDoc.n)),'Original published attachment is byte-identical');
  await go(pub.p,'/admin/editorial/request/post/'+post.id);await pub.p.waitForSelector('.note-editor');await pub.p.locator('#change-kind').selectOption('both');await pub.p.locator('#change-reason').fill('تصحيح عنوان ونص واستبدال المرفق الخاطئ');await pub.p.locator('#proposed-post_title').fill(corrected);await pub.p.locator('.note-editable').nth(0).fill('النص بعد موافقة المدقق '+marker);await pub.p.locator('#replacement-attachment').setInputFiles(root+'/app/institutional-documents/'+newDoc.n);await pub.p.locator('#replacement-post_photo').setInputFiles(root+'/public/uploads/favicon.png');await submit(pub.p,'إرسال طلب التعديل للمدقق');
  const change=rows('select * from content_change_requests where entity_id=? and entity_type=? order by id desc limit 1',[post.id,'post'])[0];check(change?.status==='pending'&&rows('select post_title from posts where id=?',[post.id])[0].post_title===title,'Pending proposal leaves public post untouched');
  const proposal=JSON.parse(change.files).attachment;check((await pub.api.get('/'+proposal.path)).status()===404,'Proposed attachment has no public file URL');
  const guest=await request.newContext({baseURL:base});try{check((await guest.get('/admin/editorial/requests/'+change.id+'/file/attachment',{maxRedirects:0})).status()===302,'Proposed download requires authentication');}finally{await guest.dispose();}
  await go(review.p,'/admin/editorial');check((await(await review.api.get('/admin/editorial/notifications')).json()).count>=1,'Auditor receives pending-request notification');
  await go(review.p,'/admin/editorial/requests/'+change.id);check(await review.p.getByText(corrected,{exact:true}).count()>=1,'Reviewer can compare proposed title');await submit(review.p,'الموافقة وتطبيق التعديل');
  const approved=rows('select * from content_change_requests where id=?',[change.id])[0];check(approved.status==='approved'&&!!approved.decided_at,'Approval records reviewer and precise decision time');
  const changedPost=rows('select * from posts where id=?',[post.id])[0];check(changedPost.post_title===corrected&&changedPost.admin_id===post.admin_id,'Approval updates content while preserving publisher ownership');
  const newDownload=await pub.api.get('/news-detail/'+post.id+'/attachment');check(newDownload.status()===200&&sha(await newDownload.body())===sha(fs.readFileSync(root+'/app/institutional-documents/'+newDoc.n)),'Approved replacement attachment is byte-identical');
  const revision=rows('select * from content_revisions where request_id=? order by id desc limit 1',[change.id])[0];check(!!revision&&JSON.parse(revision.before).post_title===title&&JSON.parse(revision.after).post_title===corrected,'Revision links approval to complete old/new post');
  const before=JSON.parse(revision.before),oldAssetIndex=Object.values(before._assets).findIndex(f=>f.sha256===sha(fs.readFileSync(root+'/app/institutional-documents/'+oldDoc.n)));
  const historical=await admin.api.get('/admin/editorial/revisions/'+revision.id+'/before/'+oldAssetIndex);check(historical.status()===200&&sha(await historical.body())===sha(fs.readFileSync(root+'/app/institutional-documents/'+oldDoc.n)),'Administrator downloads the exact previous attachment from revision history');
  // Reject a second request and require a real reason.
  await go(pub.p,'/admin/editorial/request/post/'+post.id);await pub.p.waitForSelector('.note-editor');await pub.p.locator('#change-reason').fill('طلب ثان للمراجعة');await pub.p.locator('#proposed-post_title').fill('طلب مرفوض '+marker);await submit(pub.p,'إرسال طلب التعديل للمدقق');
  const second=rows('select id from content_change_requests where entity_id=? order by id desc limit 1',[post.id])[0];await go(review.p,'/admin/editorial/requests/'+second.id);await submit(review.p,'رفض الطلب مع السبب');check(rows('select status from content_change_requests where id=?',[second.id])[0].status==='pending','Reject button cannot resolve a request without a reason');
  await review.p.locator('#decision-reason').fill('المعلومة المقترحة غير مطابقة للمصدر المعتمد');await submit(review.p,'رفض الطلب مع السبب');check(rows('select status from content_change_requests where id=?',[second.id])[0].status==='rejected','Auditor rejects with a saved reason');
  check((await(await pub.api.get('/admin/editorial/notifications')).json()).count>=1,'Publisher receives the decision notification');await go(pub.p,'/admin/editorial/requests/'+second.id);check(await pub.p.getByText('المعلومة المقترحة غير مطابقة للمصدر المعتمد',{exact:false}).count()>=1,'Publisher sees the rejection reason');
  check(rows('select post_title from posts where id=?',[post.id])[0].post_title===corrected,'Rejected request never changes the public post');
  // A publisher can prepare a resource draft; publication redirects to its list and locks it.
  await go(pub.p,'/admin/ministry/resources/new');await pub.p.waitForSelector('.note-editor');await pub.p.locator('#title-ar').fill('مادة نشر '+marker);await pub.p.locator('#title-en').fill('Publisher resource '+marker);await pub.p.locator('.note-editable').nth(0).fill('محتوى عربي');await pub.p.locator('.note-editable').nth(1).fill('English content');await pub.p.locator('#source-url').fill('https://meuc.edu.iq/about');await submit(pub.p,'حفظ المادة');
  const resource=rows('select id from institutional_resources where title_en=?',['Publisher resource '+marker])[0];check(pub.p.url().endsWith('/'+resource.id+'/edit'),'Publisher can edit an unpublished draft');await pub.p.locator('#status').selectOption('published');await pub.p.locator('[name=reviewed]').check();await submit(pub.p,'حفظ المادة');check(pub.p.url().endsWith('/admin/ministry/resources'),'Published resource returns to list instead of a forbidden editor');
  check((await pub.api.get('/admin/ministry/resources/'+resource.id+'/edit')).status()===403,'Published resource is locked to the publisher');
  // Before/after and request screens fit mobile and desktop for all roles.
  for(const width of[390,1440])for(const [role,session,urls]of[
   ['publisher',pub,['/admin/editorial','/admin/post/show','/admin/editorial/request/post/'+post.id,'/admin/editorial/requests/'+second.id]],
   ['auditor',review,['/admin/editorial/requests','/admin/editorial/requests/'+change.id,'/admin/post/edit/'+post.id]],
   ['admin',admin,['/admin/user/create','/admin/editorial/revisions?type=post&entity_id='+post.id,'/admin/editorial/revisions/'+revision.id]]
  ]){
   await session.p.setViewportSize({width,height:1000});for(const url of urls){await go(session.p,url);await session.p.evaluate(()=>document.fonts.ready);if(url.includes('/request/post/')||url.includes('/post/edit/'))await session.p.waitForSelector('.note-editor');
    const sw=await session.p.evaluate(()=>document.documentElement.scrollWidth);if(sw>width+1)report.overflows.push({role,url,width,scrollWidth:sw});
    if(url==='/admin/editorial/revisions/'+revision.id||url==='/admin/editorial/requests/'+change.id)await session.p.screenshot({path:screenshots+'/'+role+'-'+width+'-comparison.png',fullPage:true});
   }
  }
  check(report.errors.length===0,'No browser JavaScript errors');check(report.badFiles.length===0,'No failed local assets or page responses');check(report.overflows.length===0,'No document overflow on mobile or desktop');
  report.passed=report.checks.length;report.screenshots=screenshots;report.oldAttachmentBytes=oldDoc.size;fs.writeFileSync('storage/app/editorial-workflow-checks.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }finally{for(const c of contexts){await c.context.close();await c.api.dispose();}await browser.close();}
})().catch(e=>{console.error(e);console.error(JSON.stringify(report,null,2));process.exitCode=1;});
