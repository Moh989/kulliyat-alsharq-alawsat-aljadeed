<?php
namespace App\Support;

use App\Models\{Post,Depart,dynamicPages,InstitutionalResource,Page,Faq,Video,Album,UploadCenter};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Searches public text in both languages without relying on a database's Arabic collation. */
final class SiteSearch
{
    public const TYPES=['news'=>['الأخبار والإعلانات','News and announcements'],'departments'=>['الأقسام','Departments'],'faculty'=>['التدريسيون','Faculty'],'pages'=>['صفحات الكلية','College pages'],'resources'=>['الأدلة والوثائق','Guides and documents'],'media'=>['الصور والفيديو','Photos and videos']];
    public static function text(?string $value): string
    {
        return trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags(preg_replace('~<[^>]*>~u',' ',(string)$value)),ENT_QUOTES|ENT_HTML5,'UTF-8')));
    }
    public static function normalize(?string $value): string
    {
        $value=mb_strtolower(self::text($value));
        return preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u','',strtr($value,['أ'=>'ا','إ'=>'ا','آ'=>'ا','ٱ'=>'ا','ى'=>'ي','ة'=>'ه','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']));
    }
    public static function query(Request $request): string
    {
        $value=$request->input('text_item',$request->input('q',''));
        return is_string($value)?mb_substr(trim($value),0,150):'';
    }
    public static function search(Request $request,bool $english=false): array
    {
        $query=self::query($request);$type=is_string($request->input('type'))&&isset(self::TYPES[$request->input('type')])?$request->input('type'):'';
        $category=is_scalar($request->input('sub_category'))&&ctype_digit((string)$request->input('sub_category'))?(int)$request->input('sub_category'):null;
        if($category!==null)$type='news';
        $terms=array_values(array_unique(array_filter(preg_split('/\s+/u',self::normalize($query)),fn($term)=>$term!=='')));$found=[];
        $add=function(string $key,string $kind,string $title,string $url,string $body,string $alternate='',?string $image=null)use(&$found,$terms,$query){
            $haystack=self::normalize($title.' '.$alternate.' '.$body);foreach($terms as $term)if(!str_contains($haystack,$term))return;
            $name=self::normalize($title);$phrase=self::normalize($query);
            $score=($name===$phrase?150:(str_starts_with($name,$phrase)?75:0));
            if(str_contains($name,$phrase))$score+=40+(int)(30*mb_strlen($phrase)/max(1,mb_strlen($name)));
            foreach($terms as $term)$score+=str_contains($name,$term)?20:1;
            $plain=self::text($body);$start=0;foreach(preg_split('/\s+/u',$query)as $term){$position=mb_stripos($plain,$term);if($position!==false){$start=max(0,$position-45);break;}}
            $description=($start?'…':'').Str::limit(mb_substr($plain,$start),190);
            $entry=['key'=>$key,'type'=>$kind,'title'=>$title,'url'=>$url,'excerpt'=>$description,'image'=>$image,'score'=>$score];
            if(!isset($found[$url])||$score>$found[$url]['score'])$found[$url]=$entry;
        };
        // Chunk source records; keep only compact matching results in memory.
        $scan=function(string $class,array $fields,callable $visit,?callable $scope=null){
            $model=new $class;if(!Schema::hasTable($model->getTable()))return;
            $available=Schema::getColumnListing($model->getTable());$builder=$class::query()->select(array_values(array_intersect(array_unique(array_merge(['id'],$fields)),$available)));
            if($scope)$scope($builder);$builder->chunkById(100,function($rows)use($visit){foreach($rows as $row)$visit($row);});
        };
        if($terms){
            $scan(Post::class,['post_title','post_title_en','post_detail','post_detail_en','sub_category_id','post_photo'],function($row)use($english,$add){
                $title=$english?($row->post_title_en?:$row->post_title):$row->post_title;
                $add('news-'.$row->id,'news',(string)$title,route('news_detail',$row->id),(string)($english?($row->post_detail_en?:$row->post_detail):$row->post_detail),(string)($row->post_title.' '.$row->post_title_en.' '.$row->post_detail.' '.$row->post_detail_en));
            },function($builder)use($category){if($category!==null)$builder->where('sub_category_id',$category);});
            $scan(Depart::class,['depart_title','depart_title_en','page_mission','page_mission_en','page_manager_word','page_manager_word_en'],function($row)use($english,$add){
                $add('department-'.$row->id,'departments',(string)($english?($row->depart_title_en?:$row->depart_title):$row->depart_title),route('departs',$row->id),(string)($english?($row->page_mission_en?:$row->page_mission):$row->page_mission),(string)($row->depart_title.' '.$row->depart_title_en.' '.$row->page_mission.' '.$row->page_mission_en.' '.$row->page_manager_word.' '.$row->page_manager_word_en));
            });
            $bindings=SiteContent::bindings();
            $scan(InstitutionalResource::class,['kind','slug','title_ar','title_en','body_ar','body_en','metadata','department_id'],function($row)use($english,$add,$bindings){
                $kind=$row->kind==='faculty'?'faculty':'resources';$body=$row->body_ar.' '.$row->body_en;$publicMetadata=($row->department?->depart_title??'').' '.($row->department?->depart_title_en??'');
                if($row->kind==='faculty'){
                    $ar=FacultyProfiles::content($row);$en=FacultyProfiles::content($row,true);$body=$ar['bio'].' '.$en['bio'];
                    foreach(array_keys(FacultyEditor::DETAILS)as $field)$publicMetadata.=' '.($row->metadata[$field]??'');
                    foreach([$ar,$en]as $content)foreach(['sections','works','contacts']as $group)foreach($content[$group]as $entry)foreach(['title','body','label','journal','doi','year']as $field)$publicMetadata.=' '.($entry[$field]??'');
                }else foreach(['authors','publisher','doi','degree','specialism','academic_year']as $field)$publicMetadata.=' '.($row->metadata[$field]??'');
                $url=route('institution_resource',$row->slug);
                if(($bindings['about']??'')===$row->slug){$url=route('about');$kind='pages';}
                if(($bindings['admissions']??'')===$row->slug){$url=route('faq');$kind='pages';}
                $visible=$english?($row->body_en?:$row->body_ar):$row->body_ar;
                if($row->kind==='faculty')$visible=$english?$en['bio']:$ar['bio'];
                $add('resource-'.$row->id,$kind,(string)($english?($row->title_en?:$row->title_ar):$row->title_ar),$url,(string)$visible,$row->title_ar.' '.$row->title_en.' '.$body.' '.$publicMetadata);
            },function($builder){$builder->published()->with('department');});
            $scan(dynamicPages::class,['page_title','page_title_en','page_detail','page_detail_en'],function($row)use($english,$add){
                $add('page-'.$row->id,'pages',(string)($english?($row->page_title_en?:$row->page_title):$row->page_title),route('page_detail',$row->id),(string)($english?($row->page_detail_en?:$row->page_detail):$row->page_detail),$row->page_title.' '.$row->page_title_en.' '.$row->page_detail.' '.$row->page_detail_en);
            });
            $scan(Page::class,['about_title','about_detail','about_status','faq_title','faq_detail','faq_status','contact_title','contact_detail','contact_status','terms_title','terms_detail','terms_status','privacy_title','privacy_detail','privacy_status','disclaimer_title','disclaimer_detail','disclaimer_status'],function($row)use($add,$bindings,$english){
                foreach(['about','faq','contact','terms','privacy','disclaimer']as $page){
                    if($row->{$page.'_status'}!=='Show')continue;
                    $binding=['about'=>'about','faq'=>'admissions'][$page]??null;
                    // Bound pages are indexed from their published resource, never their legacy copy.
                    if($binding&&!empty($bindings[$binding]))continue;
                    $add('basic-'.$page,'pages',(string)$row->{$page.'_title'},route($page),(string)$row->{$page.'_detail'});
                }
            });
            $scan(Faq::class,['faq_title','faq_detail'],function($row)use($add){$add('faq-'.$row->id,'pages',(string)$row->faq_title,route('faq').'#faq-'.$row->id,(string)$row->faq_detail);});
            $scan(Album::class,['slug','name','name_en','description','description_en'],function($row)use($add,$english){if($row->slug)$add('album-'.$row->id,'media',(string)($english?($row->name_en?:$row->name):$row->name),route('album_detail',$row->slug),(string)($english?($row->description_en?:$row->description):$row->description),$row->name.' '.$row->name_en.' '.$row->description.' '.$row->description_en);});
            $scan(Video::class,['caption','caption_en'],function($row)use($add,$english){$add('video-'.$row->id,'media',(string)($english?($row->caption_en?:$row->caption):$row->caption),route('video_gallery',['video'=>$row->id]).'#video-'.$row->id,'',$row->caption.' '.$row->caption_en);});
            $scan(UploadCenter::class,['file_title','file_title_en','file_upload'],function($row)use($add,$english){if(preg_match('/^[A-Za-z0-9._-]+$/',(string)$row->file_upload)&&is_file(public_path('uploads/'.$row->file_upload)))$add('file-'.$row->id,'resources',(string)($english?($row->file_title_en?:$row->file_title):$row->file_title),asset('uploads/'.$row->file_upload),'',$row->file_title.' '.$row->file_title_en);});
        }
        $all=collect(array_values($found))->sort(function($a,$b){return ($b['score']<=>$a['score'])?:strcmp($a['title'],$b['title'])?:strcmp($a['key'],$b['key']);})->values();
        $counts=$all->countBy('type');$selected=$type?$all->where('type',$type)->values():$all;
        $page=max(1,(int)$request->input('page',1));$params=['text_item'=>$query];if($type)$params['type']=$type;if($category!==null)$params['sub_category']=$category;
        $items=new LengthAwarePaginator($selected->forPage($page,12)->values(),$selected->count(),12,$page,['path'=>route('search_result'),'query'=>$params]);
        return ['results'=>$items,'searchQuery'=>$query,'searchType'=>$type,'searchCounts'=>$counts,'searchTotal'=>$all->count(),'searchCategory'=>$category];
    }
}
