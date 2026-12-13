<?php
$totals=run('SELECT stage,COUNT(*) AS total FROM applications a JOIN jobs j ON j.id=a.job WHERE j.owner=? GROUP BY stage',$uid)->fetchAll(PDO::FETCH_KEY_PAIR);
$total=array_sum($totals);
echo '<section class="card stack"><div class="row"><h3>Hiring pipeline</h3><small>'.($total?round(100*($totals['Hired']??0)/$total,1):0).'% hired · all applications</small></div>';
if(!$total)echo '<p>Stage counts will appear after your first application.</p>';
foreach($stages as $status)if(isset($totals[$status]))echo '<a class="pipeline" href="?p=apps&amp;stage='.urlencode($status).'"><span>'.$status.'</span><progress value="'.$totals[$status].'" max="'.$total.'"></progress><strong>'.$totals[$status].'</strong></a>';
echo '</section>';
