<?php
role('employer');
switch($act){
case 'member':
 $r=one("SELECT id FROM users WHERE role='employer' AND active=1 AND email=?",strtolower(field('email',190)));
 check($r&&$r['id']!=$uid&&$me['verified'],'Select another existing employer account. Company verification required.');
 $member=$r['id'];$access=choice('teamrole',['Reviewer','Recruiter']);
 $old=one('SELECT * FROM team_members WHERE company=? AND recruiter=?',$uid,$member);
 if(!$old){
 check(val('SELECT count(*) FROM team_members WHERE company=?',$uid)+1<limitFor($uid,'seats'),'Seat limit reached. Open Billing to upgrade.');
 run('INSERT INTO team_members VALUES(?,?,?)',$uid,$member,$access);
 }else run('UPDATE team_members SET teamrole=? WHERE company=? AND recruiter=?',$access,$uid,$member);
 notice($member,'Team access · '.$me['company'],'p=team');audit('Team access',$member,[$access]);break;
case 'removeMember':
 run('DELETE FROM assignments WHERE company=? AND recruiter=?',$uid,$target);run('DELETE FROM team_members WHERE company=? AND recruiter=?',$uid,$target);audit('Removed team member',$target);break;
case 'bulk':
 $ids=array_unique(array_map('intval',(array)($_POST['apps']??[])));check(count($ids)&&count($ids)<=100,'Select 1–100 applications.');
 $task=choice('task',['Assign','Viewed','Shortlisted','Assessment','Selected','In review']);
 if($task==='Assign'){
 $member=num('member',2147483647);
 check(one('SELECT * FROM team_members WHERE company=? AND recruiter=?',$uid,$member)&&limitFor($uid,'seats')>1,'Choose an authorized team member.');
 }
 foreach($ids as $app){
 $a=application($app);check($a&&$a['owner']==$uid&&!in_array($a['stage'],['Hired','Rejected','Withdrawn']),'Choose active applications only.');
 if($task==='Assign'){
 run('DELETE FROM assignments WHERE app=?',$app);run('INSERT INTO assignments VALUES(?,?,?)',$app,$uid,$member);
 notice($member,'New assignment · '.$a['title'],'p=team');audit('Assigned application',$app,[$member]);
 }else changeStage($a,$task);
 }break;
case 'reviewAssigned':
 $a=assignedTo($target);check($a);
 $note=field('note',1500,false);if($note)run('INSERT INTO reviewer_notes(app,author,body,created) VALUES(?,?,?,?)',$target,$uid,$note,time());
 $task=choice('task',['Feedback only','Viewed','Shortlisted','Assessment','In review']);
 if($task!=='Feedback only'){check($a['teamrole']==='Recruiter');changeStage($a,$task);}
 notice($a['owner'],'Team feedback · '.$a['title'],'p=thread&id='.$target);break;
}
