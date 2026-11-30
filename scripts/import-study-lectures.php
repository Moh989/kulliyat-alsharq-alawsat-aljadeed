<?php
/** Local preview only; defaults to a read-only plan. Existing CMS records are preserved. */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$root = dirname(__DIR__);
if (!is_file($root.'/.meuc-local-design') || !app()->environment('local')
    || config('database.default') !== 'sqlite'
    || realpath(config('database.connections.sqlite.database')) !== realpath($root.'/database/database.sqlite')) throw new RuntimeException('Restricted to the marked local SQLite preview.');
$directory = $argv[1] ?? '';
if (!is_dir($directory)) throw new RuntimeException('Pass the cached lecture source directory.');
$manifest = json_decode(file_get_contents($directory.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$apply = in_array('--apply', $argv, true);
$report = (new App\Support\StudyLectureImporter())->run($manifest, $directory, $apply);
echo json_encode($report, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
if ($apply) file_put_contents(storage_path('app/study-lecture-import-completed.json'), json_encode($report, JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
