<?php
function field($key,$max=120,$required=true){
 $v=is_string($_POST[$key]??null)?trim($_POST[$key]):'';
 check((!$required||$v!=='')&&strlen($v)<=$max,"Check the $key field (limit $max bytes).");return $v;
}
function choice($key,$options){$v=field($key);check(in_array($v,$options,true),'Invalid selection.');return $v;}
function num($key,$max=1000){$v=field($key);check(preg_match("/^[0-9]+$/D",$v)&&$v<=$max,"Invalid $key.");return (int)$v;}
function uploadCV($old){return uploadPrivate('cv','cv')?:$old;}
try{
 check(hash_equals($token,$_POST['token']??''),'Session expired. Reload and retry.');
 $act=field('act');$target=(int)($_POST['target']??0);
 $next=http_build_query($_GET);$msg='Changes saved.';
 if($act==='logout'){$_SESSION=[];session_regenerate_id(true);go('');}
 if(in_array($act,['recover','confirm']))require __DIR__.'/recovery.php';
 if(in_array($act,['login','register'])){
 role('guest');$email=strtolower(field('email',190));check(filter_var($email,FILTER_VALIDATE_EMAIL),'Invalid email.');
 $p=$_POST['password']??'';check(is_string($p)&&strlen($p)>=8&&strlen($p)<=72,'Use 8 to 72 password characters.');
 $ip=hash('sha256',$_SERVER['REMOTE_ADDR']);
 run('DELETE FROM attempts WHERE since<?',time()-900);
 check((int)val('SELECT hits FROM attempts WHERE addr=?',$ip)<12,'Too many attempts. Retry in 15 minutes.');
 if($act==='login'){
 $u=one('SELECT * FROM users WHERE email=?',$email);
 $mfa=$u?(pref($u['id'])['mfa']??''):'';
 if(!$u||!password_verify($p,$u['pass'])||!$u['active']||(($u['role']==='admin')!==($page==='stafflogin'))||($mfa&&!validOtp($mfa,field('otp',8,false)))){
 audit('Login failed',$u['id']??0,['source'=>substr($ip,0,14)]);
 if(!run('UPDATE attempts SET hits=hits+1 WHERE addr=?',$ip)->rowCount())run('INSERT INTO attempts VALUES(?,1,?)',$ip,time());
 check(false,'Invalid credentials or inactive account.');
 }
 $who=$u['id'];$r=$u['role'];
 }else{
 $r=choice('role',['seeker','employer']);$db->beginTransaction();
 check(!one('SELECT id FROM users WHERE email=?',$email),'Email already registered.');
 run('INSERT INTO users(role,email,pass,name,company,created) VALUES(?,?,?,?,?,?)',$r,$email,password_hash($p,PASSWORD_DEFAULT),field('name'),$r==='employer'?field('company'):'',time());
 $who=insertId();
 if($r==='employer')run("INSERT INTO subscriptions VALUES(?,1,'Active',0,?)",$who,time());
 $db->commit();if($demo||getenv('HIRE_FROM'))challenge(account($who),'verify');
 run('UPDATE revisions SET rev=rev+1');
 }
 session_regenerate_id(true);$_SESSION=['referral'=>$_SESSION['referral']??null,'id'=>$who,'last'=>time(),'auth'=>hash('sha256',val('SELECT pass FROM users WHERE id=?',$who))];
 $uid=$who;audit('Login',$who,['source'=>substr($ip,0,14)]);
 go($r==='admin'?'p=admin':($r==='employer'?'p=manage':($target?'p=job&id='.$target:'p=hub')),'Welcome to Hirelane.');
 }
 check($uid,'Sign in first.');
 $db->beginTransaction();
 run('UPDATE revisions SET rev=rev+1 WHERE id=1');
 if($role==='admin'){
 $gate=['block'=>'Jobs','active'=>'People','verify'=>'Companies','resolve'=>'Reports'][$act]??'';
 if($gate)gate($gate);
 audit($act,$target,['page'=>$page,'tab'=>getv('tab')]);
 }
 switch($act){
 case 'unlockMessage':case 'unlockProfile':case 'unlockApplication':
 role('employer');$app=$act==='unlockApplication';
 $source=$act==='unlockMessage'?sharedDocument($target):cvSource($app,$target);check($source,'CV unavailable.');
 [$student,$file]=$source;
 if(!unlockedCV($uid,$student)){
  credit($uid,'resume');
  run('INSERT INTO cv_unlocks VALUES(?,?,?,?)',$uid,$student,date('Y-m'),time());
  audit('Student CV unlocked',$student,['application'=>$app?$target:0]);
 }
 $db->commit();if($act==='unlockMessage')go('p=asset&area=message&id='.$target);go($app?'p=cv&id='.$target:'p=resumeFile&id='.$student);
 case 'timezone':
 $zone=choice('zone',DateTimeZone::listIdentifiers());
 run('DELETE FROM timezones WHERE uid=?',$uid);run('INSERT INTO timezones VALUES(?,?)',$uid,$zone);break;
 case 'erasure':
 check(in_array($role,['employer','seeker'])&&isset($_POST['confirm']),'Confirm the request first.');
 check(!val("SELECT 1 FROM tickets WHERE uid=? AND subject='Account deletion request' AND state='Open'",$uid),'A request is already open.');
 run("INSERT INTO tickets(uid,category,subject,priority,state,created) VALUES(?,'Privacy','Account deletion request','High','Open',?)",$uid,time());
 $msg='Request sent to support for review. Your account remains active.';$next='p=support';break;
 case 'photo':
 $file=uploadPrivate('photo','image');
 check($file,'Choose a photo.');
 run("INSERT INTO portfolio(uid,section,payload,filekey,created) VALUES(?,'Photo',?,?,?)",$uid,encode(['Caption'=>'Profile photo']),$file,time());
 break;
 case 'contactDetails':
 role('seeker');
 $url=field('website',300,false);check(!$url||linkSafe($url),'Use an http or https link.');
 run('UPDATE users SET name=?,city=?,phone=?,website=? WHERE id=?',field('name'),field('city',100,false),field('phone',30,false),$url,$uid);
 break;
 case 'summaryField':
 role('seeker');
 $key=choice('key',['headline','skills','bio']);
 $limit=['headline'=>150,'skills'=>500,'bio'=>5000];
 run("UPDATE users SET $key=? WHERE id=?",field($key,$limit[$key],false),$uid);
 break;
 case 'profile':
 $company=$role==='employer'?field('company'):'';
 if($company!==$me['company'])run("UPDATE companies SET decision='Pending' WHERE uid=?",$uid);
 $url=field('website',300,false);check(!$url||(filter_var($url,FILTER_VALIDATE_URL)&&preg_match('~^https?://~i',$url)),'Use an http or https link.');
 run('UPDATE users SET name=?,company=?,headline=?,city=?,phone=?,skills=?,bio=?,website=?,cv=?,verified=? WHERE id=?',field('name'),$company,field('headline',150,false),field('city',100,false),field('phone',30,false),field('skills',500,false),field('bio',5000,false),$url,$role==='seeker'?uploadCV($me['cv']):'', $company===$me['company']?$me['verified']:0,$uid);break;
 case 'password':
 check(password_verify($_POST['current'],$me['pass']),'Incorrect current password.');
 $p=$_POST['password'];check(strlen($p)>=8&&strlen($p)<=72,'Use 8 to 72 characters.');
 run('UPDATE users SET pass=? WHERE id=?',password_hash($p,PASSWORD_DEFAULT),$uid);$_SESSION['auth']=hash('sha256',val('SELECT pass FROM users WHERE id=?',$uid));session_regenerate_id(true);break;
 case 'publish':
 role('employer');$old=findJob($target);check(!$target||($old&&$old['owner']==$uid&&!$old['blocked']));
 $date=field('deadline',10);check(strtotime($date)&&date('Y-m-d',strtotime($date))===$date&&$date>=date('Y-m-d'),'Select a valid deadline from today onwards.');
 $unit=isset($_POST['unit'])?choice('unit',PAY_UNITS):PAY_UNITS[0];
 foreach(['pay','ceiling'] as $key){
  $v=field($key,12);
  check(preg_match('/^[0-9]+([.][0-9]{1,2})?$/D',$v)&&$v<=10000000,'Enter a valid pay range.');
  if($unit!==PAY_UNITS[0])check((float)$v===(float)(int)$v,'Enter whole rupees for monthly pay.');
  $annual[$key]=(int)round($v*($unit===PAY_UNITS[0]?100000:12));
 }
 $min=(int)floor($annual['pay']/100000);$max=(int)ceil($annual['ceiling']/100000);
 check($annual['ceiling']>=$annual['pay'],'Maximum salary must be at least the minimum.');
 $state=choice('state',['Draft','Open','Closed','Paused']);
 $data=attrs(JOB);check(substr_count($data['Screening questions']??'',chr(10))<10,'Use up to ten screening questions.');$co=company($uid);$start=strtotime($data['Publish at']??'')?:0;
 if($state==='Open'){
 check(!isset($data['Max experience'])||$data['Max experience']>=num('exp',60),'Maximum experience is below minimum.');
 check($co&&$me['city']&&$me['website']&&$me['bio'],'Complete your profile and company details before publishing.');
 check($me['verified']||cfg('Company approval','Required')==='Optional','Verification pending. Save a draft until your company is approved.');
 check(!val("SELECT count(*) FROM jobs WHERE owner=? AND id<>? AND title=? AND city=? AND state IN ('Open','Pending','Scheduled') AND deadline>=?",$uid,$target,field('title'),field('city'),date('Y-m-d')),'A similar vacancy already exists in this city.');
 if(!$old||!in_array($old['state'],['Pending','Open','Scheduled'])||$old['deadline']<date('Y-m-d')){credit($uid,'active',false);credit($uid,'publish');}
 if(cfg('Job approval','Optional')==='Required')$state='Pending';
 elseif($start>time())$state='Scheduled';
 check($start<=strtotime($date.' 23:59:59'),'Publication must precede expiry.');
 }
 $args=[field('title'),field('city',100),choice('mode',$modes),choice('kind',$kinds),num('exp',60),$min,$max,field('skills',500),field('details',12000),$state,$date];
 if($target)run('UPDATE jobs SET title=?,city=?,mode=?,kind=?,exp=?,pay=?,ceiling=?,skills=?,details=?,state=?,deadline=? WHERE id=?',...array_merge($args,[$target]));
 else{run('INSERT INTO jobs(title,city,mode,kind,exp,pay,ceiling,skills,details,state,deadline,owner,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',...array_merge($args,[$uid,time()]));$target=insertId();}
 run('DELETE FROM job_pay WHERE job=?',$target);
 run('INSERT INTO job_pay VALUES(?,?,?,?)',$target,$annual['pay'],$annual['ceiling'],$unit);
 $before=one('SELECT * FROM jobinfo WHERE job=?',$target);
 $feature=(int)isset($_POST['featured']);
 if($feature&&empty($before['featured']))credit($uid,'featured');
 run('DELETE FROM jobinfo WHERE job=?',$target);
 run('INSERT INTO jobinfo VALUES(?,?,?,?)',$target,$feature,$before['sponsored']??0,encode($data));
 $j=findJob($target);
 if(available($j)&&!available($old)){
 openingAlerts($target);
 }
 $next='p=manage';$msg='Listing saved as '.$state.'.';break;
 case 'close':
 role('employer');run("UPDATE jobs SET state='Closed' WHERE id=? AND owner=?",$target,$uid);break;
 case 'save':
 role('seeker');
 if(!run('DELETE FROM saved WHERE uid=? AND job=?',$uid,$target)->rowCount()){
 check(available(findJob($target)),'Listing unavailable.');run('INSERT INTO saved VALUES(?,?)',$uid,$target);$msg='Job saved.';}else $msg='Bookmark removed.';break;
 case 'alert':
 role('seeker');$q=field('keyword',120,false);$city=field('city',100,false);
 $terms=searchTerms(['q'=>$q,'city'=>$city]+decode(field('filters',3000,false)));
 $json=encode($terms);
 check(!val('SELECT 1 FROM saved_searches WHERE uid=? AND filters=?',$uid,$json),'You already follow this search.');
 run('INSERT INTO saved_searches(uid,filters) VALUES(?,?)',$uid,$json);$msg='Job alert created.';break;
 case 'removeSearch':role('seeker');run('DELETE FROM saved_searches WHERE id=? AND uid=?',$target,$uid);break;
 case 'followCompany':
 role('seeker');$company=account($target);
 check($company&&$company['active']&&$company['role']==='employer');
 if(!run('DELETE FROM follows WHERE uid=? AND company=?',$uid,$target)->rowCount())run('INSERT INTO follows VALUES(?,?)',$uid,$target);
 break;
 case 'unfollow':role('seeker');run('DELETE FROM alerts WHERE uid=? AND id=?',$uid,$target);break;
 case 'referral':
 role('seeker');check(available(findJob($target)));
 if(!val('SELECT 1 FROM referrals WHERE uid=? AND job=?',$uid,$target))run('INSERT INTO referrals VALUES(?,?,?)',bin2hex(random_bytes(16)),$uid,$target);
 $msg='Referral link ready.';break;
 case 'apply':
 role('seeker');$j=findJob($target);check(available($j),'This job is closed.');
 check(!one('SELECT id FROM applications WHERE seeker=? AND job=?',$uid,$target),'Already applied.');
 $limit=(int)cfg('Daily applications','100');check(val('SELECT count(*) FROM applications WHERE seeker=? AND created>=?',$uid,strtotime('today'))<$limit,'Daily application limit reached.');
 $answers=[];
 foreach(screening($target) as $n=>$question)$answers[]=[$question,field('answer'.$n,1500)];
 $cv=uploadCV($me['cv']);check($cv||$me['skills'],'Add skills to your profile or upload a résumé.');
 run("INSERT INTO applications(job,seeker,letter,cv,stage,created) VALUES(?,?,?,?,'Applied',?)",$target,$uid,field('letter',3000,false),$cv,time());
 $aid=insertId();
 if(($_SESSION['referral'][0]??0)==$target){
  $code=$_SESSION['referral'][1];
  if(val('SELECT 1 FROM referrals WHERE code=? AND job=? AND uid<>?',$code,$target,$uid))run('INSERT INTO referred_apps VALUES(?,?)',$aid,$code);
 }
 if($answers)run('INSERT INTO screening_answers VALUES(?,?)',$aid,encode($answers));
 run("UPDATE invitations SET state='Applied' WHERE candidate=? AND job=?",$uid,$target);
 notice($uid,'Application received · '.$j['title'],'p=thread&id='.$aid);run('INSERT INTO events(app,actor,message,created) VALUES(?,?,?,?)',$aid,$uid,'Applied',time());
 $next='p=thread&id='.$aid;notice($j['owner'],$me['name'].' applied for '.$j['title'],$next);$msg='Application submitted.';break;
 case 'hiringTask':case 'taskResponse':
 $a=application($target);$kind=choice('kind',['Assessment','Offer']);
 check($a&&$a['stage']===$kind,'This stage has changed.');
 if($act==='hiringTask'){
  role('employer');
  check(!val('SELECT 1 FROM hiring_tasks WHERE app=? AND kind=?',$target,$kind),'Already shared.');
  run('INSERT INTO hiring_tasks(app,kind,prompt,created) VALUES(?,?,?,?)',$target,$kind,field('prompt',10000),time());
  $peer=$a['seeker'];$body=$kind.' shared';
 }else{
  role('seeker');
  $reply=$kind==='Offer'?choice('response',['Request clarification','Interested','Declined']):field('response',10000);
  check(run('UPDATE hiring_tasks SET response=? WHERE app=? AND kind=? AND response IS NULL',$reply,$target,$kind)->rowCount(),'Response unavailable.');
  $peer=$a['owner'];$body=$kind.' response submitted';
 }
 run('INSERT INTO events(app,actor,message,created) VALUES(?,?,?,?)',$target,$uid,$body,time());
 notice($peer,$body.' · '.$a['title'],'p=thread&id='.$target);break;
 case 'scorecard':
 role('employer');check(application($target));$scores=[];
 foreach(['Skills','Experience','Communication'] as $key)$scores[]=$key.' '.choice($key,['1','2','3','4','5']).'/5';
 run('INSERT INTO reviewer_notes(app,author,body,created) VALUES(?,?,?,?)',$target,$uid,implode(' · ',$scores).chr(10).field('feedback',1000),time());
 $msg='Private scorecard saved.';break;
 case 'boardMove':
 role('employer');$a=application($target);
 check($a&&$a['stage']===field('from')&&!in_array($a['stage'],['Interview','Hired','Rejected','Withdrawn']),'Reopen this application to check its status.');
 $stage=choice('stage',['Viewed','In review','Shortlisted','Assessment','Selected','Offer']);
 check($stage!==$a['stage'],'Choose a different stage.');
 run('UPDATE applications SET stage=? WHERE id=?',$stage,$target);
 run('INSERT INTO events(app,actor,message,created) VALUES(?,?,?,?)',$target,$uid,'Status • '.$stage,time());
 notice($a['seeker'],$a['title'].' · '.$stage,'p=thread&id='.$target);break;
 case 'private_note':
 role('employer');check(application($target));
 run('INSERT INTO reviewer_notes(app,author,body,created) VALUES(?,?,?,?)',$target,$uid,field('body',1500),time());$msg='Private note saved.';break;
 case 'rsvp':case 'stage':case 'message':
 $a=application($target);check($a);check(!in_array($a['stage'],['Withdrawn','Rejected','Hired']),'Application closed.');
 if($act==='rsvp'||($act==='stage'&&field('stage')==='Interview')){
 require __DIR__.'/interview.php';
 }elseif($act==='stage'){
 $stage=choice('stage',$role==='seeker'?['Withdrawn']:array_slice($stages,1,-1));
 check($stage!==$a['stage'],'Choose a new status.');
 $note=field('note',1000,false);
 run('UPDATE applications SET stage=? WHERE id=?',$stage,$target);
 $body='Status • '.$stage.($note?"\n".$note:'');
 }else{
 $peer=$role==='seeker'?$a['owner']:$a['seeker'];
 sendChat($peer,field('message',2000));$body='Message • '.field('message',2000);
 }
 run('INSERT INTO events(app,actor,message,created) VALUES(?,?,?,?)',$target,$uid,$body,time());
 notice($role==='seeker'?$a['owner']:$a['seeker'],$a['title'].' • '.$body,'p=thread&id='.$target);break;
 case 'read':run('UPDATE notices SET seen=1 WHERE uid=?',$uid);break;
 case 'report':role('seeker');check(available(findJob($target)));run('INSERT INTO reports(uid,job,reason,created) VALUES(?,?,?,?)',$uid,$target,field('reason',1000),time());$msg='Report sent to admin.';break;
 case 'resolve':role('admin');run('UPDATE reports SET resolved=1 WHERE id=?',$target);break;
 case 'block':role('admin');run('UPDATE jobs SET blocked=1-blocked WHERE id=?',$target);break;
 case 'active':role('admin');run("UPDATE users SET active=1-active WHERE id=? AND role<>'admin'",$target);break;
 
 default:require __DIR__.'/mutations.php';
 }
 $db->commit();if(isset($checkoutUrl)){$_SESSION['checkoutUrl']=$checkoutUrl;go('p=billing','Checkout prepared. Continue to your payment provider.');}go($next,$msg);
}catch(Throwable $ex){
 if($db->inTransaction())$db->rollBack();
 if(isset($uploaded)&&is_file($uploaded))unlink($uploaded);
 if(!$ex instanceof DomainException)error_log((string)$ex);
 $_SESSION['error']=$ex instanceof DomainException?$ex->getMessage():'Unable to save. Check the fields and retry.';
 go(http_build_query($_GET));
}
