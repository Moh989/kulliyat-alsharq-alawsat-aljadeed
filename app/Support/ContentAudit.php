<?php
namespace App\Support;

use App\Models\{ContentRevision,Post,dynamicPages,InstitutionalResource,Tag};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\{Schema,Storage};
use Illuminate\Http\Request;

final class ContentAudit
{
    public bool $batch=false;
    public ?int $requestId=null;
    private array $pending=[];
    private ?array $configurationBefore=null;
    private ?int $departmentSliderId=null;
    public function available(): bool{return Schema::hasTable('content_revisions');}
    public function snapshot(Model $model,bool $original=false): array
    {
        $data=$original?$model->getRawOriginal():$model->getAttributes();
        foreach(['visitors','updated_at','editorial_locked_at']as $key)unset($data[$key]);
        if($model instanceof Post||$model instanceof dynamicPages){
            $q=Tag::where($model instanceof Post?'post_id':'page_id',$model->getKey());
            if($model instanceof Post)$q->where(fn($q)=>$q->whereNull('page_id')->orWhere('page_id',0));
            $data['_tags']=$q->orderBy('tag_name')->pluck('tag_name')->all();
        }
        if($model instanceof dynamicPages)$data['navigation_links']=DynamicPageLinks::snapshot((int)$model->getKey());
        $data['_assets']=$this->assets($data);ksort($data);return $data;
    }
    public function assets(array $data): array
    {
        $found=[];
        foreach($data as $key=>$value){
            if(is_array($value)){foreach($this->assets($value)as $url=>$asset)$nested[$url]=$asset;continue;}
            if(!is_string($value))continue;
            if(strlen($value)<4096&&$this->localFile($value))$found[]=$value;
            if(in_array($key,['post_photo','page_photo','page_icon','photo','file_upload','file_icon','attachment','document','document_en','image'],true)&&$value!=='')$found[]=$value;
            if(str_contains($value,'<')){preg_match_all('~(?:src|href)=["\']([^"\']+)["\']~i',$value,$matches);$found=array_merge($found,$matches[1]);}
        }
        $assets=$nested??[];
        foreach(array_unique($found)as $url){
            $path=$this->localFile($url);if(!$path)continue;
            $hash=hash_file('sha256',$path);$ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));
            if(!preg_match('/^[a-z0-9]{1,8}$/',$ext))$ext='bin';
            $archive='editorial-archive/'.$hash.'.'.$ext;
            if(!Storage::disk('local')->exists($archive)){
                $stream=fopen($path,'rb');try{Storage::disk('local')->put($archive,$stream);}finally{fclose($stream);}
                @chmod(Storage::disk('local')->path($archive),0600);
            }
            $name=($data['attachment']??null)===$url&&!empty($data['attachment_name'])?$data['attachment_name']:basename($path);
            $assets[$url]=['path'=>$archive,'sha256'=>$hash,'name'=>$name,'mime'=>mime_content_type($path)?:'application/octet-stream'];
        }
        return $assets;
    }
    private function localFile(string $value): ?string
    {
        if(str_contains($value,'..')||str_contains($value,"\0")||str_contains($value,'\\'))return null;
        if(preg_match('~^https?://~i',$value)){
            $host=parse_url($value,PHP_URL_HOST);if(!in_array($host,[parse_url(config('app.url'),PHP_URL_HOST),'127.0.0.1','localhost'],true))return null;
            $value=parse_url($value,PHP_URL_PATH)?:'';
        }
        $value=ltrim($value,'/');
        if(preg_match('~^(?:institutional-documents|post-attachments)/[A-Za-z0-9._-]+$~',$value))$path=Storage::disk('local')->path($value);
        elseif(preg_match('~^(?:uploads|images)/[A-Za-z0-9/_.-]+$~',$value))$path=public_path($value);
        elseif(preg_match('~^[A-Za-z0-9._-]+$~',$value))$path=public_path('uploads/'.$value);
        else return null;
        return is_file($path)&&!is_link($path)?$path:null;
    }
    public function capture(Model $model,?string $event=null): void
    {
        if(!$this->available())return;
        $key=Editorial::type($model).':'.$model->getKey();
        if(isset($this->pending[$key]))return;
        $this->pending[$key]=['model'=>$model,'before'=>$model->exists?$this->snapshot($model,true):null,'event'=>$event??'updated'];
    }
    public function created(Model $model): void
    {
        if(!$this->available())return;
        $key=Editorial::type($model).':'.$model->getKey();$this->pending[$key]=['model'=>$model,'before'=>null,'event'=>'created'];
        if(!$this->batch)$this->flush();
    }
    public function changed(Model $model): void{if(!$this->batch)$this->flush();}
    public function deleted(Model $model): void
    {
        $key=Editorial::type($model).':'.$model->getKey();if(isset($this->pending[$key]))$this->pending[$key]['event']='deleted';
        if(!$this->batch)$this->flush();
    }
    public function tagChanging(Tag $tag): void
    {
        $model=$tag->page_id?dynamicPages::find($tag->page_id):Post::find($tag->post_id);
        if($model)$this->capture($model);
    }
    public function prepare(Request $request): void
    {
        $this->batch=true;
        $this->departmentSliderId=$request->routeIs('admin_department_slider*')&&is_numeric($request->route('department'))?(int)$request->route('department'):null;
        if($this->available()&&preg_match('/^admin_(?:content_|setting|home_slider|department_slider|home_departments|home_counter|home_video|campus_photo)/',(string)$request->route()->getName()))$this->configurationBefore=$this->configuration();
        $controller=class_basename(explode('@',$request->route()->getActionName())[0]);
        $map=['AdminPostController'=>Post::class,'AdmindynamicPagesController'=>dynamicPages::class,'AdminMinistryController'=>InstitutionalResource::class,'AdminPageController'=>\App\Models\Page::class,'AdminDepartController'=>\App\Models\Depart::class,'AdminUploadCenterController'=>\App\Models\UploadCenter::class,'AdminVideoController'=>\App\Models\Video::class,'AdminPhotoController'=>\App\Models\Photo::class,'AdminAlbumController'=>\App\Models\Album::class,'AdminSettingController'=>\App\Models\Setting::class];
        $map['AdminFacultyController']=InstitutionalResource::class;
        $class=$map[$controller]??null;if(!$class||!$this->available())return;
        $param=$request->route('resource')??$request->route('id1')??$request->route('id');
        if($param instanceof Model)$this->capture($param);
        elseif(is_numeric($param)){if($model=$class::find($param))$this->capture($model);}
        elseif(in_array($controller,['AdminPageController','AdminSettingController'],true))foreach($class::all()as $model)$this->capture($model);
        elseif($controller==='AdminPhotoController')foreach($class::all()as $model)$this->capture($model);
    }
    public function flush(): void
    {
        foreach($this->pending as $entry){
            $model=$entry['model'];$fresh=$entry['event']==='deleted'?null:$model->fresh();$after=$fresh?$this->snapshot($fresh):null;
            if($entry['before']===$after)continue;
            $actor=auth('admin')->user();$author=$actor?null:auth('author')->user();
            ContentRevision::create(['entity_type'=>Editorial::type($model),'entity_id'=>$model->getKey(),'entity_title'=>Editorial::title($model),'actor_id'=>$actor?->id??$author?->id,'actor_name'=>$actor?->name??$author?->name??'النظام','actor_role'=>$actor?->user_type??($author?'author':'system'),'event'=>$entry['event'],'before'=>$entry['before'],'after'=>$after,'request_id'=>$this->requestId,'created_at'=>now('UTC')->format('Y-m-d H:i:s.u')]);
        }
        $this->pending=[];
        if($this->configurationBefore!==null){
            $after=$this->configuration();
            if($this->configurationBefore!==$after){$actor=auth('admin')->user();ContentRevision::create(['entity_type'=>'site_content','entity_id'=>1,'entity_title'=>$this->departmentSliderId?'سلايدر القسم — '.($after['department_slider']['department_title']??$this->departmentSliderId):(request()->routeIs('admin_content_why_slider*')?'سلايدر لماذا كليتنا':'إعدادات محتوى الرئيسية والسلايدر والصفحات'),'actor_id'=>$actor?->id,'actor_name'=>$actor?->name??'النظام','actor_role'=>$actor?->user_type??'system','event'=>'updated','before'=>$this->configurationBefore,'after'=>$after,'request_id'=>null,'created_at'=>now('UTC')->format('Y-m-d H:i:s.u')]);}
            $this->configurationBefore=null;
            $this->departmentSliderId=null;
        }
    }
    private function configuration(): array
    {
        $data=[];
        if($this->departmentSliderId!==null){
            $department=\App\Models\Depart::find($this->departmentSliderId);
            if($department)$data['department_slider']=['department_id'=>$department->id,'department_title'=>$department->depart_title,'configuration'=>DepartmentSlider::load($department)];
            $data['_assets']=$this->assets($data);return $data;
        }
        foreach(['chat_settings'=>'meuc-content-chat.json','important_links'=>'meuc-content-links.json','home_layout'=>'meuc-content-home.json','page_bindings'=>'meuc-content-bindings.json','content_directory'=>'meuc-content-directory.json','contact_details'=>'meuc-content-contact.json','home_slider'=>'meuc-home-slider.json','home_departments'=>'meuc-home-departments.json','counter_visibility'=>'meuc-home-counter-visibility.json','home_video'=>'meuc-home-video-id.txt','campus_photo'=>'meuc-campus-photo.txt']as $key=>$file){
            if(!Storage::disk('local')->exists($file))continue;
            $text=Storage::disk('local')->get($file);$data[$key]=str_ends_with($file,'.json')?(json_decode($text,true)??$text):trim($text);
        }
        $data['chat_settings'] ??= ['enabled'=>true];
        $data['why_slider']=WhyCollegeSlider::load();
        foreach($data['why_slider']['slides']as &$slide)$slide['image']=WhyCollegeSlider::image($slide);
        unset($slide);
        $data['_assets']=$this->assets($data);return $data;
    }
    public function discard(): void{$this->pending=[];$this->batch=false;$this->requestId=null;$this->configurationBefore=null;$this->departmentSliderId=null;}
    public function fingerprint(Model $model): string{return hash('sha256',json_encode($this->snapshot($model),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));}
}
