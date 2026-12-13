<?php
check(in_array($role,['seeker','employer']));
$hiring=$role==='employer';
echo '<h1>Interviews</h1>';
$meetings=rows("SELECT i.*,j.title,u.company,s.name FROM interviews i JOIN applications a ON a.id=i.app JOIN jobs j ON a.job=j.id JOIN users u ON u.id=j.owner JOIN users s ON s.id=a.seeker WHERE a.stage='Interview' AND ".($hiring?'j.owner':'a.seeker')."=? ORDER BY i.starts",$uid);
if(!$meetings)blank('No interviews scheduled yet.');
foreach($meetings as $m){
 echo '<a class="card stack" href="?p=thread&amp;id='.$m['app'].'"><div class="row"><h3>'.e($m['title']).'</h3><span class="badge">'.e($m['reply']).'</span></div><div>'.e($hiring?$m['name']:$m['company']).' · '.stamp($m['starts']).($m['starts']<time()?' · Past':'').'</div><div>'.e($m['location']).'</div></a>';
}
