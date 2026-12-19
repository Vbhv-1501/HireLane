<?php
switch($act){
case 'importResume':
 role('seeker');$website=field('website',300,false);check(!$website||linkSafe($website),'Check the website URL.');
 run('UPDATE users SET phone=?,skills=?,headline=?,website=? WHERE id=?',field('phone',30,false)?:$me['phone'],field('skills',500,false)?:$me['skills'],field('headline',150,false)?:$me['headline'],$website?:$me['website'],$uid);
 break;
case 'extract':
 role('seeker');
 $file=val("SELECT filekey FROM portfolio WHERE uid=? AND id=? AND section='Resume'",$uid,$target);
 check($file,'Résumé unavailable.');
 $path=__DIR__.'/storage/'.$file;
 if(str_ends_with($file,'.docx')&&class_exists('ZipArchive')){
 $z=new ZipArchive();check($z->open($path)===true,'Invalid DOCX.');
 $text=$z->getFromName('word/document.xml',2000000);$z->close();$text=html_entity_decode(strip_tags(str_replace('</w:p>',"\n",$text)));
 }elseif(str_ends_with($file,'.pdf')&&is_file(__DIR__.'/vendor/autoload.php')){
 require_once __DIR__.'/vendor/autoload.php';check(class_exists('Smalot\PdfParser\Parser'),'PDF parser unavailable.');
 $text=(new Smalot\PdfParser\Parser())->parseFile($path)->getText();
 }else check(false,'DOCX needs PHP Zip. PDF extraction requires smalot/pdfparser.');
 check(trim($text)!=='','No machine-readable text found.');
 $_SESSION['extract']=substr($text,0,8000);break;
case 'member':case 'removeMember':case 'bulk':case 'reviewAssigned':require __DIR__.'/team-actions.php';break;
case 'phone':
 check(in_array($role,['employer','seeker']));
 $code=field('otp',10,false);
 check(val("SELECT COUNT(*) FROM history WHERE category='sms' AND uid=? AND created>?", $uid,time()-3600)<8,'Hourly SMS limit reached.');
 logview('sms',0);verifyPhone($me,$code);
 if($code){run('DELETE FROM phones WHERE uid=?',$uid);run('INSERT INTO phones VALUES(?,?)',$uid,$me['phone']);}
 $msg=$code?'Mobile verified.':'Code sent.';break;
case 'assist':
 check(isset($_POST['consent'])&&in_array($role,['seeker','employer']),'Consent is required.');
 check(val("SELECT count(*) FROM history WHERE category='ai' AND uid=? AND created>?",$uid,time()-86400)<5,'Daily request limit reached.');
 logview('ai',0);$_SESSION['draft']=assist(choice('kind',$role==='seeker'?['Professional summary','Interview practice questions']:['Job description']),field('context',2000));break;
case 'cancelInterview':
 role('employer');$a=application($target);check($a&&$a['stage']==='Interview');
 run("UPDATE applications SET stage='In review' WHERE id=?",$target);
 run("INSERT INTO events(app,actor,message,created) VALUES(?,?,'Interview cancelled · In review',?)",$target,$uid,time());
 notice($a['seeker'],'Interview cancelled · '.$a['title'],'p=thread&id='.$target);break;
case 'feedback':
 role('employer');check(application($target));run('INSERT INTO feedback(app,reviewer,body,created) VALUES(?,?,?,?)',$target,$uid,field('feedback',2000),time());break;
case 'verifyEmail':check(challenge($me,'verify'),'Configure outgoing email first.');$msg='Verification link sent.';break;
case 'mfa':
 check(password_verify($_POST['current'],$me['pass']),'Check your password.');
 ensurePrefs($uid);$old=pref($uid)['mfa'];$secret=$old?:($_SESSION['setup']??'');
 check($secret&&validOtp($secret,field('otp',6)),'Incorrect code.');
 run('UPDATE preferences SET mfa=? WHERE uid=?',$old?null:$secret,$uid);unset($_SESSION['setup']);audit('MFA changed',$uid);break;
default:require __DIR__.'/market-actions.php';
}
