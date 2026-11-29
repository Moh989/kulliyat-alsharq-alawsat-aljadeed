<?php
/** Local-only, attributed import. Dry-run is default. Review the payload before --apply. */
declare(strict_types=1);
$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\ContentOrigin;
use App\Models\InstitutionalResource;
use App\Support\InstitutionHtml;
use App\Support\InstitutionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
if (!is_file($root.'/.meuc-local-design') || !app()->environment('local') || !config('meuc.local_preview') || config('database.default') !== 'sqlite'
    || realpath(config('database.connections.sqlite.database')) !== realpath($root.'/database/database.sqlite')) {
    fwrite(STDERR,"Only the isolated local workspace SQLite database is allowed.\n"); exit(1);
}
$cache = storage_path('app/official-source-cache');
$data = json_decode(File::get($cache.'/reviewed-content.json'), true, 512, JSON_THROW_ON_ERROR);
$assets = json_decode(File::get($cache.'/assets/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$pages = array_merge(json_decode(File::get($cache.'/snapshot-manifest.json'), true), json_decode(File::get($cache.'/english-manifest.json'), true));
$rawHashes=[]; foreach ($pages as $page) if(($page['status']??0)===200) $rawHashes[$page['url']][]=$page['sha256'];
if ($data['source'] !== 'https://meuc.edu.iq/' || empty($data['reviewed_at'])) throw new RuntimeException('Reviewed official source is required.');
$apply = in_array('--apply', $argv, true);
$assetMap=[]; $docMap=[];
foreach ($assets as $asset) {
    $source = $cache.'/assets/'.$asset['file'];
    if (!InstitutionCatalog::officialUrl($asset['url']) || basename($asset['file']) !== $asset['file'] || !is_file($source)
        || hash_file('sha256',$source) !== $asset['sha256'] || filesize($source)!==$asset['bytes']) throw new RuntimeException('Asset validation failed: '.$asset['file']);
    if (!in_array($asset['format'], ['jpg','jpeg','png','webp','pdf','docx','xlsx'], true)) throw new RuntimeException('Unexpected asset format.');
    $image = in_array($asset['format'], ['jpg','jpeg','png','webp'], true);
    if ($image && !getimagesize($source)) throw new RuntimeException('Invalid image.');
    $base='official-'.substr($asset['sha256'],0,24).'.'.$asset['format'];
    $assetMap[$asset['url']]='/uploads/'.$base;
    $docMap[$asset['url']]='institutional-documents/'.$base;
    if ($apply) {
        $target=$image ? public_path('uploads/'.$base) : storage_path('app/'.$docMap[$asset['url']]);
        File::ensureDirectoryExists(dirname($target));
        if (!is_file($target)) File::copy($source,$target);
        if(hash_file('sha256',$target)!==$asset['sha256'])throw new RuntimeException('Copied asset checksum mismatch.');
    }
}
foreach ($data['resources'] as $r) {
    if (!InstitutionCatalog::officialUrl($r['source_url']) || !$r['title_ar'] || !$r['title_en']) throw new RuntimeException('Invalid resource source or translation.');
    if (!empty($r['document_url']) && !isset($assetMap[$r['document_url']])) throw new RuntimeException('Missing resource attachment: '.$r['slug']);
}
$plan=['mode'=>$apply?'apply':'dry-run','source'=>$data['source'],'counts'=>array_map('count',array_intersect_key($data,array_flip(['departments','posts','videos','top_students','faculty','publications','related_sites','resources','graduates','albums']))),'assets'=>count($assets),
    'preserve'=>['admin accounts','slider settings and images','department studio and images','campus photo','user-created ERP page','user-created student and gallery'],
    'not_invented'=>['annual statistics','unknown academic years and ranks','private CVs','ranking positions','platform operation','live hosting security']];
echo json_encode($plan, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
if (!$apply) { echo "No database changes. Pass --apply after reviewing reviewed-content.json.\n";exit; }
$backupDir=$root.'/.design-backup/ministry-20261126'; File::ensureDirectoryExists($backupDir);
$backup=$backupDir.'/before-official-import-'.date('Ymd-His').'.sqlite';
DB::unprepared("VACUUM INTO '".str_replace("'","''",$backup)."'"); chmod($backup,0600);
$summary=['inserted'=>0,'updated'=>0,'unchanged'=>0,'removed_samples'=>[]];
$now=now()->format('Y-m-d H:i:s'); $fetched=$data['fetched_at'];
function importHash(array $row): string { return hash('sha256',json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)); }
function record(string $table,string $key,array $row,string $source,string $kind,?int $preferredId=null): int {
    global $summary,$now,$fetched,$rawHashes;
    $hash=importHash($row);$origin=ContentOrigin::where('source_key',$key)->first();
    if($origin && !empty($origin->metadata['manual_override'])){$summary['unchanged']++;return (int)$origin->local_id;}
    $exists=$origin?DB::table($table)->where('id',$origin->local_id)->exists():false;
    if($origin && $exists && hash_equals($origin->sha256,$hash)){$summary['unchanged']++;return (int)$origin->local_id;}
    $id=$exists?(int)$origin->local_id:$preferredId;
    $row['updated_at']=$now;
    if($id && DB::table($table)->where('id',$id)->exists()) {unset($row['visitors']); DB::table($table)->where('id',$id)->update($row);$summary['updated']++;}
    else {$row['created_at']=$row['created_at']??$now;$id=(int)DB::table($table)->insertGetId($row);$summary['inserted']++;}
    ContentOrigin::updateOrCreate(['source_key'=>$key],['kind'=>$kind,'source_url'=>$source,'local_table'=>$table,'local_id'=>$id,'sha256'=>$hash,
        'metadata'=>['raw_page_sha256'=>$rawHashes[$source]??[],'reviewed_at'=>'2026-11-26','translation'=>'Published English or faithful editorial translation'],'fetched_at'=>$fetched]);
    return $id;
}
$urls=$assetMap;
foreach ($data['resources'] as $r) {
    $urls[$r['source_url']]=$urls[$r['source_url']]??'/resource/'.$r['slug'];
    if(!empty($r['document_url'])) $urls[$r['document_url']]='/resource/'.$r['slug'].'/document';
}
// Public page mapping is explicit; the homepage remains home, and sources still link to the original website.
$urls['https://meuc.edu.iq/']='/';
$urls['https://meuc.edu.iq/about']='/about';$urls['https://meuc.edu.iq/contact']='/contact';$urls['https://meuc.edu.iq/faq']='/faq';
$urls['https://meuc.edu.iq/page-detail/64']='/institution/related-sites';
$urls['https://meuc.edu.iq/page-detail/82']='/institution/programmes';
$urls['https://meuc.edu.iq/page-detail/69']='/resource/bologna-process';
$urls['https://meuc.edu.iq/page-detail/76']='/resource/administrative-forms';
function cleanBody(?string $body):string {
    global $urls;
    if(!$body)return '';
    // Longest URLs first prevents replacing a homepage prefix inside an asset URL.
    $replace=$urls;uksort($replace,fn($a,$b)=>strlen($b)<=>strlen($a));
    $html=InstitutionHtml::clean($body);
    $dom=new DOMDocument();$old=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8"><div id="official-body">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($old);
    foreach($dom->getElementsByTagName('*')as $node)foreach(['href','src']as $attr)if($node->hasAttribute($attr)){
        $url=html_entity_decode($node->getAttribute($attr),ENT_QUOTES|ENT_HTML5,'UTF-8');
        if(isset($replace[$url]))$node->setAttribute($attr,$replace[$url]);
        // Cloudflare public obfuscated email links are converted to their displayed address.
        elseif($attr==='href' && str_contains($url,'/cdn-cgi/l/email-protection') && filter_var(trim($node->textContent),FILTER_VALIDATE_EMAIL))$node->setAttribute('href','mailto:'.trim($node->textContent));
    }
    $wrapper=$dom->getElementById('official-body');$out='';foreach($wrapper->childNodes as $child)$out.=$dom->saveHTML($child);return InstitutionHtml::clean($out);
}
DB::transaction(function()use($data,$assetMap,$docMap,&$urls,&$summary,$now,$backupDir){
    // Archive only positively identified local samples. User-created real content is preserved.
    $samples=[];
    foreach(DB::table('posts')->get()as $post){
        $text=trim(html_entity_decode(strip_tags($post->post_detail),ENT_QUOTES|ENT_HTML5,'UTF-8'));
        $isSeed=in_array($post->post_detail,['<p>خبر تجريبي للمعاينة المحلية، باستخدام صورة موجودة في ملفات الموقع. تُعرض هنا تفاصيل الخبر المنشور من لوحة الإدارة.</p>','<p>تفاصيل خبر تجريبي للقسم.</p>'],true);
        $isExplicitTest=$post->post_title==='تجريبي' && preg_replace('/(?:تجريبي|\s|\x{00A0})+/u','',$text)==='';
        if($isSeed||$isExplicitTest){$samples['posts'][]=(array)$post;DB::table('posts')->where('id',$post->id)->delete();$summary['removed_samples'][]='posts:'.$post->id;}
    }
    foreach(DB::table('dynamic_pages')->where('page_detail','<h2>خدمات الطلبة</h2><p>محتوى تجريبي لمراجعة الصفحة الداخلية وروابطها.</p>')->get()as $row){$samples['dynamic_pages'][]=(array)$row;DB::table('dynamic_pages')->where('id',$row->id)->delete();$summary['removed_samples'][]='dynamic_pages:'.$row->id;}
    if($samples){$file=$backupDir.'/archived-samples-'.date('Ymd-His').'.json';File::put($file,json_encode($samples,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));chmod($file,0600);}
    $mapping=[1=>2,33=>4,34=>24,35=>5,36=>23,37=>1,38=>6,39=>3,30=>21,56=>22];$departs=[];
    foreach($data['departments']as $r){
        $row=['depart_title'=>$r['title_ar'],'depart_title_en'=>$r['title_en'],'page_mission'=>cleanBody($r['body_ar']),'page_mission_en'=>cleanBody($r['body_en']),
            'depart_type'=>str_starts_with($r['title_ar'],'وحدة')?'unit':(str_starts_with($r['title_ar'],'شعبة')?'division':'department'),'depart_category'=>$r['category'],'parent_id'=>null];
        $id=record('departs','department:'.$r['remote_id'],$row,$r['source_url'],'department',$mapping[$r['remote_id']]??null);$departs[$r['remote_id']]=$id;$urls[$r['source_url']]='/departs/'.$id;
    }
    foreach($data['departments']as $r)if($r['parent_remote_id']&&isset($departs[$r['parent_remote_id']]))DB::table('departs')->where('id',$departs[$r['remote_id']])->update(['parent_id'=>$departs[$r['parent_remote_id']]]);
    $old=DB::table('departs')->where('id',20)->first();
    if($old && $old->page_mission==='نص تجريبي للتصميم.' && !DB::table('admins')->where('depart_id',20)->exists() && !DB::table('posts')->where('depart_id',20)->exists() && !DB::table('dynamic_pages')->where('depart_id',20)->exists()){
        DB::table('departs')->where('parent_id',20)->update(['parent_id'=>null]);DB::table('departs')->where('id',20)->delete();$summary['removed_samples'][]='departs:20';
    }
    $newsCategory=DB::table('sub_categories')->where('home_section','news')->orderBy('id')->value('id');
    if(!$newsCategory)$newsCategory=DB::table('sub_categories')->insertGetId(['sub_category_name'=>'أخبار الكلية','sub_category_name_en'=>'College news','home_section'=>'news','category_id'=>1,'show_on_home'=>'Show','show_on_menu'=>'Show','sub_category_order'=>1,'language_id'=>1,'created_at'=>$now,'updated_at'=>$now]);
    $announcementCategory=DB::table('sub_categories')->where('home_section','announcements')->orderBy('id')->value('id');
    if(!$announcementCategory)$announcementCategory=DB::table('sub_categories')->insertGetId(['sub_category_name'=>'إعلانات الكلية','sub_category_name_en'=>'College announcements','home_section'=>'announcements','category_id'=>1,'show_on_home'=>'Show','show_on_menu'=>'Show','sub_category_order'=>3,'language_id'=>1,'created_at'=>$now,'updated_at'=>$now]);
    foreach($data['posts']as $r){
        $id=record('posts','news:'.$r['remote_id'],['sub_category_id'=>$r['home_section']==='announcements'?$announcementCategory:$newsCategory,'post_title'=>$r['title_ar'],'post_title_en'=>$r['title_en'],
            'post_detail'=>cleanBody($r['body_ar']),'post_detail_en'=>cleanBody($r['body_en']),'post_photo'=>!empty($r['photo'])?basename($assetMap[$r['photo']]):'',
            'visitors'=>0,'author_id'=>0,'admin_id'=>1,'is_share'=>1,'is_comment'=>0,'language_id'=>1,'depart_id'=>0,'is_slider'=>$r['remote_id']>=977?1:0,'is_event'=>0,'created_at'=>$r['date'].' 09:00:00'],$r['source_url'],'news');
        $urls[$r['source_url']]='/news-detail/'.$id;
    }
    foreach($data['resources']as $r){
        $docUrl=$r['document_url']??null;$document=$docUrl?$docMap[$docUrl]:null;
        if($document && in_array(pathinfo($docUrl,PATHINFO_EXTENSION),['jpg','jpeg','png','webp'],true)){
            $from=public_path(ltrim($assetMap[$docUrl],'/'));$to=storage_path('app/'.$document);File::ensureDirectoryExists(dirname($to));if(!is_file($to))File::copy($from,$to);
        }
        $bodyAr=cleanBody($r['body_ar']);$bodyEn=cleanBody($r['body_en']);
        $cover=DB::table('institutional_resources')->where('slug',$r['slug'])->value('image');
        if($r['kind']==='faculty'&&$cover){
            $pattern='~<img\b[^>]*src=[\"\']'.preg_quote('/'.$cover,'~').'[\"\'][^>]*>~i';
            $bodyAr=preg_replace($pattern,'',$bodyAr,1);$bodyEn=preg_replace($pattern,'',$bodyEn,1);
        }
        record('institutional_resources','resource:'.$r['source_key'],['kind'=>$r['kind'],'slug'=>$r['slug'],'title_ar'=>$r['title_ar'],'title_en'=>$r['title_en'],
            'body_ar'=>$bodyAr,'body_en'=>$bodyEn,'department_id'=>isset($r['department_remote_id'])?($departs[$r['department_remote_id']]??null):null,
            'academic_year'=>$r['academic_year']??null,'published_at'=>$r['published_at']??null,'source_url'=>$r['source_url'],'external_url'=>$r['external_url']??null,'document'=>$document,
            'metadata'=>json_encode($r['metadata']??[],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'status'=>'published','reviewed_at'=>'2026-11-26 12:00:00'],$r['source_url'],'institutional-resource');
    }
    foreach($data['videos']as $r)record('videos','video:'.$r['video_id'],['video_id'=>$r['video_id'],'caption'=>$r['caption_ar'],'caption_en'=>$r['caption_en'],'language_id'=>1,'created_at'=>$r['date'].' 09:00:00'],$r['source_url'],'video',
        $r['video_id']==='wH3okmrfQDg'?(int)DB::table('videos')->where('video_id',$r['video_id'])->value('id'):null);
    // Remove the original demonstrator video only when its exact label/id pair remains unchanged.
    $sampleVideo=DB::table('videos')->where('caption','جولة في الكلية')->where('video_id','wH3okmrfQDg')->first();
    if($sampleVideo){DB::table('videos')->where('id',$sampleVideo->id)->delete();$summary['removed_samples'][]='videos:'.$sampleVideo->id;}
    foreach($data['top_students']as $r){
        $base=basename($assetMap[$r['photo']]);File::ensureDirectoryExists(public_path('uploads/top_students'));$target=public_path('uploads/top_students/'.$base);if(!is_file($target))File::copy(public_path('uploads/'.$base),$target);
        $dep=$departs[$r['department_remote_id']];$en=DB::table('departs')->where('id',$dep)->value('depart_title_en');
        record('top_students','honour:'.hash('sha256',$r['photo']),['student_name'=>$r['name_ar'],'student_name_en'=>$r['name_en'],'photo'=>$base,'academic_year'=>null,'department'=>null,'department_en'=>$en,'rank'=>null,'gpa'=>null,'notes'=>$r['notes'],'depart_id'=>$dep],$r['source_url'],'honour');
    }
    foreach($data['albums']as $r){
        if(!$r['photos'])continue;$slug='official-'.basename(parse_url($r['source_url'],PHP_URL_PATH));$base=basename($assetMap[$r['photos'][0]]);
        File::ensureDirectoryExists(public_path('uploads/albums'));$target=public_path('uploads/albums/'.$base);if(!is_file($target))File::copy(public_path('uploads/'.$base),$target);
        $album=record('albums','album:'.$r['source_url'],['name'=>$r['name_ar'],'name_en'=>$r['name_en'],'slug'=>$slug,'description'=>'','description_en'=>'','label'=>'','photo'=>$base,'language_id'=>1],$r['source_url'],'album');
        foreach($r['photos']as $url)record('photos','photo:'.hash('sha256',$url),['photo'=>basename($assetMap[$url]),'caption'=>$r['name_ar'],'caption_en'=>$r['name_en'],'album_id'=>$album,'language_id'=>1],$r['source_url'],'photo');
    }
    foreach($data['graduates']as $r){
        $key='graduate:'.hash('sha256',json_encode([$r['name'],$r['department'],$r['study_type'],$r['trial'],$r['graduation_year']],JSON_UNESCAPED_UNICODE));
        $origin=ContentOrigin::where('source_key',$key)->first();$gradId=$origin?(int)DB::table('graduates')->where('id',$origin->local_id)->value('grad_id'):((int)DB::table('graduates')->max(DB::raw('CAST(grad_id AS INTEGER)'))+1);
        record('graduates',$key,['grad_id'=>$gradId,'grad_name'=>$r['name'],'grad_depart'=>trim($r['department'])==='قانون'?'القانون':$r['department'],'study_type'=>$r['study_type'],'trial'=>$r['trial'],'aveg'=>null,'accept_year'=>$r['graduation_year'],'language_id'=>1],$r['source_url'],'graduate');
    }
    foreach(['ar'=>1,'en'=>2]as $lang=>$languageId){
        $page=DB::table('pages')->where('language_id',$languageId)->first();$row=[];
        foreach(['about'=>'about','contact'=>'contact','privacy'=>'privacy-policy']as $column=>$key){$row[$column.'_detail']=cleanBody($data['pages'][$key]['body_'.$lang]);$row[$column.'_status']='Show';}
        $current=collect($data['resources'])->firstWhere('slug','admissions-2026-2027');$row['faq_detail']=cleanBody($current['body_'.$lang]);$row['faq_title']=$lang==='ar'?'القبول والتسجيل':'Admissions and registration';$row['faq_status']='Show';
        $row['terms_status']='Hide';$row['disclaimer_status']='Hide';$row['terms_detail']='';$row['disclaimer_detail']='';
        record('pages','public-pages:'.$lang,$row,'https://meuc.edu.iq/','public-page',$page?->id);
        // Known original placeholder FAQ rows only; other administrator questions remain.
        DB::table('faqs')->where('language_id',$languageId)->whereIn('faq_title',['شلون أعرف شروط القبول؟','وين أتعرف على الأقسام الأكاديمية؟','How can I find admission requirements?','Where can I explore academic departments?'])->delete();
        foreach($data['faqs']as $i=>$faq)if($faq['language']===$lang)record('faqs','faq:'.$lang.':'.hash('sha256',$faq['question']),['faq_title'=>$faq['question'],'faq_detail'=>cleanBody($faq['answer']),'language_id'=>$languageId],$faq['source_url'],'faq');
    }
    $s=$data['settings'];
    $aboutAr='<p>تأسست كلية الشرق الأوسط الجامعة عام 2017 بموجب الأمر الوزاري 1106 بتاريخ 21 نوفمبر 2017. تضم ثمانية أقسام أكاديمية في العلوم الطبية والهندسية والإنسانية، وموقعها في بغداد على طريق العامرية–أبو غريب القديم، مجاور جامعة الكرخ للعلوم.</p>';
    $aboutEn='<p>Middle East University College was established in 2017 by Ministerial Order No. 1106 dated 21 November 2017. Its eight academic departments span medical sciences, engineering and humanities. The campus is on the old Al-Ameriya–Abu Ghraib road in Baghdad, next to Al-Karkh University of Science.</p>';
    $titles=['ar'=>['section'=>'أرقام عن الكلية','global'=>'الأقسام الأكاديمية','arabian'=>'المختبرات','local'=>'الطلبة'],'en'=>['section'=>'The college in numbers','global'=>'Academic departments','arabian'=>'Laboratories','local'=>'Students']];
    $row=['home_mission'=>$aboutAr,'home_mission_en'=>$aboutEn,'ranking_overview_text'=>cleanBody($s['why_ar']),'ranking_overview_text_en'=>cleanBody($s['why_en']),
        'top_bar_email'=>$s['email'],'top_bar_email_status'=>'Show','top_bar_tel'=>$s['phone'],'top_bar_social_media_status'=>'Show',
        'top_bar_facebook'=>'meuc.edu.iq/','top_bar_instagram'=>'middle.e.u.c','top_bar_linkedin'=>'company/meuc-iq','top_bar_youtube'=>'',
        'home_ranking_titles'=>json_encode($titles,JSON_UNESCAPED_UNICODE)];
    foreach(['global'=>['departments','8 أقسام أكاديمية','8 academic departments'],'arabian'=>['labs','29 مختبراً','29 laboratories'],'local'=>['students','1339 طالباً وطالبة','1339 students']]as $field=>$v){
        foreach(['ar'=>'','en'=>'_en']as $lang=>$suffix)$row['ranking_'.$field.$suffix]='<p><strong>'.($lang==='ar'?$v[1]:$v[2]).'</strong></p><p>'.($lang==='ar'?'حسب عدادات الموقع الرسمي؛ لم يحدد المصدر عاماً إحصائياً.':'As displayed by the official website; no statistical year is stated.').'</p>';
    }
    // Ranking claims without an edition/rank proof are replaced with documented college numbers.
    record('settings','official-home-settings',$row,'https://meuc.edu.iq/','settings',1);
    // Keep the administrator's ERP page and make its local image usable from a phone on the LAN.
    foreach(DB::table('dynamic_pages')->where('page_title','ERP')->get()as $page){
        $changes=[];foreach(['page_detail','page_detail_en']as $field)if(str_contains((string)$page->$field,'http://127.0.0.1:8000/'))$changes[$field]=str_replace('http://127.0.0.1:8000/','/',$page->$field);
        if($changes)DB::table('dynamic_pages')->where('id',$page->id)->update($changes);
    }
    // Translate existing administrator gallery captions while preserving its photos and Arabic copy.
    $album=DB::table('albums')->where('id',2)->first();
    if($album && $album->name==='جولة في رحاب كلية الشرق الأوسط الجامعة' && !$album->name_en){DB::table('albums')->where('id',2)->update(['name_en'=>'A tour of Middle East University College','description_en'=>'The campus gardens, college entrance, inner courtyard and MEUC landmark.']);}
    foreach(['حدائق الحرم الجامعي'=>'Campus gardens','واجهة كلية الشرق الأوسط الجامعة'=>'College facade','الساحة الداخلية للكلية'=>'The inner courtyard','معلم الكلية «MEUC»'=>'The MEUC landmark']as $ar=>$en)DB::table('photos')->where('album_id',2)->where('caption',$ar)->whereNull('caption_en')->update(['caption_en'=>$en]);
});
$manifest=['source'=>$data['source'],'published'=>true,'fetched_at'=>$data['fetched_at'],'reviewed_at'=>$data['reviewed_at'],'imported_at'=>now()->toIso8601String(),'counters'=>$data['counters'],'summary'=>$summary,'counts'=>$plan['counts'],'notes'=>$data['editorial_notes']];
File::replace(storage_path('app/meuc-official-content.json'),json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
foreach(['grad_filter_departments','grad_filter_years','grad_filter_study_types','grad_filter_trials','global_setting','global_edu_departs','global_mng_departs','global_categories','global_social_items']as $key)Cache::forget($key);
echo json_encode(['backup'=>basename($backup),'result'=>$summary],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
