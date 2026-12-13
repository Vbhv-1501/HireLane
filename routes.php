<?php
if($page==="google")require __DIR__."/google.php";if($page==="calendar")require __DIR__."/calendar.php";
$basePath=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/').'/';
$path=trim(substr(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),strlen($basePath)),'/');
if($path==='blog')$page='blog';
elseif(preg_match('~^blog/category/([^/]+)$~',$path,$parts)){$page='blog';$_GET['category']=urldecode($parts[1]);}
elseif(preg_match('~^blog/([a-z0-9-]+)$~',$path,$parts)){$page='article';$_GET['slug']=$parts[1];}
elseif($path==='sitemap.xml')$page='sitemap';
elseif(in_array($path,['pricing','employers/pricing']))$page='pricing';
elseif(preg_match('~^companies/(\d+)~',$path,$parts)){$page='company';$id=(int)$parts[1];}
if(cfg('Maintenance','Off')==='On'&&$role!=='admin'&&!in_array($page,['stafflogin','webhook','recover','confirm'])&&($_POST['act']??'')!=='logout'){
 http_response_code(503);exit('Scheduled maintenance · <a href="?p=stafflogin">Staff access</a>');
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
 if($area==='message'&&$uid)serve(val('SELECT filekey FROM messages WHERE id=? AND (sender=? OR recipient=?)',$id,$uid,$uid));
 http_response_code(404);exit;
}
if($page==='stream'||$page==='typing')require __DIR__.'/stream.php';
if($page==='webhook')require __DIR__.'/webhook.php';
if($page==='sitemap')require __DIR__.'/sitemap.php';
if($page==='export')require __DIR__.'/export.php';
if($page==='resumeFile'){
 try{
 check($uid&&$role==='employer'&&candidateAllowed($id)&&!empty(pref($id)['sharecv']));
 $db->beginTransaction();run('UPDATE revisions SET rev=rev WHERE id=1');credit($uid,'resume');$db->commit();serve(account($id)['cv']);
 }catch(Throwable $ex){if($db->inTransaction())$db->rollBack();go('p=billing','CV unavailable or limit reached.');}
}
