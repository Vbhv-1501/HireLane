<?php
ini_set('display_errors','0');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
ini_set('session.use_strict_mode','1');
if(!session_start()){http_response_code(500);exit("PHP session storage unavailable.");}
require dirname(__DIR__).'/db.php';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function go($path,$message=''){
 if($message)$_SESSION['flash']=$message;
 parse_str($path,$params);
 header('Location: '.pageUrl($params),true,303);exit;
}
function getv($k,$def=''){return is_string($_GET[$k]??null)?trim($_GET[$k]):$def;}
function check($ok,$msg='Access denied.'){if(!$ok)throw new DomainException($msg);}
function role($r){global $role;check($r===$role);}
function findJob($id){return one("SELECT j.*,u.company,u.verified,u.bio,u.website,u.active FROM jobs j JOIN users u ON u.id=j.owner WHERE j.id=?",$id);}
function available($j){return $j&&$j['active']&&!$j['blocked']&&$j['state']==='Open'&&$j['deadline']>=date('Y-m-d');}
function application($id){
 global $uid;
 return one('SELECT a.*,j.owner,j.title,u.company,s.name,s.email,s.phone,s.skills,s.headline,s.bio,s.website,s.city FROM applications a JOIN jobs j ON a.job=j.id JOIN users u ON u.id=j.owner JOIN users s ON s.id=a.seeker WHERE a.id=? AND (a.seeker=? OR j.owner=?)',$id,$uid,$uid);
}
function notice($uid,$msg,$link){
 $pr=pref($uid);
 if(!empty($pr['mailopt'])&&!empty($pr['confirmed'])){
 $template=one("SELECT title,content FROM articles WHERE kind='Email template' AND slug='activity-update' AND published BETWEEN 1 AND ?",time());
 $body=$template?str_replace(['{{message}}','{{name}}'],[$msg,account($uid)['name']],$template['content']):$msg;
 deliver(account($uid)['email'],str_replace(["\r","\n"],' ',($template['title']??'Hirelane update')),$body);
 }
 run("INSERT INTO notices(uid,message,link,created) VALUES(?,?,?,?)",$uid,$msg,$link,time());}
function matches($j,$q,$city){
 return (!$q||stripos($j['title'].' '.$j['company'].' '.$j['skills'].' '.($j['extra']??'').' '.($j['industry']??''),$q)!==false)&&(!$city||stripos($j['city'].' '.$j['mode'],$city)!==false);
}
require dirname(__DIR__).'/core.php';
if(isset($_SESSION['id'])&&time()-($_SESSION['last']??0)>3600)$_SESSION=[];
if(!in_array(getv('p'),['version','stream','typing']))$_SESSION['last']=time();
$me=one('SELECT * FROM users WHERE id=? AND active=1',$_SESSION['id']??0);
if($me&&!hash_equals(hash('sha256',$me['pass']),$_SESSION['auth']??'')){$me=[];$_SESSION=[];}
$uid=(int)($me['id']??0);$role=$me['role']??'guest';
$rank=$role==='admin'?val('SELECT rankname FROM staff WHERE uid=?',$uid):'';
$token=$_SESSION['token']??=bin2hex(random_bytes(24));
$page=getv('p','jobs');$id=(int)getv('id');
$modes=['Remote','Hybrid','On-site'];$kinds=['Full-time','Part-time','Contract','Internship'];
$stages=['Applied','Viewed','In review','Shortlisted','Assessment','Interview','Selected','Offer','Hired','Rejected','Withdrawn'];
require dirname(__DIR__).'/routes.php';
$revision=val('SELECT rev FROM revisions WHERE id=1').'-'.$uid.'-'.date('Ymd');
if($page==='version'){header('Content-Type: text/plain');exit($revision);}
if($page==='cv'){
 $file=$id?(application($id)['cv']??''):($me['cv']??'');
 if($role==='employer'&&$file){try{$db->beginTransaction();run('UPDATE revisions SET rev=rev WHERE id=1');credit($uid,'resume');$db->commit();}catch(Throwable $e){$db->rollBack();go('p=billing','CV limit reached.');}}
 if(!$file||!is_file($path=dirname(__DIR__).'/storage/'.$file)){http_response_code(404);exit;}
 header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="resume.'.pathinfo($file,PATHINFO_EXTENSION).'"');readfile($path);exit;
}
if($_SERVER['REQUEST_METHOD']==='POST')require dirname(__DIR__).'/actions.php';
ob_start('cleanLinks');
require dirname(__DIR__).'/views.php';
