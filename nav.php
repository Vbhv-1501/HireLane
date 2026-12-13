<?php
if(!$uid)return;
$links=match($role){
'seeker'=>['hub'=>'Overview','portfolio'=>'Career profile','resume'=>'Résumé builder','invites'=>'Invitations','chat'=>'Messages','history'=>'Recently viewed'],
'employer'=>['companyedit'=>'Company','talent'=>'Find candidates','pool'=>'Talent pool','invites'=>'Invitations','chat'=>'Messages','team'=>'Team','billing'=>'Billing'],
default=>[]};
if($role!=="admin")$links["tools"]="Tools";
$links+=['security'=>'Security','support'=>'Support','blog'=>'Resources'];
if(isset($links['chat'])){$n=val('SELECT count(*) FROM messages WHERE recipient=? AND seen IS NULL',$uid);if($n)$links['chat'].=" ($n)";}
echo '<div class="subbar"><div class="wrap">';foreach($links as $k=>$label)navLink($k,$label);echo '</div></div>';
