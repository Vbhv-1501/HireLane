<?php
if(!$uid||!contact($me,account($id))){http_response_code(403);exit;}
if($page==='typing'){
 if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($token,$_POST['token']??'')){http_response_code(403);exit;}
 run('DELETE FROM presence WHERE uid=?',$uid);run('INSERT INTO presence VALUES(?,?,?)',$uid,$id,time());exit;
}
session_write_close();
header('Content-Type: text/event-stream');header('Cache-Control: no-cache, no-transform');header('X-Accel-Buffering: no');
while(ob_get_level())ob_end_flush();
$last='';$end=microtime(true)+(PHP_SAPI==='cli-server'?0:20);
echo "retry: 1100\n\n";
do{
 if(connection_aborted()||!contact(account($uid),account($id)))break;
 run('UPDATE messages SET seen=? WHERE recipient=? AND sender=? AND seen IS NULL',time(),$uid,$id);
 $data=rows("SELECT id,sender,body,created,seen,CASE WHEN filekey='' THEN 0 ELSE 1 END AS attachment FROM messages WHERE (sender=? AND recipient=?) OR (sender=? AND recipient=?) ORDER BY id DESC LIMIT 150",$uid,$id,$id,$uid);
 $json=encode(['uid'=>$uid,'messages'=>array_reverse($data),'typing'=>(bool)val('SELECT count(*) FROM presence WHERE uid=? AND peer=? AND typing>?',$id,$uid,time()-4)]);
 if($json!==$last){echo "data: $json\n\n";flush();$last=$json;}
 if(PHP_SAPI==='cli-server')break;
 usleep(750000);
}while(microtime(true)<$end);
exit;
