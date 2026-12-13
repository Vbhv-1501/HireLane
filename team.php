<?php
role('employer');$team=rows('SELECT t.*,u.name,u.email FROM team_members t JOIN users u ON u.id=t.recruiter WHERE t.company=?',$uid);
titleRow('Recruiting team','p=billing', (1+count($team)).' / '.limitFor($uid,'seats').' seats');
if(limitFor($uid,'seats')>1){
 form('member',0,'card stack');input('Existing recruiter account email','email','','email');selectBox('Assigned applications only','teamrole',['Reviewer','Recruiter']);btn('Add or change role');echo '</form>';
}
foreach($team as $member){
 echo '<div class="card row">'.e($member['email'].' · '.$member['teamrole']);action('removeMember',$member['recruiter'],'Remove access');echo '</div>';
}
$list=rows("SELECT a.id,a.stage,u.name,j.title FROM applications a JOIN users u ON a.seeker=u.id JOIN jobs j ON a.job=j.id WHERE j.owner=? AND a.stage NOT IN ('Hired','Withdrawn','Rejected') ORDER BY a.id DESC LIMIT 100",$uid);
if($list){
 form('bulk',0,'card stack');echo '<h3>Manage candidates</h3>';
 foreach($list as $a)echo '<label class="check"><input type="checkbox" name="apps[]" value="'.$a['id'].'">'.e($a['name'].' · '.$a['title'].' · '.$a['stage']).'</label>';
 selectBox('Bulk action','task',array_merge($team?['Assign']:[],['Viewed','Shortlisted','Assessment','Selected','In review']));
 if($team){echo '<label>For assignments<select name="member">';foreach($team as $m)echo '<option value="'.$m['recruiter'].'">'.e($m['name']).'</option>';echo '</select></label>';}
 btn('Apply to selected');echo '</form>';
}
echo '<h2>Assigned to me</h2>';$n=0;
foreach(rows('SELECT app FROM assignments WHERE recruiter=?',$uid) as $item){
 $a=assignedTo($item['app']);if(!$a)continue;$n++;
 form('reviewAssigned',$a['id'],'card stack');echo '<h3>'.e($a['title'].' · '.$a['name']).'</h3>';tags($a['skills']);selectBox('Review','task',$a['teamrole']==='Recruiter'?['Feedback only','Viewed','Shortlisted','Assessment','In review']:['Feedback only']);area('Private note to hiring manager','note');btn('Submit review');echo '</form>';
}if(!$n)blank('No active delegated applications.');
