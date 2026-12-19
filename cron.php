<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/db.php';require __DIR__.'/core.php';
upgradeMarketplace();
function remind($user,$text,$link){
 if(!val("SELECT COUNT(*) FROM notices WHERE uid=? AND link=? AND message=?",$user,$link,$text))run('INSERT INTO notices(uid,message,link,created) VALUES(?,?,?,?)',$user,$text,$link,time());
}
$db->beginTransaction();run('UPDATE revisions SET rev=rev WHERE id=1');$changes=false;
foreach(rows("SELECT j.*,i.attributes FROM jobs j JOIN jobinfo i ON i.job=j.id WHERE j.state='Scheduled' AND j.blocked=0 AND j.deadline>=?",date('Y-m-d')) as $j){
 $at=strtotime(decode($j['attributes'])['Publish at']??'');
 if($at&&$at<=time()&&(account($j['owner'])['verified']||cfg('Company approval','Required')==='Optional')){
 run("UPDATE jobs SET state='Open',created=? WHERE id=?",time(),$j['id']);openingAlerts($j['id']);$changes=true;
 }}
foreach(rows("SELECT id,owner,title,deadline FROM jobs WHERE state='Open' AND deadline=?",date('Y-m-d',strtotime('+1 day'))) as $j)remind($j['owner'],'Expires tomorrow · '.$j['title'].' · '.$j['deadline'],'p=job&id='.$j['id']);
foreach(rows("SELECT i.*,a.seeker,j.owner,j.title FROM interviews i JOIN applications a ON a.id=i.app JOIN jobs j ON j.id=a.job WHERE a.stage='Interview' AND i.reply<>'Declined' AND starts BETWEEN ? AND ?",time(),time()+86400) as $i)foreach([$i['owner'],$i['seeker']] as $user)remind($user,'Interview reminder · '.$i['title'].' · '.date('d M H:i',$i['starts']).' IST','p=thread&id='.$i['app']);
foreach(rows("SELECT s.uid,j.title,j.id FROM saved s JOIN jobs j ON j.id=s.job WHERE j.state='Open' AND j.blocked=0 AND j.deadline=? AND NOT EXISTS(SELECT 1 FROM applications a WHERE a.job=j.id AND a.seeker=s.uid)",date('Y-m-d',strtotime('+1 day'))) as $j)
 remind($j['uid'],'Apply by tomorrow · '.$j['title'],'p=job&id='.$j['id']);
foreach(rows("SELECT uid,expires FROM subscriptions WHERE state='Active' AND expires BETWEEN ? AND ?",time(),time()+259200) as $s)
 remind($s['uid'],'Subscription ends '.date('d M Y',$s['expires']),'p=billing');
run("UPDATE subscriptions SET state='Expired' WHERE state IN ('Active','Trial') AND expires>0 AND expires<=?",time());
if($changes)run('UPDATE revisions SET rev=rev+1');
$db->commit();
