<?php
// Included inside the application transaction after role and ownership checks.
if($act==='rsvp'){
 role('seeker');
 $reply=choice('reply',['Confirmed','Reschedule requested','Declined']);
 $slot=one('SELECT * FROM interviews WHERE app=?',$target);
 check($a['stage']==='Interview'&&$slot&&$slot['starts']>time()&&$slot['version']==num('version',2147483647),'Interview changed or expired. Refresh and try again.');
 run('UPDATE interviews SET reply=?,version=version+1 WHERE app=?',$reply,$target);
 $body='Interview • '.$reply;
}else{
 role('employer');
 $date=field('starts',16);
 $start=strtotime($date);
 check($start&&date('Y-m-d\TH:i',$start)===$date&&$start>time(),'Select a future date and time in IST.');
 $location=field('location',300);
 check(!val("SELECT count(*) FROM interviews i JOIN applications a ON a.id=i.app JOIN jobs j ON j.id=a.job WHERE j.owner=? AND a.stage='Interview' AND i.app<>? AND i.starts=? AND i.reply<>'Declined'",$uid,$target,$start),'You already have an interview at that time.');
 $version=1+(int)val('SELECT version FROM interviews WHERE app=?',$target);
 run('DELETE FROM interviews WHERE app=?',$target);
 run("INSERT INTO interviews VALUES(?,?,?,'Awaiting reply',?)",$target,$start,$location,$version);
 run("UPDATE applications SET stage='Interview' WHERE id=?",$target);
 $body='Interview scheduled • '.date('d M Y, g:i a',$start).' IST'."\n".$location."\n".field('note',1000,false);
}
