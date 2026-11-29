<?php
/** Run only for the marked, isolated QA copy on localhost:8001. */
$root=dirname(__DIR__);$test=getenv('MEUC_ADMIN_TEST_ROOT');
if(!$test||!preg_match('~^/private/tmp/meuc-admin-controls-\d{8}-\d{6}$~',$test)||!is_file($test.'/.meuc-admin-test')||trim(file_get_contents($test.'/.meuc-admin-test'))!==$root){http_response_code(503);exit('Isolated QA marker required.');}
$uri=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)??'/');
if(str_contains($uri,'..')||preg_match('~(?:^|/)\.~',$uri)){http_response_code(404);exit;}
if(preg_match('~\.(?:php|phtml|phar)$~i',$uri)&&$uri!=='/index.php'){http_response_code(404);exit;}
if($uri!=='/index.php'&&is_file($test.'/public/'.$uri))return false;
require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->useStoragePath($test);$app->instance('path.public',$test.'/public');
$app->beforeBootstrapping(Illuminate\Foundation\Bootstrap\RegisterProviders::class,function($app)use($test){
    foreach(['app.env'=>'local','app.debug'=>false,'app.url'=>'http://127.0.0.1:8001','meuc.local_preview'=>true,'database.default'=>'sqlite','database.connections.sqlite.database'=>$test.'/database.sqlite','database.connections.sqlite.url'=>null,'cache.default'=>'array','session.driver'=>'file','session.files'=>$test.'/framework/sessions','session.cookie'=>'meuc_admin_controls_test','view.compiled'=>$test.'/framework/views','filesystems.disks.local.root'=>$test.'/app','filesystems.disks.public.root'=>$test.'/app/public','mail.default'=>'array']as $key=>$value)$app['config']->set($key,$value);
});
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);$request=Illuminate\Http\Request::capture();$response=$kernel->handle($request);$response->send();$kernel->terminate($request,$response);
