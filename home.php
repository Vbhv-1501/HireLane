<?php
role('seeker');
$visits=val("SELECT COUNT(*) FROM history WHERE category='profile' AND objectid=?",$uid);
$invites=val('SELECT count(*) FROM invitations WHERE candidate=?',$uid);
$meetings=val("SELECT count(*) FROM interviews i JOIN applications a ON a.id=i.app WHERE a.seeker=? AND a.stage='Interview' AND i.starts>?", $uid,time());
$jobs=rows('SELECT j.*,u.company,u.verified'.$open.' ORDER BY j.created DESC,j.id DESC');
$jobs=array_merge($jobs,array_values($samples));
$skills=array_filter(array_map('trim',explode(',',strtolower($me['skills']))));
foreach($jobs as &$job)$job['score']=count(array_intersect($skills,array_map('trim',explode(',',strtolower($job['skills'])))));
unset($job);
$tab=getv('show','matches');
if($tab==='matches')usort($jobs,fn($a,$b)=>$b['score']<=>$a['score']);
if($tab==='saved')$jobs=array_filter($jobs,fn($j)=>in_array($j['id'],$bookmarks));
?>
<div class="desk">
<aside class="card bioBox">
<?php progressPhoto();?>
<h3><?=e($me['name'])?></h3><p><?=e($me['headline']?:'Add your headline')?></p>
<a class="primary" href="?p=profile">View profile</a>
<div class="performance"><h3>Profile performance</h3><div class="row"><a href="?p=history">Profile visits<b><?=$visits?></b></a><a href="?p=invites">Invitations<b><?=$invites?></b></a></div></div>
<div class="shortcuts"><?php foreach(['profile'=>'Edit profile','saved'=>'Saved jobs','history'=>'Recent searches','resume'=>'Résumé builder','tools'=>'Career tools'] as $k=>$label)navLink($k,$label);?></div>
</aside>
<div class="stack">
<section class="card welcome stack"><h1>Find your next role</h1>
<form class="finder"><input type="hidden" name="p" value="jobs"><input aria-label="Search jobs" name="q" placeholder="Job title, skill or company"><button class="primary"><?=icon('search')?> Search</button></form></section>
<section class="card stack"><div class="row"><h2>Recommended jobs for you</h2><a href="?p=<?=$tab==='saved'?'saved':'jobs'?>">View all</a></div>
<div class="tabs"><?php foreach(['matches'=>'By skills','latest'=>'Latest','saved'=>'Saved ('.count($bookmarks).')'] as $key=>$label)echo '<a '.($key===$tab?'aria-current="page"':'').' href="?p=hub&amp;show='.$key.'">'.$label.'</a>';?></div>
<div class="jobStrip"><?php foreach(array_slice($jobs,0,8) as $j):?>
<a href="?p=job&amp;id=<?=$j['id']?>"><div class="row"><?=logo($j['owner'])?><small><?=!empty($j['sample'])?'Preview':age($j['created'])?></small></div><h3><?=e($j['title'])?></h3><?=brand($j)?><p><?=icon('pin')?> <?=e($j['city'])?></p></a>
<?php endforeach;?></div><?php if(!$jobs)echo '<p>No open jobs here yet.</p>';?>
<div class="slideControls" hidden><button class="outline" aria-label="Previous jobs">←</button> <button class="outline" aria-label="Next jobs">→</button></div></section>
<section class="card stack"><div class="row"><h2>Companies hiring</h2><a href="?p=companies">View all</a></div>
<?php foreach(array_slice($companies,0,4) as $co)echo '<a class="row" href="?p=company&amp;id='.$co['id'].'"><span class="identity">'.logo($co['id']).brand($co).'</span>'.(!empty($co['sample'])?'Preview':$co['total'].' open').'</a>';?></section>
</div>
<aside class="stack"><section class="card shortcuts"><h3>My activity</h3>
<?php foreach(['apps'=>['Applications',count($applied)],'interviews'=>['Upcoming interviews',$meetings],'invites'=>['Invitations',$invites],'inbox'=>['Unread alerts',$unread]] as $k=>[$label,$count])echo '<a class="row" href="?p='.$k.'">'.$label.'<b>'.$count.'</b></a>';?></section>
<section class="card stack tip"><h3><?=$me['cv']?'Review your résumé':'Add your résumé'?></h3><p>Keep your experience and skills up to date for your next application.</p><a href="?p=profile#Resume">Manage résumé →</a></section>
<section class="card stack"><h3>Career resources</h3><a href="?p=tools">Practice interviews →</a><a href="?p=blog">Read articles →</a></section></aside>
</div>
