<?php
require __DIR__."/ui.php";
function icon($name){
 $paths=['search'=>'M20 20l-5-5 M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0','pin'=>'M12 22S4 14 4 9a8 8 0 1 1 16 0c0 5-8 13-8 13 M15 9a3 3 0 1 1-6 0 3 3 0 1 1 6 0','bag'=>'M3 7h18v13H3zM8 7V4h8v3M3 11l9 3 9-3M12 12v4','save'=>'M5 3h14v18l-7-5-7 5z','bell'=>'M4 17h16l-2-4V9a6 6 0 1 0-12 0v4zM10 20q2 3 4 0M12 2v1','cash'=>'M6 4h13M6 9h13M7 4c10 0 10 10 0 10l8 7','filter'=>'M3 7h5m4 0h9M3 17h10m4 0h4M12 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0M17 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0','tick'=>'M5 12l5 5L20 7','clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2','arrow'=>'M4 12h16m-6-6 6 6-6 6','menu'=>'M3 6h18M3 12h18M3 18h18'];
 return '<svg aria-hidden="true" viewBox="0 0 24 24" class="ico"><path d="'.$paths[$name].'"/></svg>';
}
function logo($n){
 if(!empty(company($n)['logo']))return '<img class="logo real" src="?p=asset&amp;area=logo&amp;id='.(int)$n.'" alt="">';
 $i=abs($n-3)%6;
 $shapes=['<path d="M5 5h16v16H5zM22 5h13v13H22zM5 22h13v13H5z"/><circle cx="28" cy="28" r="7"/>','<ellipse cx="20" cy="20" rx="17" ry="8" transform="rotate(-42 20 20)" fill="none" stroke="white" stroke-width="4"/><circle cx="20" cy="20" r="5"/>','<path d="M20 4 38 14 20 24 2 14zM2 21l5-3 13 8 13-8 5 3-18 10zM2 28l5-3 13 8 13-8 5 3-18 10z"/>','<path d="M5 31V9l15 12L35 9v22h-7V23l-8 7-8-7v8z"/>','<path fill-rule="evenodd" d="M20 4a16 16 0 1 0 .1 0M20 12a8 8 0 1 0 .1 0"/><path d="m22 25 5-5 11 12-5 5z"/>','<path d="M20 1l4 14 14 5-14 4-4 15-4-15-14-4 14-5z"/>'];
 return '<svg class="logo c'.$i.'" viewBox="0 0 40 40">'.$shapes[$i].'</svg>';
}
function brand($j){return e($j['company']).($j['verified']?' <span class="verified" title="Verified employer">'.icon('tick').'</span>':'');}
function age($t){$m=floor((time()-$t)/60);return $m<1?'Just now':($m<60?$m.'m ago':($m<1440?floor($m/60).'h ago':floor($m/1440).'d ago'));}
function stamp($t){return date('d M Y, g:i a',$t).' IST';}
function form($act,$id=0,$class='stack'){
 global $token;
 echo '<form method="post" enctype="multipart/form-data" class="'.$class.'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="act" value="'.$act.'"><input type="hidden" name="target" value="'.(int)$id.'">';
}
function btn($label,$class='primary'){echo '<button class="'.$class.'">'.$label.'</button>';}
function action($act,$id,$label,$class='outline'){form($act,$id,'inline');btn($label,$class);echo '</form>';}
function input($label,$key,$v='',$type='text',$extra='required'){
 echo '<label>'.e($label).'<input name="'.$key.'" type="'.$type.'" value="'.e($v).'" '.$extra.'></label>';
}
function area($label,$key,$v='',$extra=''){echo '<label>'.e($label).'<textarea rows="4" name="'.$key.'" '.$extra.'>'.e($v).'</textarea></label>';}
function selectBox($label,$key,$options,$current=''){
 echo '<label>'.e($label).'<select name="'.$key.'">';
 foreach($options as $item)echo '<option '.($current===$item?'selected':'').'>'.e($item).'</option>';
 echo '</select></label>';
}
function tags($skills){echo '<div class="tags">';foreach(array_filter(array_map('trim',explode(',',$skills))) as $s)echo '<span>'.e($s).'</span>';echo '</div>';}
function info($j){
 echo '<div class="meta"><span>'.icon('pin').e($j['city']).($j['city']===$j['mode']?'':' ('.e($j['mode']).')').'</span><span>'.icon('bag').($j['exp']?$j['exp'].'+ years':'Fresher').'</span><span>'.icon('cash').($j['ceiling']?$j['pay'].'–'.$j['ceiling'].' LPA':'Undisclosed').'</span></div>';
 tags($j['skills']);
}
function external($url){if($url)echo '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">Visit website ↗</a>';}
function blank($s){echo '<section class="card empty">'.e($s).'</section>';}
function navLink($p,$s){global $page;echo '<a class="'.($page===$p?'current':'').'" href="?p='.$p.'">'.$s.'</a>';}
function jobState($j){return $j['blocked']?'Blocked':($j['state']==='Open'&&$j['deadline']<date('Y-m-d')?'Expired':$j['state']);}
$open=" FROM jobs j JOIN users u ON u.id=j.owner WHERE j.state='Open' AND j.blocked=0 AND u.active=1 AND j.deadline>='".date('Y-m-d')."'";
$companies=rows("SELECT u.id,u.company,u.verified,u.bio,u.website,COUNT(j.id) AS total".$open." GROUP BY u.id,u.company,u.verified,u.bio,u.website ORDER BY total DESC,u.id");
$q=getv('q');$city=getv('city');$firm=(int)getv('firm');
$unread=$uid?val('SELECT count(*) FROM notices WHERE uid=? AND seen=0',$uid):0;
$bookmarks=$uid?run('SELECT job FROM saved WHERE uid=?',$uid)->fetchAll(PDO::FETCH_COLUMN):[];
$applied=$uid?run('SELECT job,id FROM applications WHERE seeker=?',$uid)->fetchAll(PDO::FETCH_KEY_PAIR):[];
if(!$uid&&!in_array($page,['jobs','companies','company','job','login','register','recover','confirm','stafflogin','pricing','blog','article']))go('p=login');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="<?=e($basePath)?>"><?php seoHead();?><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="brand.css"><script defer src="app.js"></script><script defer src="workspace.js"></script></head>
<body data-rev="<?=e($revision)?>">
<header><div class="wrap bar"><a class="word" href="?"><svg viewBox="0 0 36 36"><rect width="36" height="36" rx="11" fill="#EC2E3A"/><path d="M8 25V11h5v6l10-6v-1h5v15h-5v-8l-10 6v2z" fill="white"/></svg><?=e(cfg('Platform name','Hirelane'))?></a>
<button type="button" class="mobile plain" id="menu" aria-label="Menu"><?=icon('menu')?></button><nav>
<?php navLink('jobs','Find jobs');navLink('companies','Companies');
if($role==='seeker'||!$uid)navLink('saved','Saved jobs');
if($role==='seeker')navLink('apps','Applications');
if($role==='employer'){navLink('manage','My jobs');navLink('apps','Applicants');}
if(in_array($role,['seeker','employer']))navLink('interviews','Interviews');
if($role==='admin')navLink('admin','Admin panel');
if(!$uid){navLink('blog','Resources');navLink('pricing','Pricing');}
if($uid){navLink('profile','Profile');action('logout',0,'Sign out','plain');}?>
</nav><div class="right">
<?php if(!$uid):?><a class="employer" href="?p=register&r=employer">For employers</a><a class="outline" href="?p=login">Log in</a><a class="primary" href="?p=register">Sign up</a>
<?php else:if($role==='employer'):?><a class="primary" href="?p=edit">Post a job</a><?php endif;?>
<a href="?p=inbox" aria-label="Notifications"><?=icon('bell')?><?=$unread?"<b>$unread</b>":''?></a><a href="?p=profile" class="avatar"><?=e(strtoupper(substr($me['name'],0,1)))?></a><?php endif;?></div></div></header><?php require __DIR__."/nav.php";?>
<div id="update" hidden><button class="primary" type="button">Updates available · Refresh</button></div>
<?php foreach(['flash','error'] as $key)if(isset($_SESSION[$key])){echo '<div role="status" class="wrap '.$key.'">'.e($_SESSION[$key]).'</div>';if($role==='employer'&&$key==='error'&&str_contains($_SESSION[$key],'limit'))echo '<div class="wrap"><a class="primary" href="?p=pricing">Review upgrade options</a></div>';unset($_SESSION[$key]);}
try{
if($page==='jobs'||$page==='saved'):
$saved=$page==='saved';if($saved)role('seeker');
$filters=['mode'=>['Work mode',$modes],'kind'=>['Job type',$kinds],'exp'=>['Experience',['Fresher','1–3 years','4–6 years','7+ years']],'pay'=>['Salary',['₹0–10 LPA','₹10–20 LPA','₹20+ LPA']]];
$sort=getv('sort','Most recent');
if($q&&$role==='seeker'&&!getv('pg'))logview('search',0,$q);
$jobs=rows("SELECT j.*,u.company,u.verified, (SELECT attributes FROM jobinfo WHERE job=j.id) AS extra,(SELECT attributes FROM companies WHERE uid=j.owner) AS industry,COALESCE((SELECT featured+sponsored FROM jobinfo WHERE job=j.id),0) AS promoted".$open.($sort==='Highest salary'?' ORDER BY j.ceiling DESC,j.created DESC':' ORDER BY promoted DESC,j.created DESC'));
$jobs=array_filter($jobs,function($j)use($saved,$bookmarks,$firm,$q,$city,$filters){
 if(getv('verified')&&!$j['verified']||getv('days')&&$j['created']<time()-86400*(int)getv('days'))return false;
 if(getv('education')&&stripos(decode($j['extra'])['Education']??'',getv('education'))===false)return false;
 if(($saved&&!in_array($j['id'],$bookmarks))||($firm&&$j['owner']!=$firm)||!matches($j,$q,$city))return false;
 foreach($filters as $key=>[$label,$opts]){
 $v=$j[$key];$idx=$key==='exp'?($v==0?0:($v<=3?1:($v<=6?2:3))):($v<10?0:($v<20?1:2));
 if(!empty($_GET[$key])&&!in_array(in_array($key,['exp','pay'])?$opts[$idx]:$v,(array)$_GET[$key],true))return false;
 }return true;
});
$base=$saved?'?p=saved':'?';
?>
<div class="hero"><div class="wrap">
<h1><?=$saved?'Your saved jobs':(cfg('Hero')?e(cfg('Hero')):'Find your <em>next role</em>')?></h1><p><?=e(cfg("Introduction"))?></p>
<form id="search" class="search"><input type="hidden" name="p" value="<?=$page?>">
<label><?=icon('search')?><input aria-label="Job title, skills or company" name="q" placeholder="Job title, skills or company" value="<?=e($q)?>"></label>
<label><?=icon('pin')?><input aria-label="Location" name="city" placeholder="City or remote" value="<?=e($city)?>"></label><button class="primary">Search jobs</button></form>
<div class="popular">Popular searches <?php foreach(['Product Designer','React','PHP','Data Analyst','Remote'] as $term):?><a href="?p=<?=$page?>&<?=$term==='Remote'?'city':'q'?>=<?=urlencode($term)?>"><?=$term?></a><?php endforeach;?></div>
</div></div>
<main class="wrap grid">
<aside class="card filters"><div class="row"><h3><?=icon('filter')?> Filters</h3><a href="<?=$base?>">Clear all</a></div>
<details><summary>More filters</summary><label><input form="search" type="checkbox" name="verified" <?=getv('verified')?'checked':''?>>Verified only</label><label>Posted within<select form="search" name="days"><?php foreach([0=>'Any time',1=>'24 hours',7=>'7 days',30=>'30 days'] as $v=>$l)echo '<option value="'.$v.'" '.((int)getv('days')===$v?'selected':'').'>'.$l.'</option>';?></select></label><input type="text" name="education" placeholder="Education" form="search" value="<?=e(getv('education'))?>"></details>
<?php foreach($filters as $key=>[$label,$opts]):?><details open><summary><?=$label?></summary>
<?php foreach($opts as $opt):?><label><input type="checkbox" form="search" name="<?=$key?>[]" value="<?=e($opt)?>" <?=in_array($opt,(array)($_GET[$key]??[]))?'checked':''?>><?=e($opt)?></label><?php endforeach;?></details><?php endforeach;?></aside>
<div class="stack results"><div class="row"><h2><?=count($jobs)?> <?=$saved?'saved':'open'?> job<?=count($jobs)===1?'':'s'?></h2><label class="sort">Sort by <select form="search" name="sort"><option>Most recent</option><option <?=$sort==='Highest salary'?'selected':''?>>Highest salary</option></select></label></div>
<?php if($firm):?><a href="?">Clear company filter ×</a><?php endif;
if(!$jobs)blank($saved?'No matching saved openings. Use the bookmark icon to save a job.':'No matches. Try a broader search or clear the filters.');
$pg=max(1,min((int)getv('pg'),ceil(count($jobs)/8)));
foreach(array_slice($jobs,($pg-1)*8,8) as $j):$jid=$j['id'];?>
<article class="card job"><div class="row"><div class="identity"><?=logo($j['owner'])?><div><h3><a href="?p=job&id=<?=$jid?>"><?=e($j['title'])?></a></h3><?=brand($j)?></div></div>
<?php if($role==='seeker'):action('save',$jid,icon('save').'<span class="sr">Toggle saved job</span>',in_array($jid,$bookmarks)?'plain marked':'plain');
elseif(!$uid):?><a class="plain" aria-label="Sign in to save" href="?p=login&id=<?=$jid?>"><?=icon('save')?></a><?php endif;?></div>
<?php if($j['promoted'])echo '<span class="badge">Promoted</span>';if(!empty(decode($j['extra'])['Urgent']))echo '<span class="badge">Urgent</span>';info($j);?>
<div class="row bottom"><span><?=icon('clock')?> <?=age($j['created'])?> &nbsp; · &nbsp; <?=e($j['kind'])?></span><a href="?p=job&id=<?=$jid?>"><?=isset($applied[$jid])?'Applied ✓':'View job '.icon('arrow')?></a></div></article>
<?php endforeach;?>
<div class="pages"><?php for($n=1;$n<=ceil(count($jobs)/8);$n++)echo '<a class="'.($pg==$n?'primary':'outline').'" href="?'.e(http_build_query(array_merge($_GET,['pg'=>$n]))).'">'.$n.'</a>';?></div>
</div>
<aside class="stack side">
<?php if(!$uid||$role==='seeker'):?><section class="card alert"><img src="mail.svg" alt=""><h3>Get job alerts</h3><p>Be the first to know about new roles matching your search.</p>
<?php if(!$uid):?><a class="primary" href="?p=login"><?=icon('bell')?> Create alert</a><?php else:form('alert');input('Keywords','keyword',$q,'text','');input('Location','city',$city,'text','');btn('Create alert');echo '</form>';endif;?></section><?php endif;?>
<section class="card"><h3>Companies hiring</h3>
<?php foreach(array_slice($companies,0,5) as $c):?><a class="company" href="?p=company&amp;id=<?=$c['id']?>"><?=logo($c['id'])?><span><strong><?=e($c['company'])?></strong><small><?=$c['total']?> open roles</small></span>›</a><?php endforeach;?><a href="?p=companies">All companies <?=icon('arrow')?></a></section>
</aside></main>
<?php else:?>
<main class="wrap inner stack <?= $page==='admin'?'console':''?>">
<?php require __DIR__.'/pages.php';?>
</main>
<?php endif;
}catch(DomainException $ex){echo '<div class="wrap card">'.e($ex->getMessage()).' <a href="?">Browse jobs</a></div>';}?>
<footer class="wrap"><div class="actions"><a href="?p=stafflogin">Staff login</a><a href="?p=blog">Resources</a><a href="?p=pricing">Pricing</a><?php foreach(rows("SELECT title,slug FROM articles WHERE kind='Page' AND published BETWEEN 1 AND ?",time()) as $pg)echo '<a href="?p=article&amp;slug='.e($pg["slug"]).'">'.e($pg["title"]).'</a>';?></div><?=e(cfg("Footer"))?> © <?=date('Y')?> Hirelane &nbsp; · &nbsp; India <?=$demo?' · Local demo with fictional listings':''?></footer></body></html>
