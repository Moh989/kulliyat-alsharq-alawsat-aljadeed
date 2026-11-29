<?php
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
if (!is_file($root.'/.meuc-local-design') || ($_ENV['APP_ENV']??'')!=='local' || ($_ENV['MEUC_LOCAL_PREVIEW']??'')!=='true' || ($_ENV['DB_CONNECTION']??'')!=='sqlite' || realpath($_ENV['DB_DATABASE']??'')!==realpath($root.'/database/database.sqlite')) exit(1);
$db=new PDO('sqlite:'.$_ENV['DB_DATABASE']);$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
if (($argv[1]??'')==='create') {
    $result=[];
    foreach(['admin','depart'] as $role) {
        $email='slider-test-'.bin2hex(random_bytes(6)).'@example.test';$password=bin2hex(random_bytes(16));
        $db->prepare('INSERT INTO admins (name,email,password,user_type,created_at,updated_at) VALUES (?,?,?,?,?,?)')->execute(['Slider integration test',$email,password_hash($password,PASSWORD_BCRYPT),$role,date('Y-m-d H:i:s'),date('Y-m-d H:i:s')]);
        $result[$role]=['id'=>(int)$db->lastInsertId(),'email'=>$email,'password'=>$password];
    }
    echo json_encode($result);
} elseif (($argv[1]??'')==='clean') {
    foreach(array_slice($argv,2) as $id) $db->prepare("DELETE FROM admins WHERE id=? AND email LIKE 'slider-test-%@example.test'")->execute([(int)$id]);
}
