<?php
require __DIR__."/ui.php";
function icon($name){
 $paths=['search'=>'M20 20l-5-5 M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0','pin'=>'M12 22S4 14 4 9a8 8 0 1 1 16 0c0 5-8 13-8 13 M15 9a3 3 0 1 1-6 0 3 3 0 1 1 6 0','bag'=>'M3 7h18v13H3zM8 7V4h8v3M3 11l9 3 9-3M12 12v4','save'=>'M5 3h14v18l-7-5-7 5z','bell'=>'M4 17h16l-2-4V9a6 6 0 1 0-12 0v4zM10 20q2 3 4 0M12 2v1','cash'=>'M6 4h13M6 9h13M7 4c10 0 10 10 0 10l8 7','filter'=>'M3 7h5m4 0h9M3 17h10m4 0h4M12 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0M17 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0','tick'=>'M5 12l5 5L20 7','clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2','arrow'=>'M4 12h16m-6-6 6 6-6 6','menu'=>'M3 6h18M3 12h18M3 18h18'];
 return '<svg aria-hidden="true" viewBox="0 0 24 24" class="ico"><path d="'.$paths[$name].'"/></svg>';
}
function logo($n){
 if($n<0)return sampleLogo($n);
 if(!empty(company($n)['logo']))return '<img class="logo real" src="?p=asset&amp;area=logo&amp;id='.(int)$n.'" alt="">';
 $i=abs($n-3)%6;
 return '<img class="logo real" alt="" src="company-'.$i.'.png">';
}
function portrait(){
 global $uid;
 $photo=val("SELECT id FROM portfolio WHERE uid=? AND section='Photo' ORDER BY id DESC LIMIT 1",$uid);
 $src=$photo?'?p=asset&amp;area=entry&amp;id='.$photo:'avatar-'.(($uid+2)%4).'.jpg';
 return '<img class="face" src="'.$src.'" alt="">';
}
function brand($j){return e($j['company']).(!empty($j['sample'])?' <span class="badge">Sample</span>':($j['verified']?' <span class="verified" title="Verified employer">'.icon('tick').'</span>':''));}
function age($t){$m=floor((time()-$t)/60);return $m<1?'Just now':($m<60?$m.'m ago':($m<1440?floor($m/60).'h ago':floor($m/1440).'d ago'));}
function stamp($t){
 global $uid;
 static $zone;
 $zone??=new DateTimeZone(($uid?val('SELECT zone FROM timezones WHERE uid=?',$uid):'')?:'Asia/Kolkata');
 return (new DateTimeImmutable('@'.(int)$t))->setTimezone($zone)->format('d M Y, g:i a T');
}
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
 echo '<div class="meta"><span>'.icon('pin').e($j['city']).($j['city']===$j['mode']?'':' ('.e($j['mode']).')').'</span><span>'.icon('bag').($j['exp']?$j['exp'].'+ years':'Fresher').'</span><span>'.icon('cash').salaryText($j).'</span></div>';
 tags($j['skills']);
}
function external($url){if($url)echo '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer">Visit website ↗</a>';}
function blank($s){echo '<section class="card empty">'.e($s).'</section>';}
function navLink($p,$s){global $page;echo '<a class="'.($page===$p?'current':'').'" href="?p='.$p.'">'.$s.'</a>';}
function jobState($j){return $j['blocked']?'Blocked':($j['state']==='Open'&&$j['deadline']<date('Y-m-d')?'Expired':$j['state']);}
$open=" FROM jobs j LEFT JOIN job_pay z ON z.job=j.id JOIN users u ON u.id=j.owner WHERE j.state='Open' AND j.blocked=0 AND u.active=1 AND j.deadline>='".date('Y-m-d')."'";
$companies=rows("SELECT u.id,u.company,u.verified,u.bio,u.website,COUNT(j.id) AS total".$open." GROUP BY u.id,u.company,u.verified,u.bio,u.website ORDER BY total DESC,u.id");
$samples=[];
if(in_array($page,['jobs','hub','companies','company','job'],true)){
 require __DIR__.'/samples.php';
 $allSamples=sampleOpenings();
 $slots=max(0,8-array_sum(array_column($companies,'total')));
 $samples=array_slice($allSamples,0,$slots,true);
 $companies=array_merge($companies,array_values($samples));
 if(in_array($page,['company','job'])&&$id<0)$samples=$allSamples;
}
$q=getv('q');$city=getv('city');$firm=(int)getv('firm');
$unread=$uid?val('SELECT count(*) FROM notices WHERE uid=? AND seen=0',$uid):0;
$bookmarks=$uid?run('SELECT job FROM saved WHERE uid=?',$uid)->fetchAll(PDO::FETCH_COLUMN):[];
$applied=$uid?run('SELECT job,id FROM applications WHERE seeker=?',$uid)->fetchAll(PDO::FETCH_KEY_PAIR):[];
if(!$uid&&!in_array($page,['jobs','companies','company','job','login','register','recover','confirm','stafflogin','pricing','blog','article']))go('p=login');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="<?=e($basePath)?>"><link rel="manifest" href="app.webmanifest"><meta name="theme-color" content="#214fe3"><link rel="icon" href="favicon.ico" sizes="16x16 32x32 48x48 64x64"><?php seoHead();?><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="brand.css"><link rel="stylesheet" href="portal.css"><script defer src="app.js"></script><script defer src="workspace.js"></script></head>
<body data-rev="<?=e($revision)?>">
<?php require __DIR__.'/nav.php';?>
<div id="update" hidden><button class="primary" type="button">Updates available · Refresh</button></div>
<?php foreach(['flash','error'] as $key)if(isset($_SESSION[$key])){echo '<div role="status" class="wrap '.$key.'">'.e($_SESSION[$key]).'</div>';if($role==='employer'&&$key==='error'&&str_contains($_SESSION[$key],'limit'))echo '<div class="wrap"><a class="primary" href="?p=pricing">Review upgrade options</a></div>';unset($_SESSION[$key]);}
try{
if($page==='jobs'||$page==='saved'):
$saved=$page==='saved';if($saved)role('seeker');
$filters=SEARCH_OPTIONS;
$sort=getv('sort','Random');
if($q&&$role==='seeker'&&!getv('pg'))logview('search',0,$q);
$terms=searchTerms($_GET);
[$where,$args]=jobQuery($terms,$saved?$uid:0);
$total=(int)val('SELECT COUNT(*)'.$where,...$args);
$pg=max(1,min((int)getv('pg'),(int)ceil($total/8)));
$order=$sort==='Highest salary'?'COALESCE(z.high_inr,j.ceiling*100000) DESC,j.created DESC,j.id DESC':($sort==='Most recent'?'promoted DESC,j.created DESC,j.id DESC':($sqlite?'RANDOM()':'RAND()'));
$jobs=rows('SELECT j.*,u.company,u.verified,z.low_inr,z.high_inr,z.unit,i.attributes AS extra,COALESCE(i.featured+i.sponsored,0) AS promoted'.$where." ORDER BY $order LIMIT 8 OFFSET ".(($pg-1)*8),...$args);
if($samples){
$previews=array_filter($samples,function($j)use($saved,$bookmarks,$firm,$q,$city,$filters){
 if(getv('days')||getv('verified'))return false;
 if(getv('education')&&stripos(decode($j['extra'])['Education']??'',getv('education'))===false)return false;
 if(($saved&&!in_array($j['id'],$bookmarks))||($firm&&$j['owner']!=$firm)||!matches($j,$q,$city))return false;
 foreach($filters as $key=>[$label,$opts]){
 $v=$j[$key];$idx=$key==='exp'?($v==0?0:($v<=3?1:($v<=6?2:3))):($v<10?0:($v<20?1:2));
 if(!empty($_GET[$key])&&!in_array(in_array($key,['exp','pay'])?$opts[$idx]:$v,(array)$_GET[$key],true))return false;
 }return true;
});
$jobs=array_merge($jobs,array_values($previews));
if($sort==='Highest salary')usort($jobs,fn($a,$b)=>$b['ceiling']<=>$a['ceiling']);
elseif($sort==='Random')shuffle($jobs);
}
$previewCount=count($previews??[]);

$base=$saved?'?p=saved':'?';
?>
<div class="hero"><div class="wrap">
<h1><?=$saved?'Your saved jobs':(cfg('Hero')?e(cfg('Hero')):'Find your <em>next role</em>')?></h1><p><?=e(cfg("Introduction"))?></p>
<?php if($role==='seeker'&&$terms):?><p><?=e(searchLabel($terms))?></p><?php endif;?>
<form id="search" class="search" action="<?=e(pageUrl(['p'=>$page]))?>"><?php if($firm)hiddenField('firm',$firm);?>
<label><?=icon('search')?><input aria-label="Job title, skills or company" name="q" placeholder="Job title, skills or company" value="<?=e($q)?>"></label>
<label><?=icon('pin')?><input aria-label="Location" name="city" placeholder="City or remote" value="<?=e($city)?>"></label><button class="primary">Search jobs</button></form>
<div class="popular">Popular searches <a href="?p=jobs&amp;exp[]=Fresher">Freshers</a><a href="?p=jobs&amp;kind[]=Internship">Internships</a> <?php foreach(['Product Designer','React','PHP','Data Analyst','Remote'] as $term):?><a href="?p=<?=$page?>&<?=$term==='Remote'?'city':'q'?>=<?=urlencode($term)?>"><?=$term?></a><?php endforeach;?></div>
</div></div>
<main class="wrap grid">
<aside class="card filters"><div class="row"><h3><?=icon('filter')?> Filters</h3><a href="<?=$base?>">Clear all</a></div>
<details><summary>More filters</summary><label><input form="search" type="checkbox" name="verified" <?=getv('verified')?'checked':''?>>Verified only</label><label>Posted within<select form="search" name="days"><?php foreach([0=>'Any time',1=>'24 hours',7=>'7 days',30=>'30 days'] as $v=>$l)echo '<option value="'.$v.'" '.((int)getv('days')===$v?'selected':'').'>'.$l.'</option>';?></select></label><input type="text" name="education" placeholder="Education" form="search" value="<?=e(getv('education'))?>"></details>
<?php foreach($filters as $key=>[$label,$opts]):?><details open><summary><?=$label?></summary>
<?php foreach($opts as $opt):?><label><input type="checkbox" form="search" name="<?=$key?>[]" value="<?=e($opt)?>" <?=in_array($opt,(array)($_GET[$key]??[]))?'checked':''?>><?=e($opt)?></label><?php endforeach;?></details><?php endforeach;?></aside>
<div class="stack results"><?php if($saved&&$total>=2):?>
<details class="card"><summary>Compare saved jobs on this page</summary>
<?php foreach($jobs as $item)echo '<div class="event"><strong>'.e($item['title'].' · '.$item['company']).'</strong><p>'.e(salaryText($item).' · '.$item['mode'].' · '.$item['city'].' · '.$item['exp'].'+ years').'</p><small>Apply by '.e($item['deadline']).'</small></div>';?>
</details><?php endif;?><div class="row"><h2><?=$total?> <?=$saved?'saved':'open'?> job<?=$total===1?'':'s'?><?php if($previewCount):?> · <?=$previewCount?> sample<?=$previewCount===1?'':'s'?><?php endif;?></h2><label class="sort">Sort by <select form="search" name="sort"><option <?=$sort==='Random'?'selected':''?>>Random</option><option <?=$sort==='Most recent'?'selected':''?>>Most recent</option><option <?=$sort==='Highest salary'?'selected':''?>>Highest salary</option></select></label></div>
<?php if($firm):?><a href="?">Clear company filter ×</a><?php endif;
if(!$jobs)blank($saved?'No matching saved openings. Use the bookmark icon to save a job.':'No matches. Try a broader search or clear the filters.');
foreach($jobs as $j):$jid=$j['id'];?>
<article class="card job"><div class="row"><div class="identity"><?=logo($j['owner'])?><div><h3><a href="?p=job&id=<?=$jid?>"><?=e($j['title'])?></a></h3><?=brand($j)?></div></div>
<?php if(!empty($j['sample'])):echo '<small>Preview only</small>';
elseif($role==='seeker'):action('save',$jid,icon('save').'<span class="sr">Toggle saved job</span>',in_array($jid,$bookmarks)?'plain marked':'plain');
elseif(!$uid):?><a class="plain" aria-label="Sign in to save" href="?p=login&id=<?=$jid?>"><?=icon('save')?></a><?php endif;?></div>
<?php if($j['promoted'])echo '<span class="badge">Promoted</span>';if(!empty(decode($j['extra'])['Urgent']))echo '<span class="badge">Urgent</span>';info($j);?>
<div class="row bottom"><span><?=!empty($j['sample'])?'Sample listing':icon('clock').' '.age($j['created'])?> &nbsp; · &nbsp; <?=e($j['kind'])?></span><a href="?p=job&id=<?=$jid?>"><?=isset($applied[$jid])?'Applied ✓':'View job '.icon('arrow')?></a></div></article>
<?php endforeach;?>
<div class="pages"><?php for($n=max(1,$pg-3);$n<=min($pg+3,ceil($total/8));$n++)echo '<a class="'.($pg==$n?'primary':'outline').'" href="?'.e(http_build_query(array_merge($_GET,['pg'=>$n]))).'">'.$n.'</a>';?></div>
</div>
<aside class="stack side">
<?php if(!$uid||$role==='seeker'):?><section class="card alert"><img src="mail.svg" alt=""><h3>Get job alerts</h3><p>Be the first to know about new roles matching your search.</p>
<?php if(!$uid):?><a class="primary" href="?p=login"><?=icon('bell')?> Create alert</a><?php else:form('alert');hiddenField('filters',encode($terms));$other=array_diff_key($terms,['q'=>1,'city'=>1]);if($other)echo '<small>'.e(searchLabel($other)).'</small>';input('Keywords','keyword',$q,'text','');input('Location','city',$city,'text','');btn('Create alert');echo '</form>';endif;?></section><?php endif;?>
<section class="card"><h3>Companies hiring</h3>
<?php foreach(array_slice($companies,0,5) as $c):?><a class="company" href="?p=company&amp;id=<?=$c['id']?>"><?=logo($c['id'])?><span><strong><?=e($c['company'])?></strong><small><?=!empty($c['sample'])?'Sample company':$c['total'].' open roles'?></small></span>›</a><?php endforeach;?><a href="?p=companies">All companies <?=icon('arrow')?></a></section>
</aside></main>
<?php else:?>
<main class="wrap inner stack <?= $page==='admin'?'console':(in_array($page,['hub','manage','portfolio','profile'])?'portal':'')?>">
<?php require __DIR__.'/pages.php';?>
</main>
<?php endif;
}catch(DomainException $ex){echo '<div class="wrap card">'.e($ex->getMessage()).' <a href="?">Browse jobs</a></div>';}?>
<footer class="wrap"><div class="actions"><a href="?p=stafflogin">Staff login</a><a href="?p=blog">Resources</a><a href="?p=pricing">Pricing</a><?php foreach(rows("SELECT title,slug FROM articles WHERE kind='Page' AND published BETWEEN 1 AND ?",time()) as $pg)echo '<a href="?p=article&amp;slug='.e($pg["slug"]).'">'.e($pg["title"]).'</a>';?></div><?=e(cfg("Footer"))?> © <?=date('Y')?> Hirelane &nbsp; · &nbsp; India <?=$demo?' · Local demo with fictional listings':''?></footer></body></html>
