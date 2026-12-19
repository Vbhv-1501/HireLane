<?php
role('admin');$areas=ACCESS[$rank]??[];$tab=getv('tab',$areas[0]??'');gate($tab);
function consoleLink($tab,$id=0){return 'p=admin&tab='.urlencode($tab).($id?'&id='.$id:'');}
function planSelect($selected=0,$any=false){
 echo '<label>Plan<select name="plan">';if($any)echo '<option value="0">Any plan</option>';
 foreach(rows('SELECT * FROM plans') as $r)echo '<option value="'.$r['id'].'" '.($selected==$r['id']?'selected':'').'>'.e($r['name']).'</option>';
 echo '</select></label>';
}
function searchAdmin($options=[]){
 global $tab,$q;
 echo '<form class="card actions">';hiddenField('p','admin');hiddenField('tab',$tab);input('Search records','q',$q,'text','');
 if($options)selectBox('Filter','filter',array_merge(['All'],$options),getv('filter'));
 btn('Filter');echo '</form>';
}
function found($row){global $q;return !$q||str_contains(searchable($row),strtolower($q));}
echo '<div class="adminlayout"><aside class="sidebar"><strong>'.e($rank).'</strong>';
$labels=['Content'=>'Blog & content','Staff'=>'Sub-admins'];
foreach($areas as $t)linkTo(consoleLink($t),$labels[$t]??$t,$tab===$t?'selected':'');
echo '</aside><section class="stack"><div class="row"><h1>'.e($labels[$tab]??$tab).'</h1><small>'.e($me['name']).' · '.date('d M Y').'</small></div>';
if($tab==='Overview' && (can('Content')||can('Staff'))){
 echo '<div class="actions">';
 if(can('Content'))linkTo(consoleLink('Content'),'Write a blog post','primary');
 if(can('Staff'))linkTo(consoleLink('Staff'),'Create sub-admin');
 echo '</div>';
}
$f=getv('filter','All');$count=0;
switch($tab){
case 'Overview':require __DIR__.'/dashboard.php';break;
case 'People':case 'Companies':
 $co=$tab==='Companies';
 if($id){
 $u=account($id);check($u&&$u['role']!=='admin'&&(!$co||$u['role']==='employer'));
 linkTo(consoleLink($tab),'← Back to list','');
 if($u['role']==='seeker')profileCard($u);
 else{
 $c=company($id);echo '<section class="card stack">'.logo($id).'<h2>'.brand($u).'</h2><div>'.e($u['email'].' · '.$u['phone']).'</div><p>'.e($u['bio']).'</p>';external($u['website']);recordView(decode($c['attributes']??''));linkTo('p=company&id='.$id,'Company page');
 if(!empty($c['evidence']))linkTo('p=asset&area=evidence&id='.$id,'Review verification document');
 echo '</section>';
 if(can('Companies')&&$c){form('companyDecision',$id,'card stack');selectBox('Verification','decision',['Pending','Approved','Documents required','Rejected'],$c['decision']);area('Note to company','note');btn('Save decision');echo '</form>';}
 foreach(rows('SELECT title,state,id FROM jobs WHERE owner=?',$id) as $j)linkTo('p=job&id='.$j['id'],e($j['title'].' · '.$j['state']),'card');
 }
 if(can('People')){
 form('person',$id,'card stack');input('Name','name',$u['name']);input('Phone','phone',$u['phone'],'text','');input('City','city',$u['city'],'text','');area('Internal note','note');btn('Save details');echo '</form>';
 action('active',$id,$u['active']?'Suspend account':'Reactivate');
 echo '<section class="card stack"><h3>Activity</h3>';
 foreach(rows("SELECT * FROM audit WHERE subject=? AND event IN ('Internal note','Login','Login failed','Subscription changed') ORDER BY id DESC LIMIT 30",(string)$id) as $r)echo '<p>'.e($r['event'].' · '.stamp($r['created']).' · '.$r['detail']).'</p>';
 foreach(rows('SELECT j.title,a.stage FROM applications a JOIN jobs j ON a.job=j.id WHERE a.seeker=? OR j.owner=?',$id,$id) as $a)echo '<p>'.e($a['title'].' · '.$a['stage']).'</p>';
 echo '</section>';
 }break;
 }
 searchAdmin(['seeker','employer','Verified','Unverified','Active','Suspended','Pending','Recent']);
 foreach(rows("SELECT id,company,name,email,phone,role,active,verified,created FROM users WHERE role<>'admin' ORDER BY id DESC") as $u){
 $i=$u['id'];$c=company($i);
 if(($co&&$u['role']!=='employer')||!found($u)||!in_array($f,['All',$u['role'],$u['verified']?'Verified':'Unverified',$u['active']?'Active':'Suspended',$c['decision']??'',$u['created']>time()-604800?'Recent':'']))continue;
 $count++;echo '<section class="card row"><div><h3>#'.$i.' '.e($u['company']?:$u['name']).'</h3>'.e($u['email']).'<small>'.e($u['role'].' · '.($u['active']?'Active':'Suspended').' · '.date('d M Y',$u['created'])).'</small>';
 $lastLogin=val("SELECT MAX(created) FROM audit WHERE actor=? AND event IN ('Login','Google login')",$i);
 echo '<small>Last login · '.($lastLogin?stamp($lastLogin):'No activity').'</small>';
 if($u['role']==='employer')echo '<small>'.e(($c['decision']??'Incomplete').' · '.(sub($i)['name']??'').' · '.val("SELECT count(*) FROM jobs WHERE owner=? AND state='Open'",$i).' open jobs').'</small>';
 else echo '<small>'.completion(account($i)).'% complete</small>';
 echo '</div>';linkTo(consoleLink($tab,$i),'Review');echo '</section>';
 }if(!$count)blank('No matching accounts.');break;
case 'Jobs':
 searchAdmin(['Pending','Draft','Open','Scheduled','Closed','Rejected','Expired','Blocked']);
 foreach(rows("SELECT j.*,u.company,z.low_inr,z.high_inr,z.unit FROM jobs j LEFT JOIN job_pay z ON z.job=j.id JOIN users u ON u.id=j.owner ORDER BY j.id DESC") as $j){
 if(!found($j)||($f!=='All'&&$f!==jobState($j)))continue;
 $i=$j['id'];$x=one('SELECT * FROM jobinfo WHERE job=?',$i);$count++;
 $flags=[];
 if(preg_match('/(?:registration fee|security deposit|pay to apply|training fee|send money)/i',$j['details']))$flags[]='Possible payment request';
 if(val('SELECT COUNT(*) FROM reports WHERE job=? AND resolved=0',$i))$flags[]='Open reports';
 if($flags)echo '<small class="badge">'.e(implode(' · ',$flags)).'</small>';
 echo '<details class="card"><summary>'.e($j['title'].' · '.$j['company'].' · '.jobState($j)).'</summary>';info($j);
 echo '<small>'.val('SELECT count(*) FROM applications WHERE job=?',$i).' applications · '.stamp($j['created']).'</small>';
 form('moderate',$i);input('Title','title',$j['title']);area('Description','details',$j['details']);input('Deadline','deadline',$j['deadline'],'date');selectBox('Decision','state',['Draft','Pending','Open','Scheduled','Closed','Rejected'],$j['state']);
 flag('blocked','Block listing',$j['blocked']);flag('featured','Featured',$x['featured']??0);flag('sponsored','Sponsored',$x['sponsored']??0);btn('Save moderation');echo '</form></details>';
 }if(!$count)blank('No matching listings.');break;
case 'Reports':
 foreach(rows('SELECT r.*,u.email,j.title FROM reports r JOIN users u ON u.id=r.uid JOIN jobs j ON j.id=r.job ORDER BY r.resolved,r.id DESC') as $r){
 echo '<section class="card stack"><h3>'.e($r['title']).'</h3>'.e($r['reason']).'<small>'.e($r['email']).'</small>';
 if(!$r['resolved'])action('resolve',$r['id'],'Resolve');else echo 'Resolved';echo '</section>';$count++;
 }if(!$count)blank('No job reports.');break;
case 'Reviews':
 foreach(rows('SELECT r.*,u.company FROM reviews r JOIN users u ON u.id=r.company ORDER BY r.id DESC') as $r){
 form('moderateReview',$r['id'],'card stack');echo '<h3>'.e($r['company']).' · '.$r['rating'].'/5</h3><p>'.e($r['body']).'</p>';selectBox('Status · '.$r['state'],'state',['Approved','Rejected'],$r['state']);btn('Save');echo '</form>';$count++;
 }if(!$count)blank('No reviews submitted.');break;
case 'Settings':
 form('settings',0,'card stack');foreach(CONFIG as $k=>$default){
 $v=cfg($k,$default);
 if($k==='Checkout')selectBox($k,keyFor($k),['Off','Razorpay','Stripe'],$v);
 elseif(in_array($default,['Off','On']))selectBox($k,keyFor($k),['Off','On'],$v);
 elseif(in_array($default,['Optional','Required']))selectBox($k,keyFor($k),['Optional','Required'],$v);
 else input($k,keyFor($k),$v,'text','');
 }btn('Save platform settings');echo '</form>';break;
case 'Staff':
 $roles=array_slice(array_keys(ACCESS),1);
 form('staff',0,'card stack');
 echo '<h2>Create sub-admin</h2><p>Use a separate email for each account. Sub-admins sign in through <a href="?p=stafflogin" target="_blank" rel="noopener">Staff login</a> and can change their password in My profile.</p><div class="fields">';
 input('Full name','name');
 input('Login email','email','','email','required autocomplete="off"');
 input('Password (12–72 characters)','password','','password','required autocomplete="new-password" minlength="12" maxlength="72"');
 selectBox('Access level','rank',$roles,'Admin');
 echo '</div><details><summary>What can each role access?</summary><dl>';
 foreach($roles as $roleName)echo '<dt>'.e($roleName).'</dt><dd>'.e(implode(', ',ACCESS[$roleName])).'</dd>';
 echo '</dl></details>';
 btn('Create sub-admin');echo '</form><h2>Existing sub-admins</h2>';
 $staff=rows("SELECT s.*,u.name,u.email,u.active FROM staff s JOIN users u ON u.id=s.uid WHERE rankname<>'Super Admin' ORDER BY s.uid DESC");
 if(!$staff)blank('No sub-admin accounts yet.');
 foreach($staff as $r){
 form('staff',$r['uid'],'card stack');echo '<h3>'.e($r['name']).'</h3><p>'.e($r['email']).'</p>';
 flag('enabled','Allow access',$r['active']);
 selectBox('Access level','rank',$roles,$r['rankname']);btn('Save access');echo '</form>';
 }break;
case 'Audit':
 searchAdmin();foreach(rows('SELECT a.*,u.name FROM audit a LEFT JOIN users u ON u.id=a.actor ORDER BY a.id DESC LIMIT 500') as $r)if(found($r))echo '<article class="card"><strong>'.e(($r['name']??'Guest').' · '.$r['event'].' · '.$r['subject']).'</strong><small>'.stamp($r['created']).'</small><p>'.e($r['detail']).'</p></article>';break;
case 'Broadcast':
 form('broadcast',0,'card stack');selectBox('Audience','audience',['Selected account','seeker','employer','Everyone']);input('Account ID for individual delivery','account','','number','');area('Announcement','message','','required');btn('Send announcement');echo '</form>';break;
case 'Support':require __DIR__.'/support.php';break;
case 'Content':require __DIR__.'/editor.php';break;
default:require __DIR__.'/finance.php';
}
echo '</section></div>';
