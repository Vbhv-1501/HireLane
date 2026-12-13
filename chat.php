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
 echo '<div id="messages" data-peer="'.$id.'" aria-live="polite"></div><small id="presence"></small>';
 form('chat',$id,'stack compose');area('Message','body','','maxlength="3000"');input('Attach image or PDF','attachment','','file','');
 if($role==='seeker'&&$me['cv'])flag('share','Send my résumé instead of attachment');btn('Send');echo '</form>';
 linkTo('p=support&peer='.$id,'Report conversation','');echo '</section>';
}
echo '</div>';
