<?php
check(in_array($role,['employer','seeker']));
echo '<h1>'.($role==='seeker'?'Career tools':'Recruiter tools').'</h1>';
if($role==='seeker'){
 $jobs=rows('SELECT j.*,z.low_inr,z.high_inr,z.unit'.$open.' ORDER BY j.created DESC');
 $jobs=array_map('compensation',$jobs);
 $skills=array_map('trim',explode(',',strtolower($me['skills'])));
 echo '<section class="card stack"><h3>Résumé checklist</h3><p>Profile completeness · '.completion($me).'%</p>';
 foreach(['headline','skills','bio','cv','city','phone'] as $key)if(!$me[$key])echo '<p>Complete your '.e($key).'</p>';
 foreach(['Education','Experience','Project','Skill'] as $key)if(!val('SELECT count(*) FROM portfolio WHERE uid=? AND section=?',$uid,$key))echo '<p>Add '.e($key).'</p>';
 linkTo('p=portfolio','Update career profile');echo '</section>';
 echo '<details class="card"><summary>Monthly pay estimate</summary><div class="stack">';
 input('Annual package in LPA','package','','number','min="0" step="0.01"');
 input('Annual variable and non-cash benefits in ₹','variable',0,'number','min="0"');
 input('Estimated monthly deductions in ₹','deductions',0,'number','min="0"');
 echo '<output id="takeHome" aria-live="polite"></output><small>Based on the amounts you enter. Taxes and deductions are not calculated automatically.</small></div></details>';
 if($jobs){
 echo '<form class="card stack">';hiddenField('p','tools');echo '<label>Compare your skills with a role<select name="id">';
 foreach($jobs as $j)echo '<option value="'.$j['id'].'" '.($id==$j['id']?'selected':'').'>'.e($j['title'].' · '.$j['city']).'</option>';
 echo '</select></label>';btn('Compare skills & salary');echo '</form>';
 if($id){
 $j=findJob($id);check(available($j));$need=array_filter(array_map('trim',explode(',',strtolower($j['skills']))));
 $gap=array_diff($need,$skills);
 echo '<section class="card stack"><h3>'.count(array_intersect($need,$skills)).' of '.count($need).' listed skills matched</h3>';
 if($gap){echo '<p>Skills to explore</p>';tags(implode(',',$gap));}
 $mid=[];foreach($jobs as $other)if($other['ceiling']&&$other['mode']===$j['mode'])$mid[]=($other['pay']+$other['ceiling'])/2;
 if($mid)echo '<p>Average range midpoint for '.count($mid).' disclosed '.e($j['mode']).' listings on Hirelane · ₹'.round(array_sum($mid)/count($mid),1).' LPA</p>';
 echo '<h3>Interview practice</h3>';foreach($need as $skill)echo '<p>When did you use '.e($skill).' to solve a problem? Explain your decision, an alternative and the result.</p>';echo '</section>';
 }}
}
if(getenv('OPENAI_API_KEY')&&getenv('OPENAI_MODEL')){
 form('assist',0,'card stack');selectBox('Writing assistant','kind',$role==='seeker'?['Professional summary','Interview practice questions']:['Job description']);area('Facts and context','context','','required');flag('consent','Send these facts to OpenAI for this draft');btn('Generate draft');echo '</form>';
 if(isset($_SESSION['draft'])){echo '<div class="card pre">'.e($_SESSION['draft']).'</div>';unset($_SESSION['draft']);}
}
