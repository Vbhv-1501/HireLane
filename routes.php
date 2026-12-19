<?php
require __DIR__.'/urls.php';
$basePath=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/').'/';
$path=trim(substr(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),strlen($basePath)),'/');
if(in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){
 $params=$_GET;
 if(in_array($path,['','jobs','saved'],true)&&in_array($params['p']??$path,['','jobs','saved'],true)){
  foreach(['q'=>'','city'=>'','education'=>'','days'=>'0','sort'=>'Most recent','pg'=>'1'] as $key=>$default){
   if(($params[$key]??null)===$default)unset($params[$key]);
  }
 }
 if(isset($_GET['p'])||$params!==$_GET){
 $params['p']??=$path?:'jobs';
 $destination=pageUrl($params);
 if(!str_starts_with($destination,$basePath.'?')){
  header('Location: '.$destination,true,302);
  exit;
 }
 }
}
if(!isset($_GET['p'])&&in_array($path,PAGE_PATHS,true))$page=$path;
elseif(!isset($_GET['p'])&&preg_match('~^(jobs|companies)/(sample-)?([1-9][0-9]*)$~D',$path,$parts)){
 $page=$parts[1]==='jobs'?'job':'company';
 $id=(int)$parts[3]*($parts[2]?-1:1);
 $_GET['id']=(string)$id;
}
elseif(preg_match('~^blog/category/([^/]+)$~',$path,$parts)){$page='blog';$_GET['category']=urldecode($parts[1]);}
elseif(preg_match('~^blog/([a-z0-9-]+)$~',$path,$parts)){$page='article';$_GET['slug']=$parts[1];}
elseif($path==='sitemap.xml')$page='sitemap';
elseif(in_array($path,['pricing','employers/pricing']))$page='pricing';
$_GET['p']=$page;
if($page==='job'&&getv('ref')&&val('SELECT 1 FROM referrals WHERE job=? AND code=?',$id,getv('ref'))){
 $_SESSION['referral']=[$id,getv('ref')];
}
if($page==="google")require __DIR__."/google.php";if($page==="calendar")require __DIR__."/calendar.php";
if(cfg('Maintenance','Off')==='On'&&$role!=='admin'&&!in_array($page,['stafflogin','webhook','recover','confirm'])&&($_POST['act']??'')!=='logout'){
 http_response_code(503);exit('Scheduled maintenance · <a href="'.e(pageUrl(['p'=>'stafflogin'])).'">Staff access</a>');
}
if($page==='asset'){
 $area=getv('area');
 if($area==='article'){
 $a=one('SELECT * FROM articles WHERE id=?',$id);
 if($a&&(can('Content')||($a['published']&&$a['published']<=time())))serve($a['image'],true);
 }
 if(in_array($area,['cover','logo','evidence'])&&($area!=='evidence'||can('Companies')||$uid===$id))serve(company($id)[$area]??'', $area!=='evidence');
 if($area==='entry'){
 $entry=one('SELECT * FROM portfolio WHERE id=?',$id);
 if($entry&&($entry['uid']==$uid||($entry['section']!=='Resume'&&candidateAllowed($entry['uid']))))serve($entry['filekey']);
 }
 if($area==='message'&&$uid){
  $m=one('SELECT * FROM messages WHERE id=? AND (sender=? OR recipient=?)',$id,$uid,$uid);
  if($m&&$role==='employer'&&$m['recipient']==$uid&&preg_match('/[.](pdf|docx?)$/D',$m['filekey'])){
   $doc=sharedDocument($id);if(!$doc){http_response_code(404);exit;}
   if(!unlockedCV($uid,$doc[0]))go('p=document&id='.$id);
  }
  if($m)serve($m['filekey']);
 }
 http_response_code(404);exit;
}
if($page==='stream'||$page==='typing')require __DIR__.'/stream.php';
if($page==='webhook')require __DIR__.'/webhook.php';
if($page==='sitemap')require __DIR__.'/sitemap.php';
if($page==='export')require __DIR__.'/export.php';
if($page==='resumeFile'||($page==='cv'&&$role==='employer')){
 try{
  role('employer');
  $source=cvSource($page==='cv',$id);
  if(!$source){http_response_code(404);exit;}
  if(!unlockedCV($uid,$source[0]))go('p=billing','Unlock this CV from the application or candidate profile first.');
  serve($source[1]);
 }catch(Throwable $ex){if($db->inTransaction())$db->rollBack();go('p=billing','CV unavailable or limit reached.');}
}
