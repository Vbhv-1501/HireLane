<?php
check(in_array($role,['employer','seeker']));
echo '<h1>Messages</h1><div class="chatgrid"><aside class="card stack"><form class="stack">';hiddenField('p','chat');input('Find a conversation','q',$q,'text','');btn('Search');echo '</form>';
$people=rows('SELECT CASE WHEN sender=? THEN recipient ELSE sender END AS peer,MAX(id) AS lastid FROM messages WHERE sender=? OR recipient=? GROUP BY CASE WHEN sender=? THEN recipient ELSE sender END ORDER BY lastid DESC',$uid,$uid,$uid,$uid);
foreach($people as $p){
 $u=account($p['peer']);$name=$u['company']?:$u['name'];if($q&&stripos($name,$q)===false)continue;
 $n=val('SELECT count(*) FROM messages WHERE sender=? AND recipient=? AND seen IS NULL',$p['peer'],$uid);
 linkTo('p=chat&id='.$p['peer'],e($name).($n?' ('.$n.')':''),'');
}
foreach(rows('SELECT recipient FROM blocks WHERE sender=?',$uid) as $b)action('blockPeer',$b['recipient'],'Unblock '.e(account($b['recipient'])['name']));
echo '</aside>';
if(!$id)blank('Choose a conversation or open a candidate, application or invitation to start.');
else{
 $peer=account($id);check(contact($me,$peer));
 echo '<section class="card stack"><div class="row"><h3>'.e($peer['company']?:$peer['name']).'</h3>';action('blockPeer',$id,'Block');echo '</div>';
 echo '<details'.($q||getv('before')?' open':'').'><summary>Search conversation history</summary><form class="actions">';
 hiddenField('p','chat');hiddenField('id',$id);input('Find messages','q',$q,'search','');btn('Search');echo '</form>';
 $before=(int)getv('before',PHP_INT_MAX);
 $older=rows("SELECT * FROM messages WHERE ((sender=? AND recipient=?) OR (sender=? AND recipient=?)) AND id<? AND INSTR(LOWER(body),LOWER(?))>0 ORDER BY id DESC LIMIT 51",$uid,$id,$id,$uid,$before,$q);
 foreach(array_slice($older,0,50) as $m){
 echo '<div class="event pre"><small>'.e(($m['sender']==$uid?'You':$peer['name']).' · '.stamp($m['created'])).'</small>'.e($m['body']).'</div>';
 if($m['filekey'])linkTo('p=asset&area=message&id='.$m['id'],'Open attachment');
 }
 if(count($older)>50)linkTo('p=chat&id='.$id.'&before='.$older[49]['id'].'&q='.urlencode($q),'Older messages');
 if(!$older)blank('No messages found.');echo '</details>';
 echo '<div id="messages" data-peer="'.$id.'" aria-live="polite"></div><small id="presence"></small>';
 form('chat',$id,'stack compose');area('Message','body','','maxlength="3000"');input('Attach image or PDF','attachment','','file','');
 if($role==='seeker'&&$me['cv'])flag('share','Share my CV · the employer needs a paid unlock for documents');btn('Send');echo '</form>';
 linkTo('p=support&peer='.$id,'Report conversation','');echo '</section>';
}
echo '</div>';
