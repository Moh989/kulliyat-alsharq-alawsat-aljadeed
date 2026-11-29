<?php
/** Exact presentation-copy replacements only. Dry-run by default; restricted to this local preview. */
require __DIR__.'/../vendor/autoload.php';$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{InstitutionalResource,Page};
use App\Support\{ContentAudit,ContentEditing};
use Illuminate\Support\Facades\DB;
$root=dirname(__DIR__);
if(!is_file($root.'/.meuc-local-design')||!app()->environment('local')||config('database.default')!=='sqlite'||realpath(config('database.connections.sqlite.database'))!==realpath($root.'/database/database.sqlite'))throw new RuntimeException('Restricted to the marked local SQLite preview.');
$replacements=json_decode(file_get_contents(__DIR__.'/public-copy-replacements.json'),true,512,JSON_THROW_ON_ERROR);$apply=in_array('--apply',$argv,true);$plan=[];
DB::transaction(function()use($replacements,$apply,&$plan){
    $audit=app(ContentAudit::class);$audit->batch=true;
    try{
        foreach([InstitutionalResource::class=>['body_ar','body_en'],Page::class=>['about_detail','faq_detail','contact_detail','terms_detail','privacy_detail','disclaimer_detail']]as $class=>$fields){
            foreach($class::query()->lockForUpdate()->get()as $model){
                $changed=[];foreach($fields as $field){$before=$model->$field;if(!is_string($before))continue;$after=strtr($before,$replacements);if($after!==$before){$changed[]=$field;$model->$field=$after;}}
                if(!$changed)continue;$plan[]=['table'=>$model->getTable(),'id'=>$model->id,'fields'=>$changed];
                if($apply){$model->save();if($model instanceof InstitutionalResource)ContentEditing::protect($model);}
            }
        }
        if($apply)$audit->flush();
    }finally{$audit->discard();}
});
echo json_encode(['mode'=>$apply?'apply':'dry-run','records'=>count($plan),'changes'=>$plan],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
