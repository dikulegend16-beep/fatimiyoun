<?php
const EMAIL='dikulegend16@gmail.com';
const HASH='ba1d7971e81f16d57f8f8cec6a08f350e3f83d5ed84da23faa0d29f59deea01c';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json; charset=utf-8');
$dir=__DIR__.'/data';$up=__DIR__.'/uploads';
foreach([$dir,$up] as $d) if(!is_dir($d)) mkdir($d,0755,true);
function out($x,$c=200){http_response_code($c);echo json_encode($x,JSON_UNESCAPED_UNICODE);exit;}
function fail($m,$c=400){out(['error'=>$m],$c);}
// data files start with a PHP exit so they cannot be read over the web
function db($name,$fn=null){global $dir;$f=fopen("$dir/$name.php",'c+');flock($f,LOCK_EX);
  $d=json_decode(substr(stream_get_contents($f),14),true)?:[];
  if($fn){$d=$fn($d);ftruncate($f,0);rewind($f);fwrite($f,"<?php exit;?>\n".json_encode($d,JSON_UNESCAPED_UNICODE));}
  fclose($f);return $d;}
function limit($key,$max,$sec){$k=$key.($_SERVER['REMOTE_ADDR']??'');$ok=true;
  db('limits',function($d)use($k,$max,$sec,&$ok){$t=array_values(array_filter($d[$k]??[],fn($x)=>$x>time()-$sec));
    if(count($t)>=$max)$ok=false;else $t[]=time();$d[$k]=$t;return $d;});
  if(!$ok)fail('محاولات كثيرة، حاول لاحقاً',429);}
function auth(){if(empty($_SESSION['admin']))fail('سجّل الدخول',401);}
function txt($v,$n){return mb_substr(trim((string)$v),0,$n);}
$a=$_GET['a']??'';$in=json_decode(file_get_contents('php://input'),true)?:[];
if($a==='posts')out(array_reverse(db('posts')));
if($_SERVER['REQUEST_METHOD']!=='POST'&&$a!=='requests')fail('طلب غير صحيح',405);
if($a==='login'){limit('login',5,900);
  if(strtolower(trim($in['email']??''))!==EMAIL||!hash_equals(HASH,hash('sha256',(string)($in['pass']??''))))fail('الإيميل أو الرمز غير صحيح',401);
  session_regenerate_id(true);$_SESSION['admin']=true;out(['ok'=>true]);}
if($a==='logout'){session_destroy();out(['ok'=>true]);}
if($a==='register'){limit('reg',10,3600);
  $r=['type'=>($in['type']??'')==='khatta'?'khatta':'scout','name'=>txt($in['name']??'',80),'age'=>(int)($in['age']??0),'phone'=>txt($in['phone']??'',16),'g'=>txt($in['g']??'',16)];
  $p='/^\+?[0-9]{8,15}$/';
  if(mb_strlen($r['name'])<3||$r['age']<5||$r['age']>60||!preg_match($p,$r['phone'])||($r['type']==='scout'&&!preg_match($p,$r['g'])))fail('تأكد من البيانات (الأرقام بالإنجليزية)');
  $r['ref']=strtoupper(bin2hex(random_bytes(3)));db('requests',function($d)use($r){$d[]=$r;return $d;});out(['ref'=>$r['ref']]);}
auth();
if($a==='requests')out(array_reverse(db('requests')));
if($a==='publish'){$k=$_POST['kind']??'';
  if(!in_array($k,['news','posts','home','scout','khatta'],true))fail('قسم غير صحيح');
  $img='';$f=$_FILES['img']??null;
  if($f&&$f['error']!==UPLOAD_ERR_NO_FILE){
    if($f['error']||$f['size']>5*1024*1024)fail('الصورة أكبر من الحد (5MB)');
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][getimagesize($f['tmp_name'])['mime']??'']??null;
    if(!$ext)fail('نوع الصورة غير مدعوم');
    $img='uploads/'.bin2hex(random_bytes(8)).".$ext";
    if(!move_uploaded_file($f['tmp_name'],__DIR__.'/'.$img))fail('تعذّر الحفظ',500);}
  $p=['id'=>bin2hex(random_bytes(6)),'kind'=>$k,'title'=>txt($_POST['title']??'',80),'desc'=>txt($_POST['desc']??'',300),'img'=>$img];
  if(!$img&&($p['title']===''||($k!=='news'&&$k!=='posts')))fail('اختر صورة أو اكتب عنوان الخبر');
  db('posts',function($d)use($p){$d[]=$p;return $d;});out(['ok'=>true]);}
if($a==='delete'){$id=$in['id']??'';
  db('posts',function($d)use($id){foreach($d as $p)if($p['id']===$id&&$p['img'])@unlink(__DIR__.'/'.$p['img']);
    return array_values(array_filter($d,fn($p)=>$p['id']!==$id));});out(['ok'=>true]);}
fail('غير موجود',404);
