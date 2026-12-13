<?php
$n=one('SELECT count(*) AS total,count(accepted) AS accepted FROM invitations WHERE employer=?',$uid);
echo '<section class="card stack"><h3>Sourcing & conversion</h3><div class="tiles">';
metric('Invitations',$n['total']);metric('Acceptance',$n['total']?round(100*$n['accepted']/$n['total']).'%':'—');
metric('Job views',val("SELECT count(*) FROM history h JOIN jobs j ON h.objectid=j.id WHERE category='job' AND j.owner=?",$uid));echo '</div>';
foreach($list as $job){
 $views=val("SELECT count(*) FROM history WHERE category='job' AND objectid=?",$job['id']);
 echo '<div class="row"><strong>'.e($job['title']).'</strong><small>'.$views.' views · '.$job['total'].' applications · '.($views?round(100*$job['total']/$views,1).'%':'—').'</small></div>';
}linkTo('p=export','Download CSV');echo '<button class="outline print">Print / PDF</button></section>';
