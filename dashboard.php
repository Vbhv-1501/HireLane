<?php
$days=getv('range','30 days');$begin=match($days){'Today'=>strtotime('today'),'7 days'=>strtotime('-6 days midnight'),'90 days'=>strtotime('-89 days midnight'),'This year'=>strtotime(date('Y-01-01')),'Custom'=>strtotime(getv('from'))?:0,default=>strtotime('-29 days midnight')};
$end=$days==='Custom'&&getv('until')?strtotime(getv('until').' 23:59:59'):time();
echo '<form class="card actions">';hiddenField('p','admin');selectBox('Period','range',['Today','7 days','30 days','90 days','This year','Custom'],$days);input('From','from',getv('from'),'date','');input('Until','until',getv('until'),'date','');btn('Apply');echo '</form>';
echo '<h3>Current marketplace</h3><div class="tiles">';
foreach(['Users'=>"users WHERE role<>'admin'",'Job seekers'=>"users WHERE role='seeker'",'Employers'=>"users WHERE role='employer'",'Verified employers'=>"users WHERE role='employer' AND verified=1",'Active users'=>"users WHERE active=1 AND role<>'admin'",'Suspended'=>'users WHERE active=0','New today'=>"users WHERE role<>'admin' AND created>=".strtotime('today'),'New this month'=>"users WHERE role<>'admin' AND created>=".strtotime(date('Y-m-01')),'Listings'=>'jobs','Open roles'=>'jobs WHERE state=\'Open\' AND blocked=0 AND deadline>=\''.date('Y-m-d').'\'','Pending'=>"jobs WHERE state='Pending'",'Rejected'=>"jobs WHERE state='Rejected'",'Expired'=>"jobs WHERE deadline<'".date('Y-m-d')."'",'Featured'=>'jobinfo WHERE featured=1','Sponsored'=>'jobinfo WHERE sponsored=1','Applications'=>'applications','Invitations'=>'invitations','Interviews'=>'interviews','Hired'=>"applications WHERE stage='Hired'",'Messages'=>'messages'] as $l=>$sql)metric($l,val('SELECT count(*) FROM '.$sql));
echo '</div><h3>Activity in selected period</h3>';
foreach(['Registrations'=>'users','New employers'=>"users WHERE role='employer'",'Listings'=>'jobs','Applications'=>'applications','Paid revenue (₹)'=>"payments WHERE state='Paid'"] as $label=>$source){
 $paid=str_starts_with($source,'payments');if($paid&&!can('Payments'))continue;$field=$paid?'paid':'created';$buckets=[];
 foreach(rows("SELECT $field AS ts,".($paid?'amount':'1')." AS units FROM $source ".(str_contains($source,'WHERE')?'AND':'WHERE')." $field BETWEEN ? AND ? ORDER BY $field",$begin,$end) as $r){
 $key=date($end-$begin>8000000?'Y-m':'d M',$r['ts']);$buckets[$key]=($buckets[$key]??0)+$r['units']/($paid?100:1);
 }
 echo '<div class="card stack"><h3>'.$label.' · '.array_sum($buckets).'</h3>';
 foreach($buckets as $date=>$value)echo '<div class="pipeline">'.$date.'<progress max="'.max(1,max($buckets)).'" value="'.$value.'"></progress>'.$value.'</div>';echo '</div>';
}
if(can('Payments')){
 echo '<h3>Billing overview</h3><div class="tiles">';
 metric('Verified receipts','₹'.number_format(val("SELECT SUM(amount) FROM payments WHERE state='Paid'")/100,2));
 metric('Paid employer accounts',val("SELECT COUNT(DISTINCT uid) FROM payments WHERE state='Paid'"));
 metric('Pending payments',val("SELECT COUNT(*) FROM payments WHERE state='Pending'"));
 metric('Failed payments',val("SELECT COUNT(*) FROM payments WHERE state='Failed'"));
 metric('Active subscriptions',val("SELECT COUNT(*) FROM subscriptions WHERE state='Active' AND (expires=0 OR expires>?)",time()));
 metric('Cancelled subscriptions',val("SELECT COUNT(*) FROM subscriptions WHERE state='Cancelled'"));echo '</div>';
}
echo '<h3>Plan distribution</h3>';
foreach(rows('SELECT p.name,COUNT(s.uid) AS total FROM plans p LEFT JOIN subscriptions s ON s.plan=p.id GROUP BY p.id,p.name') as $pl)echo '<div class="card row">'.e($pl['name']).'<strong>'.$pl['total'].'</strong></div>';
