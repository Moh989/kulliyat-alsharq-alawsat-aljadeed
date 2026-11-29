<?php
/** Local-only regression fixtures. Never modifies an existing account or content row. */
$root=dirname(__DIR__);require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
if(!is_file($root.'/.meuc-local-design')||($_ENV['APP_ENV']??'')!=='local'||($_ENV['MEUC_LOCAL_PREVIEW']??'')!=='true'||($_ENV['DB_CONNECTION']??'')!=='sqlite'||realpath($_ENV['DB_DATABASE']??'')!==realpath($root.'/database/database.sqlite'))exit(1);
$db=new PDO('sqlite:'.$_ENV['DB_DATABASE']);$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function insertRow($table,$data){global $db;$fields=array_keys($data);$query=$db->prepare('INSERT INTO "'.$table.'" ("'.implode('","',$fields).'") VALUES ('.implode(',',array_fill(0,count($fields),'?')).')');$query->execute(array_values($data));return(int)$db->lastInsertId();}
$command=$argv[1]??'';
if($command==='create'){
 $result=['marker'=>'__content_regression_'.bin2hex(random_bytes(6))];
 foreach(['admin'=>'admins','author'=>'authors']as$role=>$table){$email='content-test-'.bin2hex(random_bytes(6)).'@example.test';$password=bin2hex(random_bytes(16));$data=['name'=>'Content regression test','email'=>$email,'password'=>password_hash($password,PASSWORD_BCRYPT),'photo'=>'','token'=>'','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')];if($role==='admin'){$data['user_type']='admin';$data['depart_id']=0;}$result[$role]=['id'=>insertRow($table,$data),'email'=>$email,'password'=>$password];}
 $result['language']=(int)$db->query("SELECT id FROM languages ORDER BY CASE WHEN is_default='Yes' THEN 0 ELSE 1 END,id LIMIT 1")->fetchColumn();
 $result['subcategory']=(int)$db->query('SELECT s.id FROM sub_categories s JOIN categories c ON c.id=s.category_id ORDER BY s.id LIMIT 1')->fetchColumn();
 $result['orphanPost']=insertRow('posts',['post_title'=>$result['marker'].' orphan post','post_title_en'=>'Legacy orphan news','post_detail'=>'<p>Legacy news fixture.</p>','post_detail_en'=>'<p>Legacy news fixture.</p>','sub_category_id'=>$result['subcategory'],'language_id'=>999999,'admin_id'=>$result['admin']['id'],'author_id'=>0,'depart_id'=>0,'visitors'=>0,'post_photo'=>'default.png','is_share'=>0,'is_comment'=>0,'is_event'=>0,'is_slider'=>0,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
 $result['orphanPage']=insertRow('dynamic_pages',['page_title'=>$result['marker'].' orphan page','page_detail'=>'<p>Legacy page fixture.</p>','language_id'=>999999,'admin_id'=>$result['admin']['id'],'author_id'=>0,'depart_id'=>0,'visitors'=>0,'page_photo'=>'','page_icon'=>'','is_share'=>0,'show_on_home'=>0,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
 echo json_encode($result);exit;
}
$admin=(int)($argv[2]??0);$author=(int)($argv[3]??0);
$check=$db->prepare("SELECT count(*) FROM admins WHERE id=? AND email LIKE 'content-test-%@example.test'");$check->execute([$admin]);if(!(int)$check->fetchColumn())exit(1);
$check=$db->prepare("SELECT count(*) FROM authors WHERE id=? AND email LIKE 'content-test-%@example.test'");$check->execute([$author]);if(!(int)$check->fetchColumn())exit(1);
$q=$db->prepare('SELECT * FROM posts WHERE admin_id=? OR author_id=?');$q->execute([$admin,$author]);$posts=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$db->prepare('SELECT * FROM dynamic_pages WHERE admin_id=?');$q->execute([$admin]);$pages=$q->fetchAll(PDO::FETCH_ASSOC);
if($command==='inspect'){
 $postIds=array_column($posts,'id');$pageIds=array_column($pages,'id');$tags=[];
 foreach($db->query('SELECT id,post_id,page_id,tag_name FROM tags')->fetchAll(PDO::FETCH_ASSOC) as $tag)if(in_array($tag['post_id'],$postIds)||in_array($tag['page_id'],$pageIds))$tags[]=$tag;
 echo json_encode(compact('posts','pages','tags'));exit;
}
if($command==='clean'){
 foreach($posts as$post){$db->prepare('DELETE FROM tags WHERE post_id=?')->execute([$post['id']]);$db->prepare('DELETE FROM posts WHERE id=?')->execute([$post['id']]);if(preg_match('/\Apost_photo_\d+_[a-f0-9]{8}\.(?:png|jpe?g|gif)\z/',$post['post_photo']??''))@unlink($root.'/public/uploads/'.$post['post_photo']);}
 foreach($pages as$page){$db->prepare('DELETE FROM tags WHERE page_id=?')->execute([$page['id']]);$db->prepare('DELETE FROM dynamic_pages WHERE id=?')->execute([$page['id']]);foreach(['page_photo','page_icon']as$key)if(preg_match('/\Apage_(?:photo|icon)_\d+_[a-f0-9]{8}\.(?:png|jpe?g|gif)\z/',$page[$key]??''))@unlink($root.'/public/uploads/'.$page[$key]);}
 $db->prepare("DELETE FROM authors WHERE id=? AND email LIKE 'content-test-%@example.test'")->execute([$author]);$db->prepare("DELETE FROM admins WHERE id=? AND email LIKE 'content-test-%@example.test'")->execute([$admin]);
}
