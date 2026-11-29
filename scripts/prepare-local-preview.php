<?php
/** Isolated SQLite fixtures for design review; never a production migration. */
$root = dirname(__DIR__);
if (!is_file($root.'/.meuc-local-design')) { exit("Local workspace marker required.\n"); }
require $root.'/vendor/autoload.php';
$env = Dotenv\Dotenv::createImmutable($root); $env->load();
if (($_ENV['APP_ENV'] ?? '') !== 'local' || ($_ENV['DB_CONNECTION'] ?? '') !== 'sqlite' || ($_ENV['MEUC_LOCAL_PREVIEW'] ?? '') !== 'true') {
    exit("Requires local environment, SQLite and MEUC_LOCAL_PREVIEW=true.\n");
}
$path = realpath($_ENV['DB_DATABASE']);
if ($path === false || $path !== realpath($root.'/database/database.sqlite')) { exit("Only the workspace SQLite file is allowed.\n"); }
$db = new PDO('sqlite:'.$path); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if ($db->query("SELECT count(*) FROM sqlite_master WHERE type='table'")->fetchColumn() > 0) { exit("Database already initialized; no changes made.\n"); }
$db->beginTransaction();
// The supplied historical migrations omit later UAT columns and include MySQL-only ALTERs.
// Read their declared column names to build an empty, local-only preview schema.
$tables = [];
foreach (glob($root.'/database/migrations/*.php') as $file) {
    $source = file_get_contents($file);
    $source = explode('public function down', $source)[0];
    if (!preg_match('/Schema::(?:create|table)\(\s*[\'\"]([a-z_]+)[\'\"]/', $source, $table)) { continue; }
    $name = $table[1]; $tables[$name] = $tables[$name] ?? [];
    preg_match_all('/\$table->(?:string|text|longText|mediumText|integer|unsignedInteger|bigInteger|unsignedBigInteger|boolean|enum|date|dateTime|timestamp|decimal|float)\(\s*[\'\"]([a-z_]+)[\'\"]/', $source, $columns);
    $tables[$name] = array_merge($tables[$name], $columns[1]);
}
$extras = [
 'admins'=>['user_type','depart_id'],
 'settings'=>['home_mission','home_mission_en','ranking_overview_text_en','ranking_global_en','ranking_arabian_en','ranking_local_en','home_ranking_titles'],
 'departs'=>['depart_title_en','page_mission_en','page_manager_word_en','parent_id','depart_category','logo'],
 'posts'=>['post_title_en','post_detail_en','depart_id','is_slider','is_event','event_time'],
 'sub_categories'=>['sub_category_name_en','show_on_home'],
 'categories'=>['category_name_en'],
 'dynamic_pages'=>['page_title_en','page_detail_en','page_icon'],
 'upload_centers'=>['file_title','file_title_en','file_upload','file_icon','depart_id','language_id','show_on_home'],
];
foreach($extras as $name=>$columns) $tables[$name]=array_merge($tables[$name]??[], $columns);
foreach($tables as $name=>$columns) {
 $defs=['id INTEGER PRIMARY KEY AUTOINCREMENT'];
 foreach(array_unique(array_merge($columns,['created_at','updated_at'])) as $column) if($column !== 'id') $defs[]='"'.$column.'" TEXT DEFAULT NULL';
 $db->exec('CREATE TABLE "'.$name.'" ('.implode(',',$defs).')');
}
function insert($table,$data) { global $db; $known=$db->query('PRAGMA table_info("'.$table.'")')->fetchAll(PDO::FETCH_COLUMN,1); foreach(array_keys($data) as $column) if(!in_array($column,$known,true)) $db->exec('ALTER TABLE "'.$table.'" ADD COLUMN "'.$column.'" TEXT DEFAULT NULL'); $cols=array_keys($data); $q=$db->prepare('INSERT INTO "'.$table.'" ("'.implode('","',$cols).'") VALUES ('.implode(',',array_fill(0,count($cols),'?')).')'); $q->execute(array_values($data)); }
function row($table,$data) { $now='2026-11-24 09:00:00'; insert($table,array_merge(['created_at'=>$now,'updated_at'=>$now],$data)); }
row('languages',['id'=>1,'name'=>'العربية','short_name'=>'ar','is_default'=>'Yes','direction'=>'rtl']);
row('languages',['id'=>2,'name'=>'English','short_name'=>'en','is_default'=>'No','direction'=>'ltr']);
$ar=json_decode(file_get_contents($root.'/resources/languages/ar.json'),true); $en=json_decode(file_get_contents($root.'/resources/languages/en.json'),true);
row('settings',[
 'id'=>1,'logo'=>'logo.png','favicon'=>'favicon.png','theme_color_1'=>'1C3247','theme_color_2'=>'9F7029',
 'news_ticker_total'=>'4','news_ticker_status'=>'Show','video_total'=>'4','video_status'=>'Show',
 'top_bar_status'=>'Show','top_bar_email'=>'info@example.test','top_bar_email_status'=>'Show','top_bar_tel'=>'00000000000','top_bar_social_media_status'=>'Hide',
 'analytic_status'=>'Hide','analytic_id'=>'','disqus_code'=>'',
 'home_mission'=>'<p>'.$ar['WELCOME1'].'، '.$ar['WELCOME2'].'.</p><p>هذا نص تجريبي محلي لعرض محتوى الكلية القادم من لوحة الإدارة.</p>',
 'home_mission_en'=>'<p>'.($en['WELCOME1']??'Welcome').'.</p><p>Local sample content for reviewing the college website design.</p>',
 'ranking_overview_text'=>'<p>تعليم يجمع المعرفة والتطبيق، وبيئة جامعية تفتح آفاق المستقبل.</p>',
 'ranking_overview_text_en'=>'<p>Learning that brings knowledge and practice together, in a campus that opens new possibilities.</p>',
 'ranking_global'=>'<p>محتوى تصنيف تجريبي للمعاينة المحلية.</p>','ranking_arabian'=>'<p>محتوى تصنيف تجريبي للمعاينة المحلية.</p>','ranking_local'=>'<p>محتوى تصنيف تجريبي للمعاينة المحلية.</p>',
 'ranking_global_en'=>'<p>Sample international ranking description.</p>','ranking_arabian_en'=>'<p>Sample regional ranking description.</p>','ranking_local_en'=>'<p>Sample local ranking description.</p>',
 'home_ranking_titles'=>json_encode(['ar'=>['section'=>'حضور أكاديمي يتجدد','global'=>'التصنيفات العالمية','arabian'=>'التصنيفات العربية','local'=>'التصنيفات المحلية'],'en'=>['section'=>'Our academic standing','global'=>'International rankings','arabian'=>'Arab rankings','local'=>'Local rankings']],JSON_UNESCAPED_UNICODE),
]);
foreach(['ar','en'] as $idx=>$lang) {
 $english=$lang==='en'; $data=['id'=>$idx+1,'language_id'=>$idx+1];
 foreach(['about','faq','contact','terms','privacy','disclaimer','login'] as $type) {
  $titles=['about'=>['عن الكلية','About the college'],'faq'=>['القبول والتسجيل','Admissions'],'contact'=>['اتصل بنا','Contact us'],'terms'=>['دليل الطالب','Student guide'],'privacy'=>['سياسة الخصوصية','Privacy policy'],'disclaimer'=>['إخلاء المسؤولية','Disclaimer'],'login'=>['تسجيل الدخول','Sign in']];
  $data[$type.'_title']=$titles[$type][(int)$english]; $data[$type.'_status']='Show';
  if($type!=='login') $data[$type.'_detail']='<p>'.($english?'Local sample content for design review. The final content is managed by the college.':'محتوى تجريبي لمراجعة التصميم محلياً. تُدار المعلومات النهائية من لوحة إدارة الكلية.').'</p>';
 }
 $data['contact_map']=''; row('pages',$data);
 row('faqs',['faq_title'=>$english?'How can I find admission requirements?':'شلون أعرف شروط القبول؟','faq_detail'=>$english?'Please contact the admissions department for the approved requirements and documents.':'تواصل مع قسم القبول والتسجيل للاطلاع على الشروط والمستمسكات المعتمدة.','language_id'=>$idx+1]);
 row('faqs',['faq_title'=>$english?'Where can I explore academic departments?':'وين أتعرف على الأقسام الأكاديمية؟','faq_detail'=>$english?'Explore academic departments using the main navigation.':'تصفح الأقسام الأكاديمية من القائمة الرئيسية للتعرف على كل قسم.','language_id'=>$idx+1]);
}
row('categories',['id'=>1,'category_name'=>'أخبار الكلية','category_name_en'=>'College news','show_on_menu'=>'Show','category_order'=>'1','language_id'=>1]);
foreach([['أخبار الكلية','College news'],['النشاطات العلمية','Academic activities']] as $idx=>$names) row('sub_categories',['id'=>$idx+1,'sub_category_name'=>$names[0],'sub_category_name_en'=>$names[1],'show_on_menu'=>'Show','show_on_home'=>'Show','sub_category_order'=>$idx+1,'category_id'=>1,'language_id'=>1]);
$names=[['قسم طب الأسنان','Dentistry'],['قسم الصيدلة','Pharmacy'],['قسم تقنيات المختبرات الطبية','Medical Laboratory Techniques'],['قسم هندسة تقنيات الحاسوب','Computer Engineering Techniques'],['قسم القانون','Law'],['قسم إدارة الأعمال','Business Administration']];
foreach($names as $idx=>$name) row('departs',['id'=>$idx+1,'depart_title'=>$name[0],'depart_title_en'=>$name[1],'depart_type'=>'department','depart_category'=>'educational','parent_id'=>null,'page_mission'=>'نص تعريفي تجريبي للقسم لغرض مراجعة التصميم. تُعرض هنا رسالة القسم ومجالات الدراسة وفق المحتوى المعتمد في لوحة الإدارة.','page_mission_en'=>'Sample department introduction for local design review. The department mission and study information are managed through the college administration.']);
row('departs',['id'=>20,'depart_title'=>'شؤون الطلبة','depart_title_en'=>'Student Affairs','depart_type'=>'department','depart_category'=>'administration','page_mission'=>'نص تجريبي للتصميم.','page_mission_en'=>'Sample design content.']);
row('departs',['id'=>21,'parent_id'=>20,'depart_title'=>'شعبة التسجيل','depart_title_en'=>'Registration Division','depart_type'=>'division','depart_category'=>'administration']);
row('departs',['id'=>22,'parent_id'=>21,'depart_title'=>'وحدة المتابعة','depart_title_en'=>'Follow-up Unit','depart_type'=>'unit','depart_category'=>'administration']);
$images=glob($root.'/public/uploads/post_photo_*.jpg');
$titles=[['من الحياة الجامعية في كلية الشرق الأوسط الجامعة','Campus life at Middle East University College'],['لقاء علمي يجمع طلبة الكلية وتدريسييها','An academic meeting with students and faculty'],['نشاطات طلابية ومساحات جديدة للتعلّم','Student activities and new spaces for learning'],['خطوات متواصلة نحو التميز الأكاديمي','Continuing our pursuit of academic excellence']];
foreach($images as $idx=>$image) { $n=$titles[$idx%4]; row('posts',['id'=>$idx+1,'sub_category_id'=>$idx%2+1,'post_title'=>$n[0],'post_title_en'=>$n[1],'post_detail'=>'<p>خبر تجريبي للمعاينة المحلية، باستخدام صورة موجودة في ملفات الموقع. تُعرض هنا تفاصيل الخبر المنشور من لوحة الإدارة.</p>','post_detail_en'=>'<p>A local sample news article using an image included in the website files. Published article content is supplied by the administration panel.</p>','post_photo'=>basename($image),'visitors'=>0,'author_id'=>0,'admin_id'=>1,'is_share'=>1,'is_comment'=>0,'language_id'=>1,'depart_id'=>0,'is_slider'=>$idx===0?1:0,'is_event'=>0]); }
row('posts',['id'=>30,'sub_category_id'=>1,'post_title'=>'نشاط علمي لطلبة القسم','post_title_en'=>'Department academic activity','post_detail'=>'<p>تفاصيل خبر تجريبي للقسم.</p>','post_detail_en'=>'<p>Sample department news.</p>','post_photo'=>basename($images[0]),'visitors'=>0,'author_id'=>0,'admin_id'=>1,'is_share'=>1,'is_comment'=>0,'language_id'=>1,'depart_id'=>1]);
row('dynamic_pages',['id'=>1,'page_title'=>'دليل الحياة الجامعية','page_title_en'=>'Campus life guide','page_detail'=>'<h2>خدمات الطلبة</h2><p>محتوى تجريبي لمراجعة الصفحة الداخلية وروابطها.</p>','page_detail_en'=>'<h2>Student services</h2><p>Sample content for reviewing internal pages and links.</p>','page_photo'=>'','visitors'=>0,'author_id'=>0,'admin_id'=>1,'is_share'=>1,'language_id'=>1,'depart_id'=>0,'show_on_home'=>1]);
row('home_advertisements',['id'=>1]); row('top_advertisements',['id'=>1]);
row('videos',['caption'=>'جولة في الكلية','video_id'=>'wH3okmrfQDg','language_id'=>1]);
row('admins',['id'=>1,'name'=>'Local preview','email'=>'preview@example.test','user_type'=>'admin','password'=>password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
$db->commit();
echo "Local SQLite preview ready. All records are synthetic. No remote services or UAT data used.\n";
