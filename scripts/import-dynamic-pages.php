<?php
/** Dry-run by default. Apply only to the marked local installation or a marked disposable QA copy. */
declare(strict_types=1);
$root=dirname(__DIR__);require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';
$options=getopt('',['snapshot:','test-root:','apply','report:']);$test=$options['test-root']??null;
if($test){
 if(!preg_match('~^/private/tmp/meuc-admin-controls-\d{8}-\d{6}$~',$test)||!is_file($test.'/.meuc-admin-test')||trim(file_get_contents($test.'/.meuc-admin-test'))!==$root)throw new RuntimeException('Invalid isolated QA marker.');
 $app->useStoragePath($test);$app->instance('path.public',$test.'/public');
 $app->beforeBootstrapping(Illuminate\Foundation\Bootstrap\RegisterProviders::class,function($app)use($test){foreach(['app.env'=>'local','database.default'=>'sqlite','database.connections.sqlite.database'=>$test.'/database.sqlite','database.connections.sqlite.url'=>null,'cache.default'=>'array','filesystems.disks.local.root'=>$test.'/app','mail.default'=>'array']as $key=>$value)$app['config']->set($key,$value);});
}
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!is_file($root.'/.meuc-local-design')||!app()->environment('local')||config('database.default')!=='sqlite'||realpath(config('database.connections.sqlite.database'))!==realpath($test?$test.'/database.sqlite':$root.'/database/database.sqlite'))throw new RuntimeException('Local SQLite guard failed.');
$snapshot=realpath($options['snapshot']??'');if(!$snapshot||dirname($snapshot)!==$root.'/storage/app'||!preg_match('/^dynamic-page-source-\d{8}-\d{6}$/',basename($snapshot)))throw new RuntimeException('Verified source snapshot required.');
$importer=new App\Support\LegacyDynamicPageImporter($snapshot);$apply=array_key_exists('apply',$options);$report=$apply?$importer->apply():$importer->plan();$report['mode']=$apply?'apply':'dry-run';$report['isolated']=(bool)$test;$report['completed_at']=now('UTC')->toIso8601String();
if(isset($options['report'])){
 $target=$options['report'];if(!str_starts_with($target,'storage/app/')||str_contains($target,'..'))throw new RuntimeException('Reports stay in workspace storage/app.');file_put_contents($root.'/'.$target,json_encode($report,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
}
echo json_encode(array_diff_key($report,array_flip(['rows','mapping','preserved','created','unchanged'])),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
