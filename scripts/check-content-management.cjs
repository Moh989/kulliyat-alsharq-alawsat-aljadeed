/** Local-only HTTP regression checks with isolated accounts and temporary content. */
const {request}=require(process.env.PLAYWRIGHT_MODULE || '/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const {execFileSync}=require('node:child_process');const fs=require('node:fs');
const baseURL='http://127.0.0.1:8000';
const fixture=(...args)=>execFileSync('php',['-d','error_reporting=22527','-d','display_errors=0','scripts/content-test-fixtures.php',...args],{encoding:'utf8'});
const passed=[];function check(value,label){if(!value)throw new Error(label);passed.push(label);}
async function htmlGet(context,url,label){const response=await context.get(url);check(response.status()===200,label);return response.text();}
function tokenFrom(html){const token=html.match(/name="_token" value="([^"]+)"/)||html.match(/name="csrf-token" content="([^"]+)"/);if(!token)throw new Error('CSRF token missing');return token[1];}
(async()=>{
 const users=JSON.parse(fixture('create'));const contexts=[];
 const snapshot=()=>JSON.parse(fixture('inspect',String(users.admin.id),String(users.author.id)));
 try{
  const admin=await request.newContext({baseURL});contexts.push(admin);
  const login=await htmlGet(admin,'/admin/login','Admin login form responds');
  const auth=await admin.post('/admin/login-submit',{form:{_token:tokenFrom(login),email:users.admin.email,password:users.admin.password},maxRedirects:0});check(auth.status()===302,'Admin can sign in');
  const newsHtml=await htmlGet(admin,'/admin/post/show','News list renders existing records with missing languages');check(newsHtml.includes('لغة غير متاحة'),'Missing languages have an explicit fallback label');
  await htmlGet(admin,'/admin/dynamicPages/show','Dynamic page list handles missing language and optional photo');
  const createNews=await htmlGet(admin,'/admin/post/create','News create form responds');check(/<select[^>]+name="language_id"/.test(createNews)&&!/<input[^>]+value="7"[^>]+name="language_id"/.test(createNews),'News create form uses actual language choices');
  const legacyEdit=await htmlGet(admin,'/admin/post/edit/'+users.orphanPost,'Legacy news edit form responds');check(legacyEdit.includes('اختر لغة صالحة'),'Legacy news requires choosing a valid replacement language');
  const createPage=await htmlGet(admin,'/admin/dynamicPages/create','Dynamic page create form responds');const csrf=tokenFrom(createPage);
  const postData={_token:csrf,post_title:users.marker+' valid news',post_title_en:'Regression news',post_detail:'<p>نص خبر تجريبي.</p>',post_detail_en:'<p>Regression news.</p>',language_id:String(users.language),sub_category_id:String(users.subcategory),is_share:'0',is_event:'0',is_slider:'0',subscriber_send_option:'0',tags:users.marker+'.shared',event_time:''};
  let response=await admin.post('/admin/post/store',{form:{...postData,language_id:'999999'},headers:{Accept:'application/json'},maxRedirects:0});check(response.status()===422,'News creation rejects unknown languages');
  response=await admin.post('/admin/post/store',{form:postData,maxRedirects:0});check(response.status()===302&&response.headers().location.endsWith('/admin/post/show'),'News creation works on SQLite');
  let data=snapshot();const news=data.posts.find(row=>row.post_title===postData.post_title);check(!!news&&news.post_photo==='default.png'&&fs.existsSync('public/uploads/'+news.post_photo),'A news item without an upload uses the existing shared image');
  check(data.tags.some(tag=>Number(tag.post_id)===Number(news.id)&&tag.tag_name===postData.tags&&tag.page_id===null),'News tags reference the saved news ID');
  const newsEdit=await htmlGet(admin,'/admin/post/edit/'+news.id,'Saved news edit form responds');check(/<select[^>]+name="language_id"/.test(newsEdit),'News edit form exposes the language selection');
  response=await admin.post('/admin/post/update/'+news.id,{form:{...postData,post_title:users.marker+' updated news'},maxRedirects:0});check(response.status()===302&&snapshot().posts.find(row=>row.id===news.id).post_title.endsWith('updated news'),'News title and language update together');
  response=await admin.post('/admin/post/update/'+news.id,{form:{...postData,language_id:'999999'},headers:{Accept:'application/json'},maxRedirects:0});check(response.status()===422&&Number(snapshot().posts.find(row=>row.id===news.id).language_id)===users.language,'Invalid language cannot overwrite an existing news item');
  const pageData={_token:csrf,page_title:users.marker+' valid page',page_detail:'<p>صفحة تجريبية لاختبار الحفظ.</p>',language_id:String(users.language),is_share:'0',show_on_home:'0',tags:users.marker+'.shared, '+users.marker+'.second, '+users.marker+'.shared, ,'};
  response=await admin.post('/admin/dynamicPages/store',{form:{...pageData,language_id:'999999'},headers:{Accept:'application/json'},maxRedirects:0});check(response.status()===422,'Dynamic page creation rejects unknown languages');
  response=await admin.post('/admin/dynamicPages/store',{form:pageData,maxRedirects:0});check(response.status()===302&&response.headers().location.endsWith('/admin/dynamicPages/show'),'Dynamic page creation works on SQLite with tags and no photo');
  data=snapshot();const page=data.pages.find(row=>row.page_title===pageData.page_title);check(!!page,'Dynamic page is persisted');let pageTags=data.tags.filter(tag=>Number(tag.page_id)===Number(page.id));check(pageTags.length===2&&pageTags.every(tag=>Number(tag.post_id)===0),'Page tags are deduplicated and separated from news tags');
  let pageEdit=await htmlGet(admin,'/admin/dynamicPages/edit/'+page.id,'Page editor renders its saved tags');check(pageEdit.includes('/admin/dynamicPages/tag/delete/'),'Page tag deletion links target the page route');
  await htmlGet(admin,'/page-detail/'+page.id,'New dynamic page is readable on the public website');
  response=await admin.post('/admin/dynamicPages/update/'+page.id,{form:{...pageData,page_title:users.marker+' updated page',tags:users.marker+'.shared, '+users.marker+'.third'},maxRedirects:0});check(response.status()===302,'Dynamic page update succeeds');
  data=snapshot();check(data.pages.find(row=>row.id===page.id).page_title.endsWith('updated page')&&data.tags.filter(tag=>Number(tag.page_id)===Number(page.id)).length===3,'Updating a page keeps existing tags and adds unique new tags');
  const newsTag=data.tags.find(tag=>Number(tag.post_id)===Number(news.id));
  response=await admin.get('/admin/dynamicPages/tag/delete/'+newsTag.id+'/'+page.id,{maxRedirects:0});check(response.status()===404&&snapshot().tags.some(tag=>tag.id===newsTag.id),'A page-tag endpoint cannot delete a news tag');
  const pageTag=data.tags.find(tag=>Number(tag.page_id)===Number(page.id));
  response=await admin.get('/admin/dynamicPages/tag/delete/'+pageTag.id+'/'+page.id,{maxRedirects:0});check(response.status()===302&&!snapshot().tags.some(tag=>tag.id===pageTag.id),'A page can delete only its own tag');
  response=await admin.get('/admin/dynamicPages/delete/'+page.id,{maxRedirects:0});data=snapshot();check(response.status()===302&&!data.pages.some(row=>row.id===page.id)&&!data.tags.some(tag=>Number(tag.page_id)===Number(page.id)),'Deleting a temporary page cleans its page tags');
  const author=await request.newContext({baseURL});contexts.push(author);const home=await htmlGet(author,'/','Public page provides author CSRF token');const authorToken=tokenFrom(home);
  response=await author.post('/login-submit',{form:{_token:authorToken,email:users.author.email,password:users.author.password},maxRedirects:0});check(response.status()===302&&response.headers().location.endsWith('/author/home'),'Author can sign in');
  response=await author.post('/author/post/store',{multipart:{_token:authorToken,post_title:users.marker+' author news',post_detail:'<p>Author news test.</p>',sub_category_id:String(users.subcategory),language_id:String(users.language),is_share:'0',is_comment:'0',subscriber_send_option:'0',tags:users.marker+'.author',post_photo:{name:'author-test.png',mimeType:'image/png',buffer:fs.readFileSync('public/uploads/favicon.png')}},maxRedirects:0});check(response.status()===302&&response.headers().location.endsWith('/author/post/show'),'Author news creation also works without MySQL table-status SQL');
  data=snapshot();const authorNews=data.posts.find(row=>row.post_title===users.marker+' author news');check(!!authorNews&&data.tags.some(tag=>Number(tag.post_id)===Number(authorNews.id)&&tag.tag_name===users.marker+'.author'),'Author tags reference the actual saved news ID');
  response=await admin.get('/admin/post/delete/'+news.id,{maxRedirects:0});check(response.status()===302&&fs.existsSync('public/uploads/default.png'),'Deleting a news item preserves the shared default image');
  const guest=await request.newContext({baseURL});contexts.push(guest);const guestToken=tokenFrom(await htmlGet(guest,'/','Guest CSRF request responds'));
  for(const url of ['/admin/post/store','/admin/dynamicPages/store']){response=await guest.post(url,{form:{_token:guestToken},headers:{Accept:'application/json'},maxRedirects:0});check(response.status()===401,'Unauthenticated mutation is blocked: '+url);}
  await htmlGet(admin,'/admin/post/show','Final news list responds after create/update/delete');await htmlGet(admin,'/admin/dynamicPages/show','Final dynamic page list responds after create/update/delete');
  console.log(JSON.stringify({passed:passed.length,checks:passed},null,2));
 } finally {
  for(const context of contexts)await context.dispose();
  fixture('clean',String(users.admin.id),String(users.author.id));
 }
})().catch(error=>{console.error(error);console.error('Passed checks before failure:',passed);process.exit(1)});
