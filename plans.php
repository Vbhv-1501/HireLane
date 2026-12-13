<?php
const RULES=['active'=>'Active listings','publish'=>'Publications / month','search'=>'Talent searches / month','invite'=>'Invitations / month','resume'=>'CV views / month','contact'=>'New contacts / month','seats'=>'Recruiter seats','featured'=>'Featured jobs / month','messages'=>'Messaging (1 enabled)','analytics'=>'Analytics (1 enabled)','trial'=>'Trial days'];
function sub($i){
 $s=one('SELECT s.*,p.name,p.rules FROM subscriptions s JOIN plans p ON p.id=s.plan WHERE s.uid=?',$i);
 if(!$s)return [];
 if($s['expires']&&$s['expires']<=time())$s['state']='Expired';
 return $s;
}
function limitFor($i,$key){
 $s=sub($i);$rules=decode($s['rules']??'');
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
