<?php
const SEARCH_OPTIONS=[
 'mode'=>['Work mode',['Remote','Hybrid','On-site']],
 'kind'=>['Job type',['Full-time','Part-time','Contract','Internship']],
 'exp'=>['Experience',['Fresher','1–3 years','4–6 years','7+ years']],
 'pay'=>['Salary',['₹0–10 LPA','₹10–20 LPA','₹20+ LPA']]
];
function searchTerms($input){
 $result=[];
 foreach(['q'=>120,'city'=>100,'education'=>120] as $k=>$max){
  $v=$input[$k]??'';
  if(is_string($v)&&trim($v)!=='')$result[$k]=mb_strcut(trim($v),0,$max,'UTF-8');
 }
 foreach(['firm','days','verified'] as $k){
  $v=$input[$k]??'';
  if(!is_scalar($v)||!$v)continue;
  if($k==='verified')$result[$k]=1;
  elseif($k==='days'&&in_array((int)$v,[1,7,30],true))$result[$k]=(int)$v;
  elseif($k==='firm'&&(int)$v)$result[$k]=(int)$v;
 }
 foreach(SEARCH_OPTIONS as $k=>[$label,$values]){
  $selected=array_values(array_intersect($values,array_filter((array)($input[$k]??[]),'is_string')));
  if($selected)$result[$k]=$selected;
 }
 return $result;
}
function searchLabel($terms){
 $parts=[];
 foreach($terms as $key=>$v)$parts[]=match($key){
  'verified'=>'Verified only','days'=>'Last '.$v.' days','firm'=>account($v)['company']??'Company',
  default=>is_array($v)?implode(', ',$v):$v
 };
 return implode(' · ',$parts)?:'All new openings';
}
function jobQuery($terms,$savedBy=0){
 global $sqlite;
 $sql=" FROM jobs j JOIN users u ON u.id=j.owner LEFT JOIN job_pay z ON z.job=j.id LEFT JOIN jobinfo i ON i.job=j.id LEFT JOIN companies c ON c.uid=u.id
 WHERE j.state='Open' AND j.blocked=0 AND u.active=1 AND j.deadline>=?";
 $args=[date('Y-m-d')];
 if($savedBy){$sql.=' AND EXISTS(SELECT 1 FROM saved s WHERE s.job=j.id AND s.uid=?)';$args[]=$savedBy;}
 foreach($terms as $k=>$v){
  if(in_array($k,['q','city','education'])){
   $fields=match($k){
    'q'=>['j.title','u.company','j.skills','i.attributes','c.attributes'],
    'city'=>['j.city','j.mode'],
    default=>[$sqlite?"json_extract(i.attributes,'$.Education')":"JSON_UNQUOTE(JSON_EXTRACT(i.attributes,'$.Education'))"]
   };
   $parts=[];
   foreach($fields as $field){$parts[]="INSTR(LOWER($field),LOWER(?))>0";$args[]=$v;}
   $sql.=' AND ('.implode(' OR ',$parts).')';
  }elseif(isset(SEARCH_OPTIONS[$k])){
   $column=match($k){
    'exp'=>'CASE WHEN j.exp=0 THEN 0 WHEN j.exp<=3 THEN 1 WHEN j.exp<=6 THEN 2 ELSE 3 END',
    'pay'=>'CASE WHEN COALESCE(z.low_inr,j.pay*100000)<1000000 THEN 0 WHEN COALESCE(z.low_inr,j.pay*100000)<2000000 THEN 1 ELSE 2 END',
    default=>'j.'.$k
   };
   $sql.=' AND ('.$column.') IN ('.implode(',',array_fill(0,count($v),in_array($k,['exp','pay'])?'CAST(? AS SIGNED)':'?')).')';
   foreach($v as $value)$args[]=in_array($k,['exp','pay'])?array_search($value,SEARCH_OPTIONS[$k][1],true):$value;
  }elseif($k==='days'){$sql.=' AND j.created>=?';$args[]=time()-86400*$v;}
  elseif($k==='verified')$sql.=' AND u.verified=1';
  elseif($k==='firm'){$sql.=' AND j.owner=?';$args[]=$v;}
 }
 return [$sql,$args];
}
function openingAlerts($id){
 $job=one('SELECT j.title,j.owner,u.company FROM jobs j JOIN users u ON u.id=j.owner WHERE j.id=?',$id);
 $users=run('SELECT uid FROM follows WHERE company=?',$job['owner'])->fetchAll(PDO::FETCH_COLUMN);
 $queries=[];
 foreach(rows('SELECT uid,filters FROM saved_searches') as $a)$queries[$a['filters']][]=$a['uid'];
 foreach(rows('SELECT uid,keyword,city FROM alerts') as $a)$queries[encode(searchTerms(['q'=>$a['keyword'],'city'=>$a['city']]))][]=$a['uid'];
 foreach($queries as $json=>$ids){
  [$sql,$args]=jobQuery(searchTerms(decode($json)));$args[]=$id;
  if(val('SELECT 1'.$sql.' AND j.id=?',...$args))$users=array_merge($users,$ids);
 }
 foreach(array_unique($users) as $user){
  if(!account($user)['active']||blockedPair($user,$job['owner']))continue;
  $link='p=job&id='.$id;$message='New opening • '.$job['title'].' at '.$job['company'];
  if(!val('SELECT 1 FROM notices WHERE uid=? AND link=? AND message=?',$user,$link,$message)){
   if(PHP_SAPI==='cli')remind($user,$message,$link);else notice($user,$message,$link);
  }
 }
}
function screening($job){
 $questions=decode(val('SELECT attributes FROM jobinfo WHERE job=?',$job))['Screening questions']??'';
 return array_values(array_filter(array_map('trim',explode(chr(10),$questions)),'strlen'));
}

const PAY_UNITS=['Annual LPA','Monthly INR','Monthly stipend INR'];
function compensation($job){
 if(!isset($job['high_inr']))return $job;
 $job['pay']=$job['low_inr']/100000;
 $job['ceiling']=$job['high_inr']/100000;
 return $job;
}
function salaryText($job){
 $job=compensation($job);
 if(!$job['ceiling'])return 'Undisclosed';
 if(($job['unit']??PAY_UNITS[0])===PAY_UNITS[0])return '₹'.$job['pay'].'–'.$job['ceiling'].' LPA';
 return '₹'.number_format($job['low_inr']/12).'–'.number_format($job['high_inr']/12).' / month'.($job['unit']===PAY_UNITS[2]?' stipend':'');
}
