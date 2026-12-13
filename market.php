<?php
switch($page){
case 'portfolio':
 role('seeker');$p=pref($uid);titleRow('Career profile · '.completion($me).'%','p=profile','Contact & summary');
 if(isset($_SESSION['extract'])){echo '<section class="card stack"><h3>Extracted résumé text</h3><p>Review before copying into your profile.</p><div class="pre">'.e($_SESSION['extract']).'</div></section>';unset($_SESSION['extract']);}
 echo '<details class="card" open><summary>Preferences & privacy</summary>';form('preferences');
 foreach(['discover'=>'Include me in verified employer searches','sharecv'=>'Share my default résumé with approved recruiters','chat'=>'Allow messages from verified recruiters','mailopt'=>'Email me activity notifications'] as $k=>$t)flag($k,$t,$p[$k]??0);
 fields(PROFILE,decode($p['attributes']??''));btn('Save preferences');echo '</form></details>';
 foreach(SECTIONS as $section=>$keys){
 echo '<section class="card stack"><h3>'.$section.'</h3>';
 foreach(rows('SELECT * FROM portfolio WHERE uid=? AND section=? ORDER BY id DESC',$uid,$section) as $r){
 echo '<details><summary>'.e(array_values(decode($r['payload']))[0]).'</summary>';entryForm($section,$r);echo '</details><div class="actions">';
 if($r['filekey'])linkTo('p=asset&area=entry&id='.$r['id'],'Download');
 if($section==='Resume'&&((str_ends_with($r['filekey'],'.docx')&&class_exists('ZipArchive'))||(str_ends_with($r['filekey'],'.pdf')&&is_file(__DIR__.'/vendor/autoload.php'))))action('extract',$r['id'],'Extract text');
 if($section==='Resume'&&$r['filekey']!==$me['cv'])action('defaultcv',$r['id'],'Set default');
 action('removeEntry',$r['id'],'Delete');echo '</div>';
 }echo '<details><summary>+ Add '.$section.'</summary>';entryForm($section);echo '</details></section>';
 }break;
case 'resume':
 role('seeker');echo '<div class="actions noprint"><button class="primary print">Print / Save PDF</button><button class="outline serif">Switch typeface</button></div>';profileCard($me);break;
case 'hub':
 role('seeker');titleRow('Welcome, '.e($me['name']),'p=portfolio','Complete profile · '.completion($me).'%');
 echo '<div class="tiles">';metric('Applications',count($applied));metric('Saved jobs',count($bookmarks));metric('Profile visits',val("SELECT COUNT(*) FROM history WHERE category='profile' AND objectid=?",$uid));metric('Invitations',val('SELECT count(*) FROM invitations WHERE candidate=?',$uid));metric('Unread alerts',$unread);metric('Upcoming interviews',val("SELECT count(*) FROM interviews i JOIN applications a ON a.id=i.app WHERE a.seeker=? AND a.stage='Interview' AND i.starts>?", $uid,time()));echo '</div><h2>Recommended by shared skills</h2>';
 $jobs=rows('SELECT j.*,u.company,u.verified'.$open);
 $scores=[];foreach($jobs as $j)$scores[$j['id']]=count(array_intersect(array_map('trim',explode(',',strtolower($me['skills']))),array_map('trim',explode(',',strtolower($j['skills'])))));
 usort($jobs,fn($a,$b)=>$scores[$b['id']]<=>$scores[$a['id']]);foreach(array_slice($jobs,0,6) as $j)simpleJob($j);
 if(!$jobs)blank('No active jobs.');break;
case 'history':
 role('seeker');echo '<h2>Recent searches & jobs</h2>';
 foreach(rows("SELECT * FROM history WHERE uid=? AND category IN ('job','search') ORDER BY id DESC LIMIT 30",$uid) as $h)linkTo($h['category']==='job'?'p=job&id='.$h['objectid']:'q='.urlencode($h['label']),e($h['label']).' · '.age($h['created']),'card');break;
case 'companyedit':
 role('employer');$c=company($uid);titleRow('Company profile','p=profile','Edit company details');echo '<p>Complete the name, city, website and company description in Profile. Submitting this form requests approval. Current status · '.e($c['decision']??'Incomplete').'</p>';
 form('company',0,'card stack');fields(COMPANY,decode($c['attributes']??''));
 foreach(['logo'=>'Logo','cover'=>'Cover photo','evidence'=>'Private verification document (PDF or image)'] as $k=>$label)input($label,$k,'','file','');
 btn('Submit for verification');echo '</form>';linkTo('p=company&id='.$uid,'View company');break;
case 'company':
 $u=account($id);check($u&&$u['active']&&$u['role']==='employer');$c=company($id);
 if(!empty($c['cover']))media('cover',$id,'cover');
 echo '<section class="card stack">'.logo($id).'<h1>'.brand($u).'</h1><p>'.e($u['bio']).'</p>';external($u['website']);recordView(decode($c['attributes']??''));echo '</section><h2>Open positions</h2>';
 foreach(rows('SELECT j.*,u.company,u.verified'.$open.' AND j.owner=?',$id) as $job)simpleJob($job);
 echo '<h2>Company reviews</h2>';foreach(rows("SELECT * FROM reviews WHERE company=? AND state='Approved'",$id) as $r)echo '<article class="card">'.$r['rating'].' / 5 · '.e($r['body']).'</article>';
 if($role==='seeker'){form('review',$id,'card stack');selectBox('Rating','rating',[5,4,3,2,1]);area('Your experience','body','','required');btn('Submit for review');echo '</form>';}break;
case 'talent':case 'pool':
 role('employer');titleRow('Talent search','p=billing','Usage & plans');
 if($page==='talent'){
 form('searchTalent',0,'card stack');echo '<div class="fields">';
 foreach(['term'=>'Name, title, company, education or skill','place'=>'City or preferred location','years'=>'Minimum experience','salary'=>'Maximum expected LPA','notice'=>'Maximum notice days','status'=>'Employment status'] as $k=>$l)input($l,$k,getv($k),in_array($k,['years','salary','notice'])?'number':'text','');echo '</div>';btn('Search candidates');echo '</form>';$ids=$_SESSION['matches']??[];
 }else{
 $ids=run('SELECT candidate FROM pool WHERE employer=? ORDER BY bucket DESC',$uid)->fetchAll(PDO::FETCH_COLUMN);
 echo '<h3>Saved & shortlisted</h3><form class="actions"><input type="hidden" name="p" value="compare">';
 foreach($ids as $i)if(candidateAllowed($i))echo '<label class="check"><input type="checkbox" name="people[]" value="'.$i.'">'.e(account($i)['name']).' · '.e(val('SELECT bucket FROM pool WHERE employer=? AND candidate=?',$uid,$i)).'</label>';
 if($ids)btn('Compare selected');echo '</form>';
 }
 $n=0;foreach($ids as $i)if(candidateAllowed($i)){$n++;profileCard(account($i),false);}if(!$n)blank('No results yet. Only candidates who opt in appear here.');break;
case 'compare':
 role('employer');$ids=array_unique(array_map('intval',(array)($_GET['people']??[])));check(count($ids)>=2&&count($ids)<=3,'Select two or three people.');
 echo '<div class="tiles">';foreach($ids as $i){check(candidateAllowed($i));profileCard(account($i));}echo '</div>';break;
case 'candidate':
 role('employer');check(candidateAllowed($id));$user=account($id);if(!val("SELECT count(*) FROM history WHERE uid=? AND category='profile' AND objectid=? AND created>?",$uid,$id,time()-86400))notice($id,$me['company'].' viewed your profile','p=company&id='.$uid);
 logview('profile',$id);profileCard($user);
 echo '<div class="actions">';form('pool',$id,'actions');foreach(['Save','Shortlist','Remove'] as $b)echo '<button class="outline" name="bucket" value="'.$b.'">'.$b.'</button>';echo '</form>';
 if(contact($me,$user))linkTo('p=chat&id='.$id,'Message');
 if(!empty(pref($id)['sharecv'])&&$user['cv'])linkTo('p=resumeFile&id='.$id,'View résumé');echo '</div>';
 $vacancies=rows('SELECT j.*'.$open.' AND j.owner=?',$uid);
 if($vacancies&&!empty(pref($id)['discover'])){
 form('invite',$id,'card stack');echo '<h3>Invite to apply</h3><label>Vacancy<select name="job">';
 foreach($vacancies as $j)echo '<option value="'.$j['id'].'">'.e($j['title']).'</option>';
 echo '</select></label>';area('Personal message','message','','required');btn('Send invitation');echo '</form>';}break;
case 'invites':
 check(in_array($role,['seeker','employer']));$s=$role==='seeker';echo '<h1>Job invitations</h1>';
 if($s)run("UPDATE invitations SET state='Viewed' WHERE candidate=? AND state='Delivered'",$uid);
 $items=rows('SELECT * FROM invitations WHERE '.($s?'candidate':'employer').'=? ORDER BY id DESC',$uid);
 if(!$items)blank('No invitations yet.');
 foreach($items as $i){
 $j=findJob($i['job']);$other=account($s?$i['employer']:$i['candidate']);$state=(!available($j)&&!in_array($i['state'],['Declined','Applied']))?'Expired':$i['state'];
 echo '<article class="card stack"><div class="row"><div class="identity">'.logo($i['employer']).'<div><h3>'.e($j['title']).'</h3>'.brand($j).' · '.e($other['name']).'</div></div><span class="badge">'.$state.'</span></div><small>'.stamp($i['created']).'</small><p>'.e($i['message']).'</p><div class="actions">';
 if($s&&$state==='Viewed'){form('answer',$i['id'],'actions');echo '<button class="primary" name="reply" value="Accepted">Accept invitation</button><button class="outline" name="reply" value="Declined">Decline</button></form>';}
 if(available($j))linkTo('p=job&id='.$j['id'],$s&&$state==='Accepted'?'Apply for job':'View job');
 linkTo('p=company&id='.$j['owner'],'Company');
 if(contact($me,$other)||($s&&$state==='Viewed'))linkTo('p=chat&id='.$other['id'],'Ask a question');
 echo '</div></article>';
 }break;
case 'chat':require __DIR__.'/chat.php';break;
default:require __DIR__.'/services.php';
}
