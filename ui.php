<?php
function hiddenField($k,$v){echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';}
function flag($key,$label,$value=false){echo '<label class="check"><input type="checkbox" name="'.e($key).'" '.($value?'checked':'').'> '.e($label).'</label>';}
function fields($keys,$data=[]){
 echo '<div class="fields">';foreach($keys as $k){
 $key=keyFor($k);$v=$data[$k]??'';
 if(in_array($k,['Description','Responsibilities','Objective','Achievements','Screening questions','Culture','Benefits','Mission']))area($k==='Screening questions'?'Screening questions · one per line, up to 10':$k,$key,$v);
 elseif(in_array($k,['Working now','Urgent','Noindex','Featured']))flag($key,$k,$v);
 else input($k,$key,$v,($k==='Publish at'?'datetime-local':(str_ends_with($k,' date')?'date':'text')),'');
 }echo '</div>';
}
function recordView($data,$private=false){
 echo '<dl>';foreach($data as $k=>$v){
 if(!$private&&str_starts_with($k,'Private'))continue;
 if($v==='')continue;
 echo '<dt>'.e($k).'</dt><dd>'.(linkSafe($v)?'<a rel="noopener noreferrer" target="_blank" href="'.e($v).'">'.e($v).'</a>':e($v)).'</dd>';
 }echo '</dl>';
}
function media($area,$id,$style='portrait'){echo '<img alt="" class="'.$style.'" src="?p=asset&amp;area='.$area.'&amp;id='.(int)$id.'">';}
function profileCard($u,$complete=true){
 global $uid,$page;
 $id=$u['id'];echo '<section class="card stack"><div class="identity">';
 $photo=val("SELECT id FROM portfolio WHERE section='Photo' AND uid=? ORDER BY id DESC LIMIT 1",$id);
 if($photo)media('entry',$photo);
 echo '<div><h2>'.e($u['name']).'</h2>'.e($u['headline'].' · '.$u['city']).'</div></div>';
 tags($u['skills']);if(!$complete){linkTo('p=candidate&id='.$id,'Open candidate');echo '</section>';return;}
 echo '<p class="pre">'.e($u['bio']).'</p>';external($u['website']);
 if($id==$uid||can('People'))echo '<div>'.e($u['email'].' · '.$u['phone']).'</div>';
 recordView(decode(pref($id)['attributes']??''),$page!=='resume'&&($id==$uid||can('People')));
 foreach(rows("SELECT * FROM portfolio WHERE uid=? AND section NOT IN ('Resume','Photo') ORDER BY section,id DESC",$id) as $r){
 echo '<h3>'.e($r['section']).'</h3>';recordView(decode($r['payload']));if($r['filekey'])linkTo('p=asset&area=entry&id='.$r['id'],'Attachment');
 }echo '</section>';
}
function entryForm($section,$entry=[]){
 form('entry',$entry['id']??0);hiddenField('section',$section);fields(SECTIONS[$section],decode($entry['payload']??''));
 if(in_array($section,['Photo','Resume','Project','Certification']))input('Attachment · max 2 MB','file','','file','');
 btn($entry?'Update':'Add '.$section);echo '</form>';
}
function completion($u){
 $items=[$u['headline'],$u['city'],$u['skills'],$u['cv'],$u['bio'],$u['phone']];
 foreach(['Education','Experience','Project','Skill'] as $k)$items[]=val('SELECT count(*) FROM portfolio WHERE uid=? AND section=?',$u['id'],$k);
 return count(array_filter($items))*10;
}
function simpleJob($j){
 echo '<article class="card stack"><div class="identity">'.logo($j['owner']).'<div><h3><a href="?p=job&id='.$j['id'].'">'.e($j['title']).'</a></h3>'.brand($j).'</div></div>';info($j);echo '</article>';
}
function photoButton(){
 form('photo',0,'quickUpload');
 echo '<label class="outline">Upload photo<input required type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label><noscript><button>Save photo</button></noscript></form>';
}
function progressPhoto(){
 global $me;
 $size=completion($me);
 echo '<div class="ring done'.$size.'">'.portrait().'<strong>'.$size.'%</strong></div>';
}
