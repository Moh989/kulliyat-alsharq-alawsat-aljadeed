<?php
$root=dirname(__DIR__);require $root.'/vendor/autoload.php';$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!is_file($root.'/.meuc-local-design')||!app()->environment('local')||!config('meuc.local_preview')||config('database.default')!=='sqlite'||realpath(config('database.connections.sqlite.database'))!==realpath($root.'/database/database.sqlite'))exit(1);
$marker=$argv[1]??'';if(!preg_match('/\A__ministry_upload_[a-f0-9]{16}\z/',$marker))exit(1);
$rows=App\Models\InstitutionalResource::where('title_en','Upload validation '.$marker)->get();
foreach($rows as $row){$path=$row->document;$id=$row->id;$row->delete();if($path&&str_starts_with($path,'institutional-documents/')&&!str_contains($path,'..')&&!App\Models\InstitutionalResource::where('document',$path)->exists())Illuminate\Support\Facades\Storage::disk('local')->delete($path);}
echo 'Cleaned '.$rows->count().' temporary upload record(s).'.PHP_EOL;
