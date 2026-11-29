<?php
/** Reversible integration checks against the synthetic local preview only. */
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('local') || !config('meuc.local_preview') || config('database.default')!=='sqlite' || !is_file($root.'/.meuc-local-design')) exit("Local preview required.\n");
if (realpath(config('database.connections.sqlite.database'))!==realpath($root.'/database/database.sqlite')) exit("Workspace database required.\n");
$controller=$app->make(App\Http\Controllers\Admin\AdminSettingController::class);
$paths=array_map(fn($name)=>storage_path('app/'.$name),['meuc-home-counter-visibility.json','meuc-home-video-id.txt','meuc-home-slider.txt','meuc-home-slider.json']);
$backup=[]; foreach($paths as $path) $backup[$path]=is_file($path)?file_get_contents($path):null;
$setting=App\Models\Setting::findOrFail(1); $oldAttributes=$setting->getAttributes();
$sub=App\Models\SubCategory::findOrFail(1); $oldSub=$sub->getAttributes();
$generated=null; $checks=[];
function requestFor($data=[],$files=[]) { $request=Illuminate\Http\Request::create('/admin/setting','POST',$data,[],$files); $request->setLaravelSession(app('session.store')); return $request; }
function html() { $result=file_get_contents('http://127.0.0.1:8000/'); if($result===false) throw new RuntimeException('Preview did not respond'); return $result; }
function check($condition,$message) { global $checks; if(!$condition) throw new RuntimeException($message); $checks[]=$message; }
try {
 $controller->updateHomeCounters(requestFor(['home_counters_enabled'=>1,'home_counters_visible'=>['labs']]));
 $html=html(); check(substr_count($html,'data-meuc-counter=')===1 && str_contains($html,'data-meuc-counter="labs"'),'Individual counter visibility renders from admin settings');
 $controller->updateHomeCounters(requestFor(['home_counters_enabled'=>0,'home_counters_visible'=>['labs']]));
 check(!str_contains(html(),'class="meuc-counters"'),'Disabling all counters removes the whole section');
 $controller->updateHomeCounters(requestFor(['home_counters_enabled'=>1,'home_counters_visible'=>[]]));
 check(!str_contains(html(),'class="meuc-counters"'),'An empty counter selection creates no section or gap');
 $controller->updateHomeVideo(requestFor(['home_video_url'=>'https://youtu.be/abcdefghijk']));
 check(str_contains(html(),'youtube.com/embed/abcdefghijk?'),'Admin video URL renders into the featured player');
 $tmp=tempnam(sys_get_temp_dir(),'meuc-image-'); copy(public_path('uploads/favicon.png'),$tmp);
 $upload=new Illuminate\Http\UploadedFile($tmp,'preview.png','image/png',null,true);
 $controller->updateHomeSlider(requestFor([],['home_slider_image'=>$upload]));
 $generated=trim(file_get_contents($paths[2]));
 check(str_contains(html(),'uploads/'.$generated),'Uploaded admin slider image is used by the homepage');
 $titles=['ar'=>['section'=>'عنوان تصنيفات اختباري','global'=>'عنوان عالمي اختباري','arabian'=>'عنوان عربي اختباري','local'=>'عنوان محلي اختباري']];
 $data=$oldAttributes; $data['meuc_ranking_titles']=$titles; $data['ranking_global']='<p>وصف عالمي اختباري</p>';
 $controller->update(requestFor($data));
 $html=html(); check(str_contains($html,'عنوان تصنيفات اختباري') && str_contains($html,'عنوان عالمي اختباري') && str_contains($html,'وصف عالمي اختباري'),'Ranking headings and descriptions render after the admin update');
 $sub->show_on_home='Hide'; $sub->save();
 $html=html(); check(!str_contains($html,'href="'.route('category',1).'" class="meuc-text-link"'),'Hiding a news category removes its homepage section');
 $setting->refresh(); foreach(['global','arabian','local'] as $key) $setting->{'ranking_'.$key}=''; $setting->save();
 check(!str_contains(html(),'meuc-ranking-grid'),'Empty ranking descriptions remove the complete ranking section');
 echo json_encode(['passed'=>$checks],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
} catch (Throwable $error) { $failure = $error; } finally {
 foreach($backup as $path=>$content) { if($content===null) @unlink($path); else file_put_contents($path,$content); }
 if($generated) @unlink(public_path('uploads/'.$generated));
 Illuminate\Support\Facades\DB::table('settings')->where('id',1)->update($oldAttributes);
 Illuminate\Support\Facades\DB::table('sub_categories')->where('id',1)->update($oldSub);
 foreach(['global_setting','global_categories'] as $key) Illuminate\Support\Facades\Cache::forget($key);
}

if (isset($failure)) { fwrite(STDERR, $failure->getMessage()."\n"); exit(1); }
