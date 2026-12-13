<?php
$slot=one('SELECT * FROM interviews WHERE app=?',$id);
if($slot&&$a['stage']==='Interview'){
 echo '<section class="card stack"><h3>Interview · '.stamp($slot['starts']).'</h3><div>'.e($slot['location']).'</div><strong>'.e($slot['reply']).'</strong>';
 if(!$hiring&&$slot['starts']>time()){
 form('rsvp',$id,'actions');echo '<input type="hidden" name="version" value="'.$slot['version'].'">';
 foreach(['Confirmed'=>'Confirm','Reschedule requested'=>'Request new time','Declined'=>'Decline'] as $value=>$label)
 if($slot['reply']!==$value)echo '<button class="outline" name="reply" value="'.$value.'">'.$label.'</button>';
 echo '</form>';
 }echo '</section>';
}
if($hiring){
 echo '<details class="card"><summary>Private recruiter notes</summary><small>Visible only to your employer account</small>';
 foreach(rows('SELECT * FROM reviewer_notes WHERE app=? ORDER BY id DESC',$id) as $n)echo '<div class="event pre">'.e($n['body']).'<small>'.stamp($n['created']).'</small></div>';
 form('private_note',$id);area('Add a private note','body','','required maxlength="1500"');btn('Save note');echo '</form></details>';
}
if($slot&&$a['stage']==='Interview'){
 linkTo('p=calendar&id='.$id,'Add to calendar · 30 min');
 if(linkSafe($slot['location']))echo '<a href="'.e($slot['location']).'" rel="noopener noreferrer" target="_blank">Join interview ↗</a>';
 if($hiring)action('cancelInterview',$id,'Cancel interview');
}
if($slot&&$hiring){
 echo '<details class="card"><summary>Private interview feedback</summary>';
 foreach(rows('SELECT * FROM feedback WHERE app=? AND reviewer=?',$id,$uid) as $feedback)echo '<p>'.e($feedback['body']).'</p>';
 form('feedback',$id);area('Interview feedback','feedback','','required');btn('Save feedback');echo '</form></details>';
}
