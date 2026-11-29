<?php
/** Limited, source-verified link repair. Defaults to dry-run; never imports profile content. */
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Depart,InstitutionalResource,ContentOrigin};
use App\Support\ContentAudit;
use Illuminate\Support\Facades\DB;
$root=dirname(__DIR__);
if(!is_file($root.'/.meuc-local-design')||!app()->environment('local')||config('database.default')!=='sqlite'||realpath(config('database.connections.sqlite.database'))!==realpath($root.'/database/database.sqlite'))throw new RuntimeException('This repair is restricted to the marked local SQLite preview.');
$department=Depart::where('depart_category','educational')->where('depart_title','قسم التخدير')->firstOrFail();$rows=[];
foreach([221,223,236]as $remoteId){
 $url='https://academic.meuc.edu.iq/teachers/'.$remoteId;
 $row=InstitutionalResource::where('kind','faculty')->where('source_url',$url)->whereNull('department_id')->first();if(!$row)continue;
 $origin=ContentOrigin::where('local_table','institutional_resources')->where('local_id',$row->id)->first();
 if(!$origin||!empty($origin->metadata['manual_override'])||!str_contains(strip_tags($row->body_ar),'قسم تقنيات التخدير'))continue;
 $rows[]=$row;
}
$apply=in_array('--apply',$argv,true);echo json_encode(['mode'=>$apply?'apply':'dry-run','department_id'=>$department->id,'resources'=>array_map(fn($r)=>['id'=>$r->id,'source'=>$r->source_url],$rows)],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
if(!$apply)exit;
DB::transaction(function()use($rows,$department){
 $audit=app(ContentAudit::class);$audit->batch=true;
 try{foreach($rows as $row){$row->department_id=$department->id;$row->save();}$audit->flush();}finally{$audit->discard();}
});
