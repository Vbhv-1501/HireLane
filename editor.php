<?php
$a=$id?one('SELECT * FROM articles WHERE id=?',$id):[];
echo '<div class="actions">';linkTo(consoleLink('Content'),'New content','primary');linkTo('p=blog','Public blog');if($a)linkTo('p=article&slug='.$a['slug'],'Preview saved version');echo '</div>';
form('article',$id,'card stack');selectBox('Type','kind',['Blog','Page','Category','Email template'],$a['kind']??'Blog');
input('Title','title',$a['title']??'');input('Slug','slug',$a['slug']??'','text','required pattern="[a-z0-9-]+"');
echo '<div class="actions toolbar">';
foreach(['H1'=>'# ','H2'=>'## ','H3'=>'### ','Bold'=>'**','Italic'=>'*','Bullet'=>'- ','Number'=>'1. ','Quote'=>'> ','Code'=>'`','Link'=>'[','Table'=>'| A | B |'] as $k=>$v)echo '<button type="button" class="outline" data-format="'.e($v).'">'.$k.'</button>';echo '</div>';
area('Body · formatted text','content',$a['content']??'','required class="editor"');
input('Featured image','image','','file','accept="image/png,image/jpeg,image/webp"');
echo '<details><summary>Category, author & search settings</summary>';
fields(META,decode($a['metadata']??''));echo '</details>';
$live=$a && $a['published']>0 && $a['published']<=time();
$scheduled=$a && $a['published']>time();
echo '<h3>'.($live?'Published':($scheduled?'Scheduled for '.stamp($a['published']):'Draft')).'</h3>';
if($live && $a['kind']==='Blog')echo '<a href="'.e(articlePath($a['slug'])).'">View live post</a>';
echo '<div class="actions"><button class="'.($live?'primary':'outline').'" name="mode" value="'.($live?'Publish':'Draft').'">'.($live?'Update published content':'Save draft').'</button>';
echo $live?'<button class="outline" name="mode" value="Draft">Unpublish to draft</button>':'<button class="primary" name="mode" value="Publish">Publish now</button>';
echo '</div><div class="actions">';
input('Scheduled time (IST)','date',$scheduled?date('Y-m-d\TH:i',$a['published']):'','datetime-local','');
echo '<button class="outline" name="mode" value="Schedule">Schedule publication</button></div></form>';
if($a){echo '<details><summary>Remove permanently</summary>';action('deleteContent',$id,'Confirm deletion');echo '</details>';}
foreach(rows('SELECT * FROM articles ORDER BY id DESC') as $a)linkTo(consoleLink('Content',$a['id']),e($a['kind'].' · '.$a['title'].' · '.(!$a['published']?'Draft':($a['published']>time()?'Scheduled':'Live'))),'card');
