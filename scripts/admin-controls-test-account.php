<?php
$root=dirname(__DIR__);$test=$argv[1]??'';
if(!preg_match('~^/private/tmp/meuc-admin-controls-\d{8}-\d{6}$~',$test)||!is_file($test.'/.meuc-admin-test')||trim(file_get_contents($test.'/.meuc-admin-test'))!==$root)exit(1);
$db=new PDO('sqlite:'.$test.'/database.sqlite');$password=bin2hex(random_bytes(20));$email='cms-control-'.bin2hex(random_bytes(8)).'@example.test';
$q=$db->prepare('INSERT INTO admins (name,email,password,user_type,depart_id,created_at,updated_at) VALUES (?,?,?,?,?,?,?)');$q->execute(['CMS control test',$email,password_hash($password,PASSWORD_BCRYPT),'admin',0,date('Y-m-d H:i:s'),date('Y-m-d H:i:s')]);
echo json_encode(['id'=>(int)$db->lastInsertId(),'email'=>$email,'password'=>$password]);
