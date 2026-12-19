<?php
function cvInput(){input('Résumé • PDF, DOC or DOCX up to 2 MB','cv','','file','accept=".pdf,.doc,.docx"');}
function linkTo($url,$label,$class='outline'){echo '<a class="'.$class.'" href="?'.e($url).'">'.$label.'</a>';}
function titleRow($label,$url,$cta){echo '<div class="row"><h2>'.$label.'</h2>';linkTo($url,$cta);echo '</div>';}
function metric($label,$num){echo '<section class="card"><small>'.$label.'</small><h2>'.$num.'</h2></section>';}
switch($page){
case 'document':
 role('employer');$doc=sharedDocument($id);check($doc,'Document unavailable.');
 echo '<section class="card stack"><h2>Shared student document</h2><p>One unlock includes documents from this student for the rest of this month while subscribed.</p>';
 cvButton($doc[0],0,$id);linkTo('p=chat&id='.$doc[0],'Return to conversation');echo '</section>';break;
case 'stafflogin':
 check(!$uid);echo '<section class="card auth stack"><small>HIRELANE / STAFF</small><h2>Admin sign in</h2>';form('login');input('Work email','email','','email');input('Password','password','','password');input('Authenticator code (if enabled)','otp','','text','autocomplete="one-time-code"');btn('Sign in securely');echo '</form><a href="?p=recover">Forgot password?</a></section>';break;
case 'login':case 'register':
 if($uid){blank("Already signed in.");break;}
 $register=$page==='register';$employer=getv('r')==='employer';
 echo '<section class="card auth stack"><h2>'.($register?($employer?'Start hiring':'Create your profile'):'Welcome back').'</h2>';
 if($register)echo '<div class="actions"><a class="'.(!$employer?'primary':'outline').'" href="?p=register&id='.$id.'">Job seeker</a><a class="'.($employer?'primary':'outline').'" href="?p=register&r=employer">Employer</a></div>';
 form($page,$id);
 if($register){
 echo '<input type="hidden" name="role" value="'.($employer?'employer':'seeker').'">';
 input('Full name','name');if($employer)input('Company name','company');
 }
 input('Email','email','','email');input('Password','password','','password','required minlength="8" maxlength="72"');
 if(!$register){input('Authenticator code (if enabled)','otp','','text','');echo '<a href="?p=recover">Forgot password?</a>';}btn($register?'Create account':'Log in');echo '</form>';
 linkTo('p='.($register?'login':'register').'&id='.$id,$register?'Already registered? Log in':'New to Hirelane? Sign up','');
 if(googleAvailable()&&!$register)linkTo('p=google','Continue with Google');
 if($demo&&!$register)echo '<div class="hint">Local demo · password <strong>Demo@12345</strong><br>seeker@example.test<br>employer@example.test</div>';
 echo '</section>';break;
case 'companies':
 echo '<h1>Companies hiring</h1><div class="tiles">';
 foreach($companies as $c){
 echo '<section class="card stack">'.logo($c['id']).'<h3>'.brand($c).'</h3><div>'.e($c['bio']).'</div>';external($c['website']);linkTo('p=company&id='.$c['id'],!empty($c['sample'])?'View sample role':$c['total'].' open roles');echo '</section>';
 }echo '</div>';if(!$companies)blank('No companies with open roles yet.');break;
case 'job':
 if(isset($samples[$id])){
  $j=$samples[$id];
  echo '<a href="jobs">← All jobs</a>';
  simpleJob($j);linkTo('p=company&id='.$id,'View sample company');
  echo '<section class="card stack"><h3>About the role</h3><p>'.e($j['details']).'</p><div class="hint">This example shows how a listing looks. Applications are closed.</div></section>';
  break;
 }
 $j=findJob($id);check($j&&(available($j)||can('Jobs')||$j['owner']==$uid||isset($applied[$id])),'This job is no longer available.');
 echo '<a href="?">← All jobs</a><section class="card stack"><div class="identity">'.logo($j['owner']).'<div><h2>'.e($j['title']).'</h2>'.brand($j).'</div></div>';
 info($j);echo '<div>'.e($j['kind']).' · Posted '.age($j['created']).' · Apply by '.e($j['deadline']).'</div><h3>About the role</h3><div class="pre">'.e($j['details']).'</div><h3>About '.brand($j).'</h3><div class="pre">'.e($j['bio']).'</div>';external($j['website']);echo '</section>';
 logview('job',$id,$j['title']);linkTo('p=company&id='.$j['owner'],'View company profile');
 $extra=decode(val('SELECT attributes FROM jobinfo WHERE job=?',$id));if($extra){echo '<section class="card">';recordView($extra);echo '</section>';}
 $related=rows('SELECT j.id,j.title,u.company'.$open.' AND j.id<>? AND (j.city=? OR j.mode=?) ORDER BY j.created DESC LIMIT 3',$id,$j['city'],$j['mode']);
 if($related){echo '<details class="card"><summary>Similar openings</summary><div class="stack">';foreach($related as $other)linkTo('p=job&id='.$other['id'],e($other['title'].' · '.$other['company']),'');echo '</div></details>';}
 if(!$uid){linkTo('p=login&id='.$id,'Log in to apply','primary');break;}
 if($role==='seeker'){
 if(isset($applied[$id]))linkTo('p=thread&id='.$applied[$id],'Track application','primary');
 elseif(available($j)){
 echo '<section class="card stack"><div class="row"><h2>Apply now</h2>';action('save',$id,in_array($id,$bookmarks)?'Unsave':'Save job');echo '</div>';
 echo '<div>'.e($me['name']).' · '.e($me['email']).' · <a href="?p=profile">Edit profile</a></div><small>This employer can see your profile. A paid CV unlock also shares your email and phone. '.($me['cv']?'Your saved résumé will be used unless you choose another PDF.':'Include a résumé or add skills to your profile.').'</small>';
 $questions=screening($id);
 if(!$questions&&$me['cv'])action('apply',$id,'Apply with saved CV');
 form('apply',$id);
 foreach($questions as $n=>$question)area($question,'answer'.$n,'','required');
 area('Cover note','letter');cvInput();btn('Submit application');echo '</form></section>';
 }
 if(available($j)){
 $code=val('SELECT code FROM referrals WHERE uid=? AND job=?',$uid,$id);
 if($code){
  $origin=rtrim(defined('HIRE_ORIGIN')?HIRE_ORIGIN:(getenv('HIRE_URL')?:'http://127.0.0.1:8080'),'/');
  echo '<div class="card stack">';input('Your referral link','referral',$origin.'/jobs/'.$id.'?ref='.$code,'text','readonly');
  echo '<small>'.val('SELECT COUNT(*) FROM referred_apps WHERE code=?',$code).' referred applications</small></div>';
 }else action('referral',$id,'Create referral link');
 }
 if(available($j)){echo '<details class="card"><summary>Report this job</summary>';form('report',$id);area('Reason','reason','','required');btn('Send report');echo '</form></details>';}
 }elseif($j['owner']==$uid)linkTo('p=edit&id='.$id,'Edit listing');
 break;
case 'profile':
 if($role==='seeker'){require __DIR__.'/candidate-profile.php';break;}
 echo '<div class="card identity">'.portrait();photoButton();echo '</div>';
 echo '<h1>My profile</h1><section class="card stack"><div>'.e($me['email']).' · '.ucfirst($role).'</div>';
 form('profile');input('Full name','name',$me['name']);
 if($role==='employer')input('Company name','company',$me['company']);
 input('Headline','headline',$me['headline'],'text','');input('City','city',$me['city'],'text','');input('Phone','phone',$me['phone'],'tel','');
 input('Website or portfolio','website',$me['website'],'url','');
 if($role==='seeker'){
 input('Skills, comma separated','skills',$me['skills'],'text','');
 if($me['cv'])linkTo('p=cv','Download saved résumé');cvInput();
 }
 area($role==='employer'?'Company description':'About me · education and experience','bio',$me['bio']);btn('Save profile');echo '</form></section><details class="card"><summary>Change password</summary>';form('password');input('Current password','current','','password');input('New password','password','','password','required minlength="8" maxlength="72"');btn('Update password');echo '</form></details>';break;
case 'edit':
 role('employer');$j=$id?findJob($id):[];check(!$id||($j&&$j['owner']==$uid&&!$j['blocked']));
 echo '<h1>'.($id?'Edit listing':'Post a job').'</h1>';form('publish',getv('copy')?0:$id,'card stack');
 input('Job title','title',$j['title']??'');input('City','city',$j['city']??$me['city']);
 echo '<div class="tiles">';selectBox('Work mode','mode',$modes,$j['mode']??'');selectBox('Job type','kind',$kinds,$j['kind']??'');input('Minimum years','exp',$j['exp']??0,'number','min="0" max="60" required');echo '</div><div class="tiles">';
 $unit=$j['unit']??PAY_UNITS[0];selectBox('Pay basis','unit',PAY_UNITS,$unit);
 foreach(['pay'=>'Minimum','ceiling'=>'Maximum'] as $key=>$label){
  $v=$unit===PAY_UNITS[0]?($j[$key]??0):$j[$key==='pay'?'low_inr':'high_inr']/12;
  input($label.' pay',$key,$v,'number','min="0" step="0.01" required');
 }
 input('Apply by','deadline',$j['deadline']??date('Y-m-d',strtotime('+30 days')),'date');echo '</div>';
 input('Skills, comma separated','skills',$j['skills']??'');area('Responsibilities, requirements and benefits','details',$j['details']??'','required');$extra=one('SELECT * FROM jobinfo WHERE job=?',$id);fields(JOB,decode($extra['attributes']??''));flag('featured','Featured placement (uses a credit)',$extra['featured']??0);selectBox('Visibility','state',['Open','Draft','Paused','Closed'],$j['state']??'Open');btn('Save listing');echo '</form>';break;
case 'interviews':require __DIR__.'/schedule.php';break;
case 'manage':
 role('employer');
 echo '<div class="card welcome row"><div class="identity">'.logo($uid).'<div><small>'.e($me['company']).' · '.($me['verified']?'Verified':'Verification needed').'</small><h1>Hiring dashboard</h1></div></div><a class="primary" href="?p=companyedit">Manage company</a></div>';
 echo '<div class="work"><aside class="card shortcuts"><h3>Quick links</h3>';
 foreach(['apps'=>'Review applicants','talent'=>'Find candidates']+$more+['profile'=>'My profile'] as $k=>$label)navLink($k,$label);
 echo '</aside><div class="stack">';
 $list=rows('SELECT j.*,(SELECT COUNT(*) FROM applications a WHERE a.job=j.id) AS total FROM jobs j WHERE owner=? ORDER BY id DESC',$uid);
 echo '<div class="tiles">';metric('Listings',count($list));metric('Applications',array_sum(array_column($list,'total')));metric('Hired',val("SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id=a.job WHERE owner=? AND stage='Hired'",$uid));echo '</div>';
 echo '<h2>My jobs</h2>';
 if(!$list)blank('Create your first listing to start accepting applications.');
 foreach($list as $j){
 echo '<section class="card stack"><div class="row"><h3><a href="?p=job&id='.$j['id'].'">'.e($j['title']).'</a></h3><span class="badge">'.jobState($j).'</span></div><div class="actions">';
 linkTo('p=apps&id='.$j['id'],$j['total'].' applicants','primary');
 if(!$j['blocked']){linkTo('p=edit&id='.$j['id'],'Edit');linkTo('p=edit&copy=1&id='.$j['id'],'Duplicate');if($j['state']==='Open')action('close',$j['id'],'Close job');}
 echo '</div></section>';
 }
 if(limitFor($uid,'analytics')){require __DIR__.'/insights.php';require __DIR__.'/stats.php';}else linkTo('p=billing','Upgrade for analytics');
 echo '</div></div>';break;
case 'apps':
 check(in_array($role,['seeker','employer']));$hiring=$role==='employer';
 echo '<h1>'.($hiring?'Applicants':'My applications').'</h1><form class="actions card"><input type="hidden" name="p" value="apps"><input type="hidden" name="id" value="'.$id.'">';
 if($hiring&&getv('view')==='board')hiddenField('view','board');input('Search','q',$q,'text','');selectBox('Status','stage',array_merge(['All'],$stages),getv('stage'));btn('Filter');linkTo('p=apps','Reset');echo '</form>';
 $list=rows('SELECT a.*,j.title,j.city,j.pay,j.ceiling,z.low_inr,z.high_inr,z.unit,j.owner,(SELECT MAX(created) FROM events WHERE app=a.id) AS updated,u.company,s.name FROM applications a JOIN jobs j ON j.id=a.job LEFT JOIN job_pay z ON z.job=j.id JOIN users u ON u.id=j.owner JOIN users s ON s.id=a.seeker WHERE '.($hiring?'j.owner':'a.seeker').'=? ORDER BY a.id DESC',$uid);
 if($hiring){
 $board=getv('view')==='board';
 linkTo(http_build_query(array_merge($_GET,['view'=>$board?'list':'board'])),$board?'List view':'Pipeline board');
 if($board){require __DIR__.'/board.php';break;}
 }
 $count=0;foreach($list as $a){
 if(($id&&$a['job']!=$id)||($q&&stripos($a['title'].' '.$a['company'].' '.$a['name'],$q)===false)||(!in_array(getv('stage'),['','All'])&&$a['stage']!==getv('stage')))continue;
 $count++;echo '<a class="card row" href="?p=thread&id='.$a['id'].'"><div><h3>'.e($hiring?$a['name']:$a['title']).'</h3>'.e($hiring?$a['title']:$a['company']).'<small>'.e($a['city']).' · '.salaryText($a).'</small><small>Applied '.stamp($a['created']).' · Updated '.age($a['updated']?:$a['created']).'</small></div><span class="badge">'.$a['stage'].' →</span></a>';
 }if(!$count)blank('No matching applications yet.');break;
case 'thread':
 $a=application($id);check($a);$hiring=$role==='employer';
 if($hiring&&$a['stage']==='Applied'&&run("UPDATE applications SET stage='Viewed' WHERE id=? AND stage='Applied'",$id)->rowCount()){
 $a['stage']='Viewed';run("INSERT INTO events(app,actor,message,created) VALUES(?,?,'Viewed',?)",$id,$uid,time());notice($a['seeker'],'Application viewed · '.$a['title'],'p=thread&id='.$id);run('UPDATE revisions SET rev=rev+1');}
 titleRow(e($a['title']),'p=apps','All applications');
 echo '<section class="card stack"><div class="row"><h3>'.e($hiring?$a['name']:$a['company']).'</h3><span class="badge">'.$a['stage'].'</span></div>';
 $showContact=$hiring&&$a['stage']!=='Withdrawn'&&candidateAllowed($a['seeker'])&&unlockedCV($uid,$a['seeker']);
 if($hiring){linkTo('p=candidate&id='.$a['seeker'],'Full candidate profile');echo '<div>'.e(implode(' · ',array_filter([$a['headline'],$a['city'],$showContact?$a['email']:'',$showContact?$a['phone']:'']))).'</div>';tags($a['skills']);echo '<div class="pre">'.e($a['bio']).'</div>';external($a['website']);}
 foreach(decode(val('SELECT answers FROM screening_answers WHERE app=?',$id)) as [$question,$answer])echo '<strong>'.e($question).'</strong><div class="pre">'.e($answer).'</div>';
 if($a['letter'])echo '<div class="pre">Cover note · '.e($a['letter']).'</div>';
 if($a['cv']&&!$hiring)linkTo('p=cv&id='.$id,'Download submitted résumé');
 if($hiring&&$a['cv']&&$a['stage']!=='Withdrawn'&&candidateAllowed($a['seeker']))cvButton($a['seeker'],$id);
 linkTo('p=job&id='.$a['job'],'View listing','');echo '</section>';
 $live=!in_array($a['stage'],['Rejected','Withdrawn','Hired']);
 if($hiring){
 echo '<details class="card"><summary>Private scorecard</summary>';
 form('scorecard',$id);
 foreach(['Skills','Experience','Communication'] as $criterion)selectBox($criterion.' out of 5',$criterion,['1','2','3','4','5'],'3');
 area('Evidence and feedback','feedback','','required');btn('Save private review');echo '</form></details>';
 }
 if(in_array($a['stage'],['Assessment','Offer'])){
  $kind=$a['stage'];$offer=$kind==='Offer';
  $task=one('SELECT * FROM hiring_tasks WHERE app=? AND kind=?',$id,$kind);
  echo '<section class="card stack hiringTask"><h3>'.($offer?'Offer letter':'Skills assessment').'</h3>';
  if($task){
   echo '<strong>'.e($a['company'].' · '.$a['title'].' · '.$a['name']).'</strong><small>'.stamp($task['created']).'</small><div class="pre">'.e($task['prompt']).'</div>';
   if($task['response']!==null)echo '<h3>Candidate response</h3><div class="pre">'.e($task['response']).'</div>';
   elseif(!$hiring){
    form('taskResponse',$id);hiddenField('kind',$kind);
    if($offer)selectBox('Reply','response',['Request clarification','Interested','Declined']);
    else area('Your solution','response','','required');
    btn('Submit response');echo '</form>';
   }else echo '<small>Awaiting candidate response</small>';
   if($offer)echo '<button type="button" class="outline print">Print / Save PDF</button>';
  }elseif($hiring){
   form('hiringTask',$id);hiddenField('kind',$kind);
   area($offer?'Offer terms, pay and start date':'Questions, instructions and deadline','prompt',$offer?'Dear '.$a['name'].','.chr(10).'We are pleased to offer you the role of '.$a['title'].' at '.$a['company'].'.':'','required');
   btn($offer?'Share offer letter':'Send assessment');echo '</form>';
  }else echo '<p>Details will appear here when the recruiter shares them.</p>';
  echo '</section>';
 }
 require __DIR__.'/meeting-view.php';
 if($live&&$hiring){
 form('stage',$id,'card stack');selectBox('Move application to','stage',array_diff(array_slice($stages,1,-1),$a['stage']==='Interview'?[]:[$a['stage']]),$a['stage']==='Interview'?'Interview':'');
 echo '<div id="meeting" class="stack">';input('Interview date and time · IST','starts','','datetime-local','');input('Meeting link or location','location','','text','maxlength="300"');echo '</div>';
 echo '<button type="button" class="outline" id="stageTemplate">Use suggested message</button>';
 area('Note to candidate','note');btn('Update status');echo '</form>';
 }
 echo '<section class="card stack"><h3>Application timeline</h3>';
 foreach(rows('SELECT * FROM events WHERE app=? ORDER BY id',$id) as $ev)echo '<div class="event"><small>'.e($ev['actor']==$uid?'You':($hiring?$a['name']:$a['company'])).' · '.stamp($ev['created']).'</small><div class="pre">'.e($ev['message']).'</div></div>';
 if($live){form('message',$id);area('Send a message','message','','required');btn('Send');echo '</form>';
 if(!$hiring){echo '<details><summary>Withdraw application</summary>';form('stage',$id);echo '<input type="hidden" name="stage" value="Withdrawn">This is permanent. You cannot apply again.';btn('Confirm withdrawal','outline');echo '</form></details>';}}
 echo '</section>';break;
case 'inbox':
 echo '<div class="row"><h2>Notifications</h2>';if($unread)action('read',0,'Mark all read');echo '</div>';
 if($role==='seeker'){
 echo '<section class="card stack"><h3>Job alerts</h3>';
 foreach(rows('SELECT * FROM saved_searches WHERE uid=?',$uid) as $a){
 $terms=decode($a['filters']);echo '<div class="row">';linkTo(http_build_query(['p'=>'jobs']+$terms),e(searchLabel($terms)),'');action('removeSearch',$a['id'],'Remove');echo '</div>';
 }
 foreach(rows('SELECT u.company,u.id FROM follows f JOIN users u ON u.id=f.company WHERE f.uid=?',$uid) as $co){
 echo '<div class="row">';linkTo('p=company&id='.$co['id'],e($co['company']),'');action('followCompany',$co['id'],'Unfollow');echo '</div>';
 }
 foreach(rows('SELECT * FROM alerts WHERE uid=?',$uid) as $a){echo '<div class="row"><div>'.e(($a['keyword']?:'Any role').' · '.($a['city']?:'Anywhere')).'</div>';action('unfollow',$a['id'],'Remove');echo '</div>';}
 linkTo('','Browse jobs to create alerts','');echo '</section>';
 }
 $notes=rows('SELECT * FROM notices WHERE uid=? ORDER BY id DESC',$uid);
 if(!$notes)blank('You’re all caught up.');
 foreach($notes as $n)echo '<a class="card" href="?'.e($n['link']).'">'.($n['seen']?'':'● ').e($n['message']).'<small>'.stamp($n['created']).'</small></a>';break;
case 'admin':require __DIR__.'/console.php';break;
default:require __DIR__.'/workspace.php';
}
