<?php
$staff=can('Support');$route=$staff?'p=admin&tab=Support':'p=support';
if($id){
 $t=ticketPermit($id);titleRow('#'.$id.' '.e($t['subject']),$route,'Back');
 echo '<p>'.e($t['category'].' · '.$t['priority'].' · '.$t['state']).'</p>';
 if($staff&&$t['related']){
 echo '<details class="card"><summary>Reported conversation · last 20 messages</summary>';
 foreach(rows('SELECT sender,body,created FROM messages WHERE (sender=? AND recipient=?) OR (recipient=? AND sender=?) ORDER BY id DESC LIMIT 20',$t['uid'],$t['related'],$t['uid'],$t['related']) as $m)echo '<p>'.e('#'.$m['sender'].' · '.stamp($m['created']).' · '.$m['body']).'</p>';
 echo '</details>';audit('Reported conversation accessed',$id);
 }
 foreach(rows('SELECT r.*,u.name FROM replies r JOIN users u ON u.id=r.actor WHERE ticket=? ORDER BY r.id',$id) as $r){
 if(!$staff&&$r['internal'])continue;
 echo '<div class="card pre"><small>'.e($r['name'].' · '.stamp($r['created'])).($r['internal']?' · Internal':'').'</small>'.e($r['body']).'</div>';
 }
 form('reply',$id,'card stack');
 if($staff){selectBox('Assign to me and update status','state',TICKETSTATES,$t['state']);flag('internal','Internal staff note');}
 area('Reply','body','','required');btn('Save reply');echo '</form>';
}else{
 if(!$staff){
 echo '<h1>Support</h1>';form('ticket',0,'card stack');hiddenField('related',(int)getv('peer'));selectBox('Topic','category',getv('peer')?['Reported conversation']:['Technical issue','Billing','Account','Complaint','Other']);selectBox('Priority','priority',['Normal','High','Urgent']);input('Subject','subject');area('Details','body','','required');btn('Open ticket');echo '</form>';
 }
 $tickets=$staff?rows('SELECT * FROM tickets ORDER BY id DESC'):rows('SELECT * FROM tickets WHERE uid=? ORDER BY id DESC',$uid);
 foreach($tickets as $t)linkTo($route.'&id='.$t['id'],e('#'.$t['id'].' · '.$t['subject'].' · '.$t['priority'].' · '.$t['state']),'card');
 if(!$tickets)blank('No support requests.');
}
