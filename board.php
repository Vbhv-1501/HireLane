<?php
$columns=array_fill_keys($stages,[]);
$moves=['Viewed','In review','Shortlisted','Assessment','Selected','Offer'];
foreach($list as $a){
 if($id&&$a['job']!=$id)continue;
 if($q&&stripos($a['title'].' '.$a['name'].' '.$a['company'],$q)===false)continue;
 if(in_array(getv('stage'),$stages)&&getv('stage')!==$a['stage'])continue;
 $columns[$a['stage']][]=$a;
}
echo '<p>Drag a card or use Move. Open an application to schedule interviews or make a final decision.</p><div class="hiringBoard">';
foreach($columns as $stage=>$items){
 if(!$items&&!in_array($stage,$moves))continue;
 echo '<section class="stack" data-drop="'.(in_array($stage,$moves)?$stage:'').'"><h3>'.$stage.' · '.count($items).'</h3>';
 foreach($items as $a){
  $move=!in_array($stage,['Interview','Hired','Rejected','Withdrawn']);
  echo '<article class="card stack" draggable="'.($move?'true':'false').'">';
  linkTo('p=thread&id='.$a['id'],e($a['name']),'');echo '<small>'.e($a['title']).'</small>';
  if($move){
   form('boardMove',$a['id']);hiddenField('from',$stage);
   selectBox('Move to','stage',array_diff($moves,[$stage]));btn('Move','outline');echo '</form>';
  }
  echo '</article>';
 }
 echo '</section>';
}
echo '</div>';
