<?php
const RULES=['active'=>'Active listings','publish'=>'Publications / month','search'=>'Talent searches / month','invite'=>'Invitations / month','resume'=>'Student CV unlocks / month','contact'=>'New contacts / month','seats'=>'Recruiter seats','featured'=>'Featured jobs / month','messages'=>'Messaging (1 enabled)','analytics'=>'Analytics (1 enabled)','trial'=>'Trial days'];
function sub($i){
 $s=one('SELECT s.*,p.name,p.rules FROM subscriptions s JOIN plans p ON p.id=s.plan WHERE s.uid=?',$i);
 if(!$s)return [];
 if($s['expires']&&$s['expires']<=time())$s['state']='Expired';
 return $s;
}
function limitFor($i,$key){
 $s=sub($i);$rules=decode($s['rules']??'');
 if($key==='resume'&&!paidCVPlan($s))return 0;
 if(!$s||!in_array($s['state'],['Active','Trial']))return 0;
 return (int)($rules[$key]??0);
}
function used($i,$key){
 if($key==='active')return (int)val("SELECT COUNT(*) FROM jobs WHERE owner=? AND state IN ('Open','Pending','Scheduled') AND deadline>=?",$i,date('Y-m-d'));
 return (int)val('SELECT COUNT(*) FROM usage_log WHERE uid=? AND feature=? AND created>=?',$i,$key,strtotime(date('Y-m-01')));
}
function credit($i,$key,$charge=true){
 check(used($i,$key)<limitFor($i,$key),RULES[$key].' limit reached. Open Billing to upgrade.');
 if($charge&&$key!=='active')run('INSERT INTO usage_log(uid,feature,created) VALUES(?,?,?)',$i,$key,time());
}

function paidCVPlan($s){
 if(!$s||$s['state']!=='Active'||$s['expires']<=time()||$s['plan']==1)return false;
 return (bool)val("SELECT 1 FROM cv_terms t JOIN payments p ON p.id=t.payment
 WHERE t.uid=? AND p.uid=t.uid AND p.plan=? AND p.state='Paid' AND p.amount>0 AND t.ends>?",
 $s['uid'],$s['plan'],time());
}
function activatePayment($t){
 $s=sub($t['uid']);
 $start=$s&&$s['plan']==$t['plan']&&paidCVPlan($s)?min($s['expires'],val('SELECT ends FROM cv_terms WHERE uid=?',$t['uid'])):time();
 $end=strtotime($t['cycle']==='annual'?'+1 year':'+1 month',$start);
 submitSubscription($t['uid'],$t['plan'],'Active',$end);
 run('DELETE FROM cv_terms WHERE uid=?',$t['uid']);
 run('INSERT INTO cv_terms(uid,payment,ends) VALUES(?,?,?)',$t['uid'],$t['id'],$end);
}
function unlockedCV($who,$student){
 return limitFor($who,'resume')>0 && val('SELECT 1 FROM cv_unlocks WHERE employer=? AND student=? AND period=?',$who,$student,date('Y-m'));
}
function cvButton($student,$app=0,$message=0){
 global $uid;
 if(unlockedCV($uid,$student)){
  linkTo($message?'p=asset&area=message&id='.$message:($app?'p=cv&id='.$app:'p=resumeFile&id='.$student),'Download CV');
 }elseif(limitFor($uid,'resume')>used($uid,'resume')){
  action($message?'unlockMessage':($app?'unlockApplication':'unlockProfile'),$message?:($app?:$student),'Unlock CV · 1 credit','primary');
 }else linkTo('p=pricing',limitFor($uid,'resume')?'Upgrade for more CVs':'Subscribe to unlock CVs','primary');
}
function sharedDocument($id){
 global $uid,$me;
 $m=one('SELECT sender,filekey FROM messages WHERE id=? AND recipient=?',$id,$uid);
 if(!$m||!contact($me,account($m['sender']))||!preg_match('/^[a-f0-9]{40,48}[.](pdf|docx?)$/D',$m['filekey'])||!is_file(__DIR__.'/storage/'.$m['filekey']))return [];
 return [$m['sender'],$m['filekey']];
}
function cvSource($app,$id){
 global $uid;
 if($app){
  $a=application($id);
  if(!$a||$a['owner']!=$uid||$a['stage']==='Withdrawn')return [];
  $student=$a['seeker'];
 }else $student=$id;
 if(!candidateAllowed($student)||(!$app&&(!account($uid)['verified']||empty(pref($student)['sharecv']))))return [];
 $file=$app?$a['cv']:account($student)['cv'];
 if(!preg_match('/^[a-f0-9]{40,48}[.](pdf|docx?)$/D',$file??'')||!is_file(__DIR__.'/storage/'.$file))return [];
 return [$student,$file];
}
