<?php
try{
 check(googleAvailable()&&!$uid);
 $callback=rtrim(getenv('HIRE_URL'),'/').'/?p=google';
 if(!getv('code')&&!getv('error')){
 $state=bin2hex(random_bytes(32));$_SESSION['oauth']=[$state,time()];
 $params=['client_id'=>getenv('GOOGLE_CLIENT_ID'),'redirect_uri'=>$callback,'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account'];
 header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params));exit;
 }
 [$state,$at]=$_SESSION['oauth']??['',0];unset($_SESSION['oauth']);
 check($at>time()-600&&hash_equals($state,getv('state')));
 $tokenInfo=apiCall('https://oauth2.googleapis.com/token',['code'=>getv('code'),'client_id'=>getenv('GOOGLE_CLIENT_ID'),'client_secret'=>getenv('GOOGLE_CLIENT_SECRET'),'redirect_uri'=>$callback,'grant_type'=>'authorization_code']);
 $info=apiCall('https://openidconnect.googleapis.com/v1/userinfo',null,['Authorization: Bearer '.$tokenInfo['access_token']]);
 check(!empty($info['email_verified'])&&!empty($info['sub']));
 $u=one('SELECT * FROM users WHERE email=? AND active=1',strtolower($info['email']));
 check($u&&$u['role']!=='admin','Sign up with this address before using Google.');
 $pr=pref($u['id']);check(empty($pr['mfa']),'Use password and authenticator sign-in for this account.');
 check(!empty($pr['confirmed']),'Verify your email in Security before enabling Google sign-in.');
 $subject=val('SELECT subject FROM identities WHERE uid=?',$u['id']);
 if(!$subject)run('INSERT INTO identities(uid,subject) VALUES(?,?)',$u['id'],$info['sub']);
 else check(hash_equals($subject,$info['sub']));
 $uid=$u['id'];session_regenerate_id(true);$_SESSION=['id'=>$uid,'last'=>time(),'auth'=>hash('sha256',$u['pass'])];audit('Google login',$uid);
 go($u['role']==='seeker'?'p=hub':'p=manage');
}catch(Throwable $ex){$_SESSION['error']=$ex instanceof DomainException?$ex->getMessage():'Google login unavailable.';go('p=login');}
