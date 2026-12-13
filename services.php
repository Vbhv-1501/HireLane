<?php
function formatted($src){
 $table=false;$list='';
 foreach(preg_split('/\R/',$src) as $line){
 if(str_starts_with($line,'|')){
 if($list){echo "</$list>";$list='';}
 if(!$table)echo '<table>';$table=true;echo '<tr>';foreach(explode('|',trim($line,'|')) as $cell)echo '<td>'.e($cell).'</td>';echo '</tr>';continue;
 }
 if($table){echo '</table>';$table=false;}
 $kind=preg_match('/^\d+\. /',$line)?'ol':(str_starts_with($line,'- ')?'ul':'');
 if($list!==$kind){if($list)echo "</$list>";$list=$kind;if($list)echo "<$list>";}
 $tag=$list?'li':'p';
 foreach(['### '=>'h3','## '=>'h2','# '=>'h1','> '=>'blockquote'] as $prefix=>$name)if(str_starts_with($line,$prefix)){$tag=$name;$line=substr($line,strlen($prefix));break;}
 $line=e(preg_replace('/^(?:- |\d+\. )/','',$line));
 $line=preg_replace(['/\*\*(.+?)\*\*/','/\*([^*]+)\*/','/`([^`]+)`/'],['<strong>$1</strong>','<em>$1</em>','<code>$1</code>'],$line);
 $line=preg_replace_callback('~\[([^\]]+)\]\((https?://[^\s)]+)\)~',fn($m)=>'<a href="'.$m[2].'" rel="noopener">'.$m[1].'</a>',$line);
 echo "<$tag>$line</$tag>";
 }if($list)echo "</$list>";if($table)echo '</table>';
}
switch($page){
case 'blog':
 echo '<h1>Career resources</h1><form class="actions">';hiddenField('p','blog');input('Search','q',$q,'text','');btn('Search');echo '</form><div class="actions">';linkTo('p=blog','Latest');linkTo('p=blog&popular=1','Popular');
 foreach(rows("SELECT * FROM articles WHERE kind='Category' AND published BETWEEN 1 AND ?",time()) as $cat)linkTo('p=blog&category='.urlencode($cat['title']),e($cat['title']));
 echo '</div>';
 $posts=rows("SELECT * FROM articles WHERE kind='Blog' AND published BETWEEN 1 AND ? ORDER BY ".(getv('popular')?'hits DESC,':'')."published DESC",time());
 $posts=array_filter($posts,fn($r)=>(!$q||stripos($r['title'].' '.$r['content'].' '.$r['metadata'],$q)!==false)&&(!getv('category')||getv('category')===(decode($r['metadata'])['Category']??'')));
 if(!getv('popular'))usort($posts,fn($x,$y)=>(int)!empty(decode($y['metadata'])['Featured'])<=>(int)!empty(decode($x['metadata'])['Featured']));
 if(!$posts)blank('No articles available yet.');
 foreach(array_slice($posts,max(0,(int)getv('pg')-1)*9,9) as $a){
 $m=decode($a['metadata']);echo '<article class="card stack">';if($a['image'])media('article',$a['id'],'cover');echo '<small>'.e(($m['Category']??'Career guide').' · '.date('d M Y',$a['published'])).'</small><h2><a href="'.articlePath($a['slug']).'">'.e($a['title']).'</a></h2><p>'.e($m['Description']??'').'</p></article>';
 }echo '<div class="actions">';for($i=1;$i<=ceil(count($posts)/9);$i++)linkTo(http_build_query(array_merge($_GET,['p'=>'blog','pg'=>$i])),(string)$i);echo '</div>';break;
case 'article':
 $a=one('SELECT * FROM articles WHERE slug=?',getv('slug'));
 check($a&&(can('Content')||(in_array($a['kind'],['Blog','Page'])&&$a['published']>0&&$a['published']<=time())),'Article unavailable.');
 $m=decode($a['metadata']);if(!can('Content'))run('UPDATE articles SET hits=hits+1 WHERE id=?',$a['id']);
 echo '<article class="card stack story"><h1>'.e($a['title']).'</h1><small>'.e($m['Author']??'Hirelane').' · '.($a['published']?date('d M Y',$a['published']):'Draft').' · '.max(1,ceil(str_word_count($a['content'])/220)).' min read</small>';
 if($a['image'])media('article',$a['id'],'cover');formatted($a['content']);echo '</article>';linkTo('p=blog&category='.urlencode($m['Category']??''),'Related resources');break;
case 'support':require __DIR__.'/support.php';break;
case 'pricing':case 'billing':case 'invoice':require __DIR__.'/finance.php';break;
default:blank('Page unavailable.');
}
