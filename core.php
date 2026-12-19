<?php
const ACCESS=[
 'Super Admin'=>['Overview','People','Companies','Jobs','Reports','Reviews','Content','Plans','Subscriptions','Coupons','Payments','Support','Broadcast','Settings','Staff','Audit'],
 'Admin'=>['Overview','People','Companies','Jobs','Reports','Reviews','Content','Subscriptions','Support','Broadcast'],
 'Moderator'=>['Companies','Jobs','Reports','Reviews'],
 'Content Manager'=>['Content'],
 'Support Manager'=>['Support','Reports']];
function can($area){global $rank;return in_array($area,ACCESS[$rank]??[],true);}
function gate($area){check(can($area));}
function audit($event,$target,$data=[]){global $uid;run('INSERT INTO audit(actor,event,subject,detail,created) VALUES(?,?,?,?,?)',$uid,$event,(string)$target,json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE),time());}
function cfg($k,$fallback=''){return one('SELECT content FROM settings WHERE setting=?',$k)['content']??$fallback;}
function encode($v){return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
function decode($v){return json_decode($v??'',true)?:[];}
function pref($i){return one('SELECT * FROM preferences WHERE uid=?',$i);}
function company($i){return one('SELECT * FROM companies WHERE uid=?',$i);}
function account($i){return one('SELECT id,name,email,phone,company,headline,city,skills,bio,website,verified,role,active,created,cv FROM users WHERE id=?',$i);}
function logview($category,$id,$label=''){global $uid;run('INSERT INTO history(uid,category,objectid,label,created) VALUES(?,?,?,?,?)',$uid,$category,$id,substr($label,0,250),time());}
function linkSafe($v){return filter_var($v,FILTER_VALIDATE_URL)&&preg_match('~^https?://~i',$v);}
function deliver($email,$subject,$body){
 global $demo;
 if($demo){file_put_contents(__DIR__.'/storage/demo-mail.txt',"$email | $subject\n$body\n",FILE_APPEND|LOCK_EX);return true;}
 $from=getenv('HIRE_FROM');
 return $from&&filter_var($from,FILTER_VALIDATE_EMAIL)&&function_exists('mail')&&mail($email,$subject,$body,"From: $from");
}
function generateSecret(){
 $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$s='';
 for($i=0;$i<32;$i++)$s.=$alphabet[random_int(0,31)];
 return $s;
}
function otp($s,$step){
 $bits='';foreach(str_split($s) as $c)$bits.=sprintf('%05b',strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567',$c));
 $key='';foreach(str_split($bits,8) as $byte)$key.=chr(bindec($byte));
 $hash=hash_hmac('sha1',pack('N2',0,$step),$key,true);
 return sprintf('%06d',(unpack('N',substr($hash,ord($hash[19])&15,4))[1]&0x7fffffff)%1000000);
}
function validOtp($s,$v){foreach([-1,0,1] as $d)if(hash_equals(otp($s,intdiv(time(),30)+$d),$v))return true;return false;}
function challenge($u,$purpose){
 global $demo;
 $base=rtrim(defined('HIRE_ORIGIN')?HIRE_ORIGIN:(getenv('HIRE_URL')?:($demo?'http://127.0.0.1:8080':'')),'/');
 if(!$base)return false;
 $code=bin2hex(random_bytes(32));
 run('DELETE FROM challenges WHERE (uid=? AND purpose=?) OR expires<?',$u['id'],$purpose,time());
 run('INSERT INTO challenges VALUES(?,?,?,?)',hash('sha256',$code),$u['id'],$purpose,time()+1800);
 return deliver($u['email'],'Hirelane account confirmation',"Open within 30 minutes\n$base/?p=confirm&code=$code");
}
function blockedPair($a,$b){return val('SELECT COUNT(*) FROM blocks WHERE (sender=? AND recipient=?) OR (sender=? AND recipient=?)',$a,$b,$b,$a);}
function contact($a,$b){
 if(!$a||!$b||!$a['active']||!$b['active']||blockedPair($a['id'],$b['id'])||cfg('Messaging','On')==='Off')return false;
 $candidateFirst=$a["role"]==="seeker";
 if($a['role']==='seeker')[$a,$b]=[$b,$a];
 if($a['role']!=='employer'||$b['role']!=='seeker')return false;
 $x=$a['id'];$y=$b['id'];
 if($candidateFirst&&val("SELECT count(*) FROM invitations WHERE candidate=? AND employer=? AND state IN ('Viewed','Delivered')",$y,$x))return true;
 return val('SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job=j.id WHERE j.owner=? AND a.seeker=?',$x,$y)||
 val("SELECT COUNT(*) FROM invitations WHERE employer=? AND candidate=? AND (accepted IS NOT NULL OR state='Applied')",$x,$y)||
 ($a['verified']&&val('SELECT COUNT(*) FROM preferences WHERE uid=? AND discover=1 AND chat=1',$y))||
 val('SELECT COUNT(*) FROM messages WHERE sender=? AND recipient=?',$y,$x);
}
require __DIR__.'/plans.php';
require __DIR__.'/discovery.php';
function ensurePrefs($i){if(!pref($i))run('INSERT INTO preferences(uid,attributes) VALUES(?,?)',$i,'{}');}
function uploadPrivate($name,$type){
 global $uploaded;
 $f=$_FILES[$name]??null;if(!$f||$f['error']===UPLOAD_ERR_NO_FILE)return '';
 check($f['error']===0&&$f['size']<=2097152,'File must be smaller than 2 MB.');
 $path=$f['tmp_name'];$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$sig=file_get_contents($path,false,null,0,8);
 $ok=($type!=='image'&&$ext==='pdf'&&str_starts_with($sig,'%PDF-'));
 if(in_array($type,['image','attachment'])&&in_array($ext,['jpg','jpeg','png','webp'])){
 $img=@getimagesize($path);$ok=$img&&$img[0]*$img[1]<25000000&&($img['mime']==='image/'.($ext==='jpg'?'jpeg':$ext));
 }
 if($type==='cv'&&$ext==='doc')$ok=$sig==="\xd0\xcf\x11\xe0\xa1\xb1\x1a\xe1";
 if($type==='cv'&&$ext==='docx'&&class_exists('ZipArchive')){
 $z=new ZipArchive();$ok=$z->open($path)===true&&$z->locateName('word/document.xml')!==false&&$z->locateName('word/vbaProject.bin')===false;
 }
 check($ok,'Unsupported file or invalid header. DOCX requires PHP Zip.');
 $file=bin2hex(random_bytes(24)).'.'.$ext;$uploaded=__DIR__.'/storage/'.$file;
 check(move_uploaded_file($path,$uploaded),'Storage unavailable.');return $file;
}
function serve($key,$public=false){
 if(!$key||!preg_match('/^[a-f0-9]{40,48}\.(pdf|docx?|png|webp|jpe?g)$/D',$key,$m)||!is_file($path=__DIR__.'/storage/'.$key)){http_response_code(404);exit;}
 $image=in_array($m[1],['jpg','jpeg','png','webp']);if($public&&!$image){http_response_code(404);exit;}
 header('Content-Security-Policy: sandbox; default-src \'none\'');header('Cache-Control: private, no-store');
 header('Content-Type: '.($image?'image/'.($m[1]==='jpg'?'jpeg':$m[1]):'application/octet-stream'));
 if(!$image)header('Content-Disposition: attachment; filename="document.'.$m[1].'"');
 readfile($path);exit;
}
const PROFILE=['Preferred role','Designation','Current company','Experience years','Expected LPA','Preferred locations','Notice days','Employment status','Work mode','Industry','Objective','Languages','LinkedIn','GitHub','Achievements','Awards','Volunteer work','Training','Publications','Memberships','Private date of birth','Private gender','Private address'];
const COMPANY=['Industry','Team size','Founded','Headquarters','Offices','Mission','Vision','Culture','Benefits','LinkedIn','Social links','Introduction video'];
const JOB=['Department','Category','Responsibilities','Qualifications','Optional skills','Max experience','Vacancies','Education','Benefits','Documents','Screening questions','Urgent','Publish at'];
const SECTIONS=[
'Education'=>['Qualification','Degree','Specialization','Institution','Start year','Passing year','Grade','Description'],
'Experience'=>['Company','Designation','Employment type','Start date','End date','Working now','Responsibilities','Achievements','Skills'],
'Project'=>['Project','Description','Technologies','Skills','Start date','End date','Project URL','GitHub URL','Demo URL'],
'Skill'=>['Skill','Category','Proficiency','Years'],
'Certification'=>['Certificate','Issuer','Issue date','Expiry date','Credential ID','Credential URL'],
'Internship'=>['Company','Role','Duration','Description'],
'Photo'=>['Caption'],'Resume'=>['Version name']];
function keyFor($s){return str_replace(' ','_',strtolower($s));}
function attrs($keys){
 $data=[];foreach($keys as $k){
 $v=field(keyFor($k),1500,false);
 if($v!==''&&in_array($k,['Experience years','Expected LPA','Notice days','Vacancies','Max experience']))check(is_numeric($v)&&$v>=0,"Invalid $k");
 if($v!==''&&(str_ends_with($k,'URL')||in_array($k,['GitHub','LinkedIn','Introduction video'])))check(linkSafe($v),"Invalid $k");
 if($v!=='')$data[$k]=$v;
 }return $data;
}
function candidateAllowed($id){
 global $uid,$role;
 $u=account($id);
 if(!$u||$u['role']!=='seeker')return false;
 if($uid==$id||can('People'))return true;
 if($role!=='employer'||!$u['active']||blockedPair($uid,$id))return false;
 return val('SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job=j.id WHERE j.owner=? AND a.seeker=?',$uid,$id)||
 (account($uid)['verified']&&!empty(pref($id)['discover'])&&val("SELECT COUNT(*) FROM history WHERE uid=? AND category='match' AND objectid=? AND created>?", $uid,$id,time()-2592000));
}
function searchable($s){return strtolower(implode(' ',array_map('strval',$s)));}
function sendChat($peer,$text,$file=''){
 global $uid,$me,$role;
 $other=account($peer);
 check(contact($me,$other),'Contact is not permitted.');
 check($text!==''||$file,'Enter a message.');
 check(val('SELECT COUNT(*) FROM messages WHERE sender=? AND created>?',$uid,time()-60)<20,'Message rate limit reached.');
 if($role==='employer'){
 credit($uid,'messages',false);
 if(!val('SELECT COUNT(*) FROM messages WHERE sender=? AND recipient=?',$uid,$peer))credit($uid,'contact');
 }
 run('INSERT INTO messages(sender,recipient,body,filekey,created) VALUES(?,?,?,?,?)',$uid,$peer,$text,$file,time());
 notice($peer,'Message from '.($me['company']?:$me['name']),'p=chat&id='.$uid);
}
function seoHead(){
 global $page,$id;
 if($page==='job'){
  $j=findJob($id);
  if(available($j)){
   $origin=rtrim(defined('HIRE_ORIGIN')?HIRE_ORIGIN:(getenv('HIRE_URL')?:'http://127.0.0.1:8080'),'/');
   $url=$origin.'/jobs/'.$id;
   $title=$j['title'].' at '.$j['company'].' · '.$j['city'].' | HireLane';
   $description=mb_substr(strip_tags($j['details']),0,160);
   echo '<title>'.e($title).'</title><meta name="description" content="'.e($description).'"><link rel="canonical" href="'.e($url).'"><meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($description).'">';
   $data=['@context'=>'https://schema.org','@type'=>'JobPosting','title'=>$j['title'],'description'=>nl2br(e($j['details'])),'url'=>$url,
    'datePosted'=>date(DATE_ATOM,$j['created']),'validThrough'=>$j['deadline'].'T23:59:59+05:30',
    'hiringOrganization'=>['@type'=>'Organization','name'=>$j['company']],
    'employmentType'=>['Full-time'=>'FULL_TIME','Part-time'=>'PART_TIME','Internship'=>'INTERN','Contract'=>'CONTRACTOR'][$j['kind']]??'OTHER'];
   if($j['mode']==='Remote'){
    $data['jobLocationType']='TELECOMMUTE';
    $data['applicantLocationRequirements']=['@type'=>'Country','name'=>'India'];
   }else $data['jobLocation']=['@type'=>'Place','address'=>['@type'=>'PostalAddress','addressLocality'=>$j['city'],'addressCountry'=>'IN']];
   if($j['ceiling'])$data['baseSalary']=['@type'=>'MonetaryAmount','currency'=>'INR','value'=>['@type'=>'QuantitativeValue','minValue'=>$j['pay']*100000,'maxValue'=>$j['ceiling']*100000,'unitText'=>'YEAR']];
   echo '<script type="application/ld+json">'.json_encode($data,JSON_HEX_TAG).'</script>';
   return;
  }
  echo '<meta name="robots" content="noindex">';
 }
 $article=$page==='article'?one('SELECT * FROM articles WHERE slug=? AND published BETWEEN 1 AND ?',getv('slug'),time()):[];
 $m=decode($article['metadata']??'');
 $title=$m['SEO title']??$article['title']??cfg('SEO title','Hirelane · Careers in India');
 $desc=$m['Meta description']??$m['Description']??cfg('Meta description');
 echo '<title>'.e($title).'</title><meta name="description" content="'.e($desc).'"><meta property="og:title" content="'.e($title).'"><meta property="og:description" content="'.e($desc).'">';
 if($article){
 $base=rtrim(defined('HIRE_ORIGIN')?HIRE_ORIGIN:(getenv('HIRE_URL')?:''),'/');
 $url=$m['Canonical URL']??$base.'/blog/'.$article['slug'];
 echo '<link rel="canonical" href="'.e($url).'"><meta property="og:image" content="'.e($base.'/?p=asset&area=article&id='.$article['id']).'">';
 if(!empty($m['Noindex']))echo '<meta name="robots" content="noindex">';
 echo '<script type="application/ld+json">'.json_encode(['@context'=>'https://schema.org','@type'=>'Article','headline'=>$article['title'],'datePublished'=>date(DATE_ATOM,$article['published']),'author'=>['@type'=>'Person','name'=>$m['Author']??'Hirelane']],JSON_HEX_TAG).'</script>';
 }
}
const CONFIG=['Platform name'=>'Hirelane','Contact email'=>'','Support phone'=>'','Hero'=>'','Introduction'=>'','Footer'=>'','SEO title'=>'Hirelane · Careers in India','Meta description'=>'','Job approval'=>'Optional','Company approval'=>'Required','Daily applications'=>'100','Messaging'=>'On','Public pricing'=>'On','Maintenance'=>'Off','Checkout'=>'Off'];
const META=['Description','Category','Tags','Author','SEO title','Meta description','Canonical URL','Noindex','Featured'];
const TICKETSTATES=['Open','In progress','Waiting for user','Resolved','Closed'];
const SUBSTATES=['Active','Trial','Past due','Suspended','Cancelled','Expired'];
function submitSubscription($who,$plan,$state,$expires){
 check((account($who)['role']??'')==='employer'&&one('SELECT id FROM plans WHERE id=?',$plan));
 $old=sub($who);
 if($state!=='Active'||($old['plan']??0)!=$plan||($old['state']??'')!=='Active'){
  run('DELETE FROM cv_terms WHERE uid=?',$who);
 }
 run('DELETE FROM subscriptions WHERE uid=?',$who);
 run('INSERT INTO subscriptions VALUES(?,?,?,?,?)',$who,$plan,$state,$expires,time());
 audit('Subscription changed',$who,['from'=>[$old['plan']??0,$old['state']??''],'to'=>[$plan,$state,$expires]]);
 notice($who,'Subscription · '.$state,'p=billing');
}
function ticketPermit($i){global $uid;$t=one('SELECT * FROM tickets WHERE id=?',$i);check($t&&($t['uid']==$uid||can('Support')));return $t;}
function articlePath($slug){return 'blog/'.rawurlencode($slug);}
require __DIR__.'/integrations.php';
function assignedTo($id){
 global $uid;
 $a=one("SELECT a.*,j.title,j.owner,t.teamrole,u.name,u.skills FROM assignments x JOIN applications a ON a.id=x.app JOIN jobs j ON a.job=j.id JOIN users u ON u.id=a.seeker JOIN team_members t ON t.company=x.company AND t.recruiter=x.recruiter JOIN users e ON e.id=t.company WHERE x.app=? AND x.recruiter=? AND j.owner=x.company AND e.active=1 AND e.verified=1 AND a.stage NOT IN ('Hired','Rejected','Withdrawn')",$id,$uid);
 return $a&&limitFor($a['owner'],'seats')>1?$a:[];
}
function changeStage($a,$task){
 global $uid;
 check($a['stage']!=='Interview','Update or cancel scheduled interviews individually.');
 if($a['stage']===$task)return;
 run('UPDATE applications SET stage=? WHERE id=?',$task,$a['id']);
 run('INSERT INTO events(app,actor,message,created) VALUES(?,?,?,?)',$a['id'],$uid,'Status • '.$task,time());
 notice($a['seeker'],$a['title'].' · '.$task,'p=thread&id='.$a['id']);audit('Stage changed',$a['id'],[$task]);
}
