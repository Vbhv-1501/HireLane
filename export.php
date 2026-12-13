<?php
if(can('Payments'))$data=rows('SELECT reference,uid,plan,cycle,amount AS amount_paise,provider,state,created,paid FROM payments');
elseif($role==='employer'&&limitFor($uid,'analytics'))$data=rows('SELECT j.id,j.title,j.state,COUNT(a.id) AS applicants,SUM(CASE WHEN a.stage=\'Hired\' THEN 1 ELSE 0 END) AS hired FROM jobs j LEFT JOIN applications a ON a.job=j.id WHERE j.owner=? GROUP BY j.id,j.title,j.state',$uid);
else{http_response_code(403);exit;}
header('Content-Type: text/csv;charset=utf-8');header('Content-Disposition: attachment;filename=hirelane.csv');$f=fopen('php://output','w');
if($data)fputcsv($f,array_keys($data[0]),',','"','');
foreach($data as $r)fputcsv($f,array_map(fn($v)=>preg_match('/^[=+@\-\s]/',(string)$v)?"'".$v:$v,$r),',','"','');exit;
