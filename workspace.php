<?php
switch($page){
case 'team':require __DIR__.'/team.php';break;
case 'tools':require __DIR__.'/tools-view.php';break;
case 'recover':
 echo '<h2>Recover your account</h2>';form('recover',0,'card stack');input('Account email','email','','email');btn('Send recovery link');echo '</form>';break;
case 'confirm':
 $c=one('SELECT * FROM challenges WHERE digest=? AND expires>?',hash('sha256',getv('code')),time());check($c,'Invalid or expired link.');form('confirm',0,'card stack');if($c['purpose']==='reset')input('New password (12+ characters)','password','','password');btn('Confirm');echo '</form>';break;
case 'security':
 $prefs=pref($uid);echo '<h1>Account security</h1><section class="card stack"><h3>'.e($me['email']).'</h3>';
 if(smsAvailable()&&$role!=='admin'){
 if($me['phone']&&val('SELECT phone FROM phones WHERE uid=?',$uid)===$me['phone'])echo '<p>Verified mobile</p>';
 else{action('phone',0,'Send verification SMS');form('phone');input('SMS code','otp');btn('Verify mobile');echo '</form>';}
 }
 if(empty($prefs['confirmed']))action('verifyEmail',0,'Verify email');else echo 'Email verified';
 echo '</section>';
 form('timezone',0,'card stack');selectBox('Display time zone','zone',DateTimeZone::listIdentifiers(),val('SELECT zone FROM timezones WHERE uid=?',$uid)?:'Asia/Kolkata');
 echo '<small>Interview scheduling and monthly credit resets use India time.</small>';btn('Save time zone');echo '</form>';
 if($role!=='admin'){
 echo '<section class="card stack"><h3>Your data</h3>';linkTo('p=export&personal=1','Download my data');
 form('erasure');flag('confirm','Request a review of my account for deletion');btn('Submit deletion request','outline');echo '</form></section>';
 }
 form('mfa',0,'card stack');echo '<h3>Authenticator app</h3>';
 if(empty($prefs['mfa'])){$_SESSION['setup']??=generateSecret();echo '<p>Add this secret manually in an authenticator app. Choose time-based, SHA1, 6 digits and a 30 second period.</p><code>'.e($_SESSION['setup']).'</code>';}
 input('Password','current','','password');input('Current authenticator code','otp');btn(empty($prefs['mfa'])?'Enable two-step login':'Disable two-step login');echo '</form><h3>Login history</h3>';
 foreach(rows("SELECT * FROM audit WHERE subject=? AND event IN ('Login','Login failed') ORDER BY id DESC LIMIT 15",(string)$uid) as $r)echo '<div class="card">'.stamp($r['created']).' · '.e($r['event']).'</div>';break;
default:require __DIR__.'/market.php';
}
