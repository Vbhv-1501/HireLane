<?php
if($act==='recover'){
 $email=strtolower(field('email',190));
 $ip=hash('sha256',$_SERVER['REMOTE_ADDR'].'reset');
 run('DELETE FROM attempts WHERE since<?',time()-900);
 check(val('SELECT hits FROM attempts WHERE addr=?',$ip)<5,'Try again later.');
 if(!run('UPDATE attempts SET hits=hits+1 WHERE addr=?',$ip)->rowCount())run('INSERT INTO attempts VALUES(?,1,?)',$ip,time());
 $user=one('SELECT id,email FROM users WHERE email=? AND active=1',$email);
 if($user)challenge($user,'reset');
 go('p=recover','If the email is registered and mail is configured, a link will arrive shortly.');
}
$hash=hash('sha256',getv('code'));
$db->beginTransaction();
$c=one('SELECT * FROM challenges WHERE digest=? AND expires>?',$hash,time());
check($c&&run('DELETE FROM challenges WHERE digest=?',$hash)->rowCount(),'Invalid or expired link.');
if($c['purpose']==='reset'){
 $p=field('password',72);check(strlen($p)>=12,'At least 12 characters.');
 run('UPDATE users SET pass=? WHERE id=?',password_hash($p,PASSWORD_DEFAULT),$c['uid']);
}else{
 ensurePrefs($c['uid']);run('UPDATE preferences SET confirmed=1 WHERE uid=?',$c['uid']);
}
$db->commit();go($uid?'p=profile':'p=login','Account updated.');
