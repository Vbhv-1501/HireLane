<?php
$links=match($role){
 'seeker'=>['hub'=>'My home','jobs'=>'Jobs','companies'=>'Companies','apps'=>'Applications','interviews'=>'Interviews','chat'=>'Messages'],
 'employer'=>['manage'=>'Hiring dashboard','apps'=>'Applicants','talent'=>'Find candidates','interviews'=>'Interviews','chat'=>'Messages'],
 'admin'=>['admin'=>'Admin panel','support'=>'Support','blog'=>'Resources'],
 default=>['jobs'=>'Find jobs','companies'=>'Companies','saved'=>'Saved jobs','blog'=>'Resources','pricing'=>'Pricing']
};
$more=match($role){
 'seeker'=>['saved'=>'Saved jobs','invites'=>'Invitations','resume'=>'Résumé builder','history'=>'Recently viewed','tools'=>'Career tools','blog'=>'Resources'],
 'employer'=>['companyedit'=>'Company profile','pool'=>'Talent pool','invites'=>'Sent invitations','team'=>'Team','billing'=>'Billing','tools'=>'Hiring tools','blog'=>'Resources'],
 default=>[]
};
if(isset($links['chat'])&&($n=val('SELECT count(*) FROM messages WHERE recipient=? AND seen IS NULL',$uid)))$links['chat'].=" ($n)";
?>
<header><div class="wrap bar">
<a class="word" href="?p=<?=array_key_first($links)?>"><img src="hirelane.png" alt="Hirelane"></a>
<button type="button" class="mobile plain" id="menu" aria-label="Menu" aria-expanded="false"><?=icon('menu')?></button>
<nav><?php foreach($links as $k=>$label)navLink($k,$label);?></nav>
<div class="right">
<?php if(!$uid):?><a class="employer" href="?p=register&r=employer">For employers</a><a class="outline" href="?p=login">Log in</a><a class="primary" href="?p=register">Sign up</a>
<?php else:if($role==='employer'):?><a class="primary" href="?p=edit">Post a job</a><?php endif;?>
<a href="?p=inbox" aria-label="Notifications (<?=$unread?>)"><?=icon('bell')?><?=$unread?"<b>$unread</b>":''?></a>
<details class="account"><summary aria-label="Account menu"><?=portrait()?></summary>
<div><strong><?=e($me['name'])?></strong>
<?php foreach(['profile'=>'My profile']+$more+['security'=>'Security','support'=>'Support'] as $k=>$label)navLink($k,$label);
action('logout',0,'Sign out','plain');?></div></details>
<?php endif;?></div></div></header>
