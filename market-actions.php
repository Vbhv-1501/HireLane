<?php
switch($act){
case 'preferences':
 role('seeker');ensurePrefs($uid);
 run('UPDATE preferences SET discover=?,chat=?,sharecv=?,mailopt=?,attributes=? WHERE uid=?',(int)isset($_POST['discover']),(int)isset($_POST['chat']),(int)isset($_POST['sharecv']),(int)isset($_POST['mailopt']),encode(attrs(PROFILE)),$uid);break;
case 'entry':
 role('seeker');$section=choice('section',array_keys(SECTIONS));$keys=SECTIONS[$section];$p=attrs($keys);
 check(isset($p[$keys[0]]),'Enter the first field.');
 $entry=one('SELECT * FROM portfolio WHERE id=? AND uid=? AND section=?',$target,$uid,$section);check(!$target||$entry);
 $file=$entry['filekey']??'';
 if(in_array($section,['Resume','Photo','Project','Certification']))$file=uploadPrivate('file',$section==='Resume'?'cv':($section==='Certification'?'attachment':'image'))?:$file;
 check($file||!in_array($section,['Photo','Resume']),'Choose a file.');
 if($entry)run('UPDATE portfolio SET payload=?,filekey=? WHERE id=?',encode($p),$file,$target);
 else run('INSERT INTO portfolio(uid,section,payload,filekey,created) VALUES(?,?,?,?,?)',$uid,$section,encode($p),$file,time());
 if($section==='Resume')run('UPDATE users SET cv=? WHERE id=?',$file,$uid);break;
case 'defaultcv':case 'removeEntry':
 role('seeker');$entry=one('SELECT * FROM portfolio WHERE id=? AND uid=?',$target,$uid);check($entry);
 if($act==='defaultcv'){check($entry['section']==='Resume');run('UPDATE users SET cv=? WHERE id=?',$entry['filekey'],$uid);}
 else{
 run('DELETE FROM portfolio WHERE id=?',$target);
 if($entry['filekey']===$me['cv'])run("UPDATE users SET cv='' WHERE id=?",$uid);
 }break;
case 'company':
 role('employer');$c=company($uid);$data=attrs(COMPANY);
 check(isset($data['Industry'],$data['Team size']),'Industry and team size are required.');
 $logo=uploadPrivate('logo','image')?:($c['logo']??'');$cover=uploadPrivate('cover','image')?:($c['cover']??'');
 $proof=uploadPrivate('evidence','attachment')?:($c['evidence']??'');
 run('DELETE FROM companies WHERE uid=?',$uid);
 run('INSERT INTO companies VALUES(?,?,?,?,?,?)',$uid,$logo,$cover,$proof,'Pending',encode($data));
 run('UPDATE users SET verified=0 WHERE id=?',$uid);$msg='Submitted for company verification.';break;
case 'review':
 role('seeker');check((account($target)['role']??'')==='employer');
 $stars=num('rating',5);check($stars>0);
 run('DELETE FROM reviews WHERE uid=? AND company=?',$uid,$target);
 run("INSERT INTO reviews(uid,company,rating,body,state) VALUES(?,?,?,?,'Pending')",$uid,$target,$stars,field('body',1400));break;
case 'searchTalent':
 role('employer');check($me['verified'],'Company verification required.');credit($uid,'search');
 $args=['p'=>'talent','term'=>field('term',120,false),'place'=>field('place',100,false),'years'=>field('years',5,false),'salary'=>field('salary',6,false),'notice'=>field('notice',6,false),'status'=>field('status',64,false)];
 if(isset($_POST['immediate']))$args['notice']='15';
 $matches=[];
 foreach(rows("SELECT u.id,u.name,u.city,u.headline,u.skills,u.bio,p.attributes FROM users u JOIN preferences p ON p.uid=u.id WHERE p.discover=1 AND u.active=1 AND u.role='seeker'") as $u){
 if(blockedPair($uid,$u['id']))continue;
 $d=decode($u['attributes']);$public=array_filter($d,fn($k)=>!str_starts_with($k,'Private'),ARRAY_FILTER_USE_KEY);
 $hay=searchable([$u['name'],$u['headline'],$u['skills'],$u['bio'],searchable($public)]);
 foreach(rows("SELECT payload FROM portfolio WHERE uid=? AND section NOT IN ('Photo','Resume')",$u['id']) as $entry)$hay.=' '.searchable(decode($entry['payload']));
 if(!str_contains($hay,strtolower($args['term']))||!str_contains(strtolower($u['city'].' '.($d['Preferred locations']??'')),strtolower($args['place']))||!str_contains(strtolower($d['Employment status']??''),strtolower($args['status'])))continue;
 if(($args['years']!==''&&($d['Experience years']??-1)<(float)$args['years'])||($args['salary']!==''&&($d['Expected LPA']??PHP_INT_MAX)>(float)$args['salary'])||($args['notice']!==''&&($d['Notice days']??PHP_INT_MAX)>(int)$args['notice']))continue;
 logview('match',$u['id']);$matches[]=$u['id'];
 }
 $_SESSION['matches']=$matches;$next=http_build_query($args);$msg=count($matches).' matching candidates';break;
case 'pool':
 role('employer');$bucket=choice('bucket',['Save','Shortlist','Remove']);check(candidateAllowed($target)||$bucket==='Remove');
 run('DELETE FROM pool WHERE employer=? AND candidate=?',$uid,$target);
 if($bucket!=='Remove')run('INSERT INTO pool VALUES(?,?,?)',$uid,$target,$bucket);break;
case 'invite':
 role('employer');$j=findJob(num('job',2147483647));
 check($me['verified']&&candidateAllowed($target)&&available($j)&&$j['owner']==$uid&&!empty(pref($target)['discover']),'Choose an active vacancy and visible candidate.');
 check(!one('SELECT id FROM invitations WHERE candidate=? AND job=?',$target,$j['id'])&&!one('SELECT id FROM applications WHERE seeker=? AND job=?',$target,$j['id']),'Invitation or application already exists.');
 credit($uid,'invite');run("INSERT INTO invitations(employer,candidate,job,message,state,created) VALUES(?,?,?,?,'Delivered',?)",$uid,$target,$j['id'],field('message',1800),time());
 notice($target,$me['company'].' invited you to apply for '.$j['title'],'p=invites');
 $next='p=invites';$msg='Invitation delivered.';break;
case 'answer':
 role('seeker');$i=one('SELECT * FROM invitations WHERE id=? AND candidate=?',$target,$uid);
 check($i&&in_array($i['state'],['Delivered','Viewed'])&&available(findJob($i['job']))&&!blockedPair($uid,$i['employer']),'Invitation unavailable.');
 $reply=choice('reply',['Accepted','Declined']);run('UPDATE invitations SET state=?,accepted=? WHERE id=?',$reply,$reply==='Accepted'?time():null,$target);
 notice($i['employer'],$me['name'].' • '.$reply,'p=invites');$msg=$reply==='Accepted'?'Accepted. Submit your application separately.':'Declined.';break;
case 'chat':
 $file=uploadPrivate('attachment','attachment');
 if($role==='seeker'&&isset($_POST['share'])&&$me['cv'])$file=$me['cv'];
 sendChat($target,field('body',3000,false),$file);$msg='Message sent.';break;
case 'blockPeer':
 check(in_array($role,['employer','seeker'])&&$uid!==$target&&account($target));
 if(!run('DELETE FROM blocks WHERE sender=? AND recipient=?',$uid,$target)->rowCount())run('INSERT INTO blocks VALUES(?,?)',$uid,$target);
 $next='p=chat';break;
default:require __DIR__.'/admin-actions.php';
}
