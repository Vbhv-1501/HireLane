<?php
role('seeker');
$p=pref($uid);
$attrs=decode($p['attributes']??'');
$blocks=['headline'=>'Résumé headline','skills'=>'Key skills','bio'=>'Profile summary'];
$sections=['Experience'=>'Employment','Education'=>'Education','Skill'=>'Technical skills','Project'=>'Projects','Certification'=>'Certifications','Internship'=>'Internships','Photo'=>'Photos'];
$links=['Resume'=>'Résumé']+$blocks+$sections+['preferences'=>'Career & privacy','contact'=>'Personal details','password'=>'Password'];
?>
<section class="card profileTop">
<div><?php progressPhoto();photoButton();?></div>
<div class="stack">
<div class="row"><h1><?=e($me['name'])?></h1><a href="?p=profile#contact">Edit profile</a></div>
<p><?=e(implode(' · ',array_filter([$me['headline'],$attrs['Current company']??''])))?></p>
<div class="facts">
<span><?=icon('pin')?> <?=e($me['city']?:'Add city')?></span><span><?=e($me['email'])?></span>
<span><?=icon('bag')?> <?=isset($attrs['Experience years'])?e($attrs['Experience years']).' years':'Add experience'?></span>
<span><?=e($me['phone']?:'Add phone number')?></span>
</div></div></section>
<div class="work">
<aside class="card shortcuts"><h3>Quick links</h3>
<?php foreach($links as $key=>$label)echo '<a href="?p=profile#'.$key.'">'.$label.'</a>';?>
</aside>
<div class="stack">
<section class="card row tip"><div><h3>Profile <?=completion($me)?>% complete</h3><p>Check what’s missing or preview your résumé.</p></div><div class="actions"><a href="?p=tools">Checklist</a><a class="primary" href="?p=resume">Preview résumé</a></div></section>
<?php
if(isset($_SESSION['extract'])){
 echo '<section class="card stack"><h3>Extracted résumé text</h3><div class="pre">'.e($_SESSION['extract']).'</div></section>';
 $text=$_SESSION['extract'];
 form('importResume');echo '<small>Review the detected fields. Blank fields keep your current details.</small>';
 foreach(['phone'=> '/[+]?[0-9][0-9 ()-]{8,18}[0-9]/','skills'=>'/^ *(?:technical |key )?skills *[:-] *(.+)$/im','headline'=>'/^(?:headline|title|designation) *[:-] *(.+)$/im','website'=>'~https?://[^ <>\s]+~i'] as $key=>$pattern){
  preg_match($pattern,$text,$match);
  input(ucfirst($key),$key,trim($match[1]??$match[0]??''),'text','');
 }
 btn('Save reviewed details');echo '</form>';
 unset($_SESSION['extract']);
}
foreach(['Resume'=>'Résumé']+$blocks+$sections as $section=>$label){
 echo '<section class="card stack" id="'.$section.'"><h3>'.$label.'</h3>';
 if(isset($blocks[$section])){
  if($section==='skills')tags($me['skills']);else echo '<p class="pre">'.e($me[$section]).'</p>';
  echo '<details><summary>Edit '.e(strtolower($label)).'</summary>';
  form('summaryField');hiddenField('key',$section);
  area($section==='skills'?'Skills separated by commas':$label,$section,$me[$section]);btn('Save changes');
  echo '</form></details></section>';continue;
 }
 $items=rows('SELECT * FROM portfolio WHERE uid=? AND section=? ORDER BY id DESC',$uid,$section);
 if($section==='Resume'){
  if($me['cv']&&!in_array($me['cv'],array_column($items,'filekey')))linkTo('p=cv','Download current résumé');
  form('entry',0,'quickUpload drop');
  hiddenField('section','Resume');hiddenField('version_name','My résumé');
  echo '<label class="outline">'.($me['cv']?'Update':'Upload').' résumé<input type="file" name="file" required accept=".doc,.docx,.pdf"></label><p>PDF, DOC'.(class_exists('ZipArchive')?' or DOCX':'').' · up to 2 MB</p><noscript><button>Save résumé</button></noscript></form>';
 }
 foreach($items as $r){
  echo '<details><summary>'.e(array_values(decode($r['payload']))[0]).'</summary>';entryForm($section,$r);echo '</details><div class="actions">';
  if($r['filekey'])linkTo('p=asset&area=entry&id='.$r['id'],'Download');
  if($section==='Resume'){
   echo '<small>'.date('d M Y',$r['created']).'</small>';
   if($r['filekey']===$me['cv'])echo '<strong>Default</strong>';else action('defaultcv',$r['id'],'Set default');
   if((str_ends_with($r['filekey'],'.docx')&&class_exists('ZipArchive'))||(str_ends_with($r['filekey'],'.pdf')&&is_file(__DIR__.'/vendor/autoload.php')))action('extract',$r['id'],'Extract text');
  }
  action('removeEntry',$r['id'],'Delete');echo '</div>';
 }
 if($section==='Photo')photoButton();
 elseif($section!=='Resume'){echo '<details><summary>+ Add '.$section.'</summary>';entryForm($section);echo '</details>';}
 echo '</section>';
}
echo '<section id="preferences" class="card stack"><h3>Career preferences & privacy</h3>';form('preferences');
foreach(['discover'=>'Include me in verified employer searches','sharecv'=>'Share my default résumé with approved recruiters','chat'=>'Allow messages from verified recruiters','mailopt'=>'Email me activity notifications'] as $k=>$t)flag($k,$t,$p[$k]??0);
fields(PROFILE,$attrs);btn('Save preferences');echo '</form></section>';
echo '<section id="contact" class="card stack"><h3>Personal details</h3>';
form('contactDetails');input('Full name','name',$me['name']);input('City','city',$me['city'],'text','');input('Phone','phone',$me['phone'],'tel','');input('Website or portfolio','website',$me['website'],'url','');btn('Save profile');
echo '</form></section><details id="password" class="card"><summary>Change password</summary>';form('password');input('Current password','current','','password');input('New password','password','','password','required minlength="8" maxlength="72"');btn('Update password');echo '</form></details></div></div>';
