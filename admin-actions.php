<?php
switch($act){
case 'staff':
 gate('Staff');$r=choice('rank',array_slice(array_keys(ACCESS),1));
 if($target){
 check($target!==$uid&&val('SELECT rankname FROM staff WHERE uid=?',$target)!=='Super Admin');
 run('UPDATE staff SET rankname=? WHERE uid=?',$r,$target);
 run("UPDATE users SET active=? WHERE id=? AND role='admin'",(int)isset($_POST['enabled']),$target);
 }else{
 $email=strtolower(field('email',190));check(filter_var($email,FILTER_VALIDATE_EMAIL)&&!val('SELECT COUNT(*) FROM users WHERE email=?',$email),'Invalid or existing address.');
 $pass=$_POST['password']??null;
 check(is_string($pass)&&strlen(trim($pass))>=12&&strlen($pass)<=72,'Use a password with at least 12 non-padding characters and at most 72 bytes.');
 run("INSERT INTO users(role,name,email,pass,created) VALUES('admin',?,?,?,?)",field('name'),$email,password_hash($pass,PASSWORD_DEFAULT),time());
 $target=insertId();run('INSERT INTO staff VALUES(?,?)',$target,$r);
 $msg='Sub-admin created. '.$email.' can sign in through Staff login.';
 }
 audit('Staff access',$target,['rank'=>$r]);break;
case 'settings':
 gate('Settings');
 foreach(CONFIG as $k=>$default){
 $v=field(keyFor($k),500,false);
 if($k!=='Checkout'&&in_array($default,['On','Off']))check(in_array($v,['On','Off']));
 if(in_array($default,['Optional','Required']))check(in_array($v,['Optional','Required']));
 if($k==='Daily applications')check((int)$v>0,'Use a positive limit.');
 if($k==='Checkout')check(in_array($v,['Off','Razorpay','Stripe']));
 if(cfg($k,$default)!==$v)audit('Setting',$k,[cfg($k,$default),$v]);
 run('DELETE FROM settings WHERE setting=?',$k);run('INSERT INTO settings VALUES(?,?)',$k,$v);
 }break;
case 'person':
 gate('People');$person=account($target);check($person&&$person['role']!=='admin');
 $name=field('name');$city=field('city',100,false);
 run('UPDATE users SET name=?,city=?,phone=? WHERE id=?',$name,$city,field('phone',30,false),$target);
 $note=field('note',1000,false);if($note)audit('Internal note',$target,['note'=>$note]);break;
case 'companyDecision':
 gate('Companies');$decision=choice('decision',['Approved','Rejected','Documents required','Pending']);$co=company($target);
 check($co,'Company form has not been submitted.');
 run('UPDATE companies SET decision=? WHERE uid=?',$decision,$target);
 run("UPDATE users SET verified=? WHERE id=? AND role='employer'",(int)($decision==='Approved'),$target);
 notice($target,'Company review · '.$decision.' '.field('note',500,false),'p=companyedit');audit('Company decision',$target,[$co['decision'],$decision]);break;
case 'moderate':
 gate('Jobs');$j=findJob($target);check($j);$state=choice('state',['Draft','Pending','Open','Rejected','Closed','Scheduled']);
 $date=field('deadline',10);check(date('Y-m-d',strtotime($date))===$date,'Invalid date.');
 if($state==='Open'||$state==='Scheduled'){
 check($j['verified']||cfg('Company approval','Required')==='Optional','Verify company first.');
 if(!in_array($j['state'],['Open','Pending','Scheduled'])||$j['deadline']<date('Y-m-d'))credit($j['owner'],'active',false);
 }
 run('UPDATE jobs SET title=?,details=?,state=?,deadline=?,blocked=? WHERE id=?',field('title'),field('details',12000),$state,$date,(int)isset($_POST['blocked']),$target);
 if(!one('SELECT job FROM jobinfo WHERE job=?',$target))run('INSERT INTO jobinfo(job,attributes) VALUES(?,?)',$target,'{}');
 run('UPDATE jobinfo SET featured=?,sponsored=? WHERE job=?',(int)isset($_POST['featured']),(int)isset($_POST['sponsored']),$target);
 if(!available($j)&&available(findJob($target)))openingAlerts($target);
 notice($j['owner'],'Job review · '.$j['title'].' · '.$state,'p=manage');audit('Listing decision',$target,[$j['state'],$state]);break;
case 'moderateReview':
 gate('Reviews');run('UPDATE reviews SET state=? WHERE id=?',choice('state',['Approved','Rejected']),$target);break;
case 'article':
 gate('Content');$kind=choice('kind',['Blog','Page','Category','Email template']);$slug=strtolower(field('slug',150));
 check(preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D',$slug)&&$slug!=='category'&&!val('SELECT count(*) FROM articles WHERE slug=? AND id<>?',$slug,$target),'Choose a unique lowercase slug with hyphens.');
 $current=one('SELECT * FROM articles WHERE id=?',$target);
 $file=uploadPrivate('image','image')?:($current['image']??'');
 $mode=choice('mode',['Draft','Publish','Schedule']);$date=$mode==='Draft'?0:($mode==='Publish'?time():strtotime(field('date')));
 check($mode!=='Schedule'||$date>time(),'Choose a future publication time.');
 $args=[$kind,$slug,field('title',180),field('content',50000),encode(attrs(META)),$file,$date,$uid];
 if($current)run('UPDATE articles SET kind=?,slug=?,title=?,content=?,metadata=?,image=?,published=?,author=? WHERE id=?',...array_merge($args,[$target]));
 else{run('INSERT INTO articles(kind,slug,title,content,metadata,image,published,author) VALUES(?,?,?,?,?,?,?,?)',...$args);$target=insertId();}
 $msg=match($mode){'Publish'=>'Published successfully.','Schedule'=>'Scheduled for '.date('d M Y, H:i',$date).' IST.',default=>'Draft saved.'};
 audit('Content '.$mode,$target,['slug'=>$slug]);$next='p=admin&tab=Content&id='.$target;break;
case 'deleteContent':gate('Content');run('DELETE FROM articles WHERE id=?',$target);$next='p=admin&tab=Content';break;
case 'plan':
 gate('Plans');$rules=[];foreach(RULES as $k=>$l)$rules[$k]=num('rule_'.$k,1000000);
 $argv=[field('name',100),num('monthly',10000000),num('annual',10000000),field('description',2000,false),encode($rules),(int)isset($_POST['visible'])];
 if(!$argv[1]&&!$argv[2]){$rules['resume']=0;$argv[4]=encode($rules);}
 if($target===1)check(!$argv[1]&&!$argv[2],'Default plan must remain free.');
 if($target){$old=one('SELECT * FROM plans WHERE id=?',$target);run('UPDATE plans SET name=?,monthly=?,annual=?,description=?,rules=?,visible=? WHERE id=?',...array_merge($argv,[$target]));}
 else{run('INSERT INTO plans(name,monthly,annual,description,rules,visible) VALUES(?,?,?,?,?,?)',...$argv);$target=insertId();}
 audit('Plan updated',$target,['from'=>$old??null,'to'=>$argv]);break;
case 'manualPayment':
 gate('Subscriptions');gate('Payments');
 $plan=num('plan',2147483647);$cycle=choice('cycle',['monthly','annual']);
 $price=(int)val("SELECT $cycle FROM plans WHERE id=?",$plan);
 check($price>0&&isset($_POST['received']),'Verify a paid plan and receipt of funds.');
 $ref=strtoupper(field('reference',40));
 check(!val('SELECT 1 FROM payments WHERE reference=?','bank_'.$ref),'Payment already recorded.');
 run("INSERT INTO payments(reference,uid,plan,cycle,amount,provider,state,created,paid) VALUES(?,?,?,?,?,'Bank','Paid',?,?)",'bank_'.$ref,$target,$plan,$cycle,$price*100,time(),time());
 activatePayment(['id'=>insertId(),'uid'=>$target,'plan'=>$plan,'cycle'=>$cycle]);
 $msg='Payment recorded and subscription activated.';break;
case 'subscription':
 gate('Subscriptions');$end=field('expires',10,false);submitSubscription($target,num('plan',2147483647),choice('state',SUBSTATES),$end?strtotime($end.' 23:59:59'):0);break;
case 'coupon':
 gate('Coupons');$code=strtoupper(field('code',50));$kind=choice('kind',['Percent','Fixed','Annual percent','First month percent','Trial days']);
 $amount=num('amount',str_contains(strtolower($kind),'percent')?100:100000);
 $from=strtotime(field('validfrom'));$until=strtotime(field('expires').' 23:59:59');check($until>$from,'Check validity dates.');
 run('INSERT INTO coupons(code,kind,amount,cap,peruser,validfrom,expires,plan,minimum,enabled) VALUES(?,?,?,?,?,?,?,?,?,1)',$code,$kind,$amount,num('cap',1000000),num('peruser',10000),$from,$until,num('plan',2147483647),num('minimum',10000000));break;
case 'couponToggle':gate('Coupons');run('UPDATE coupons SET enabled=1-enabled WHERE id=?',$target);break;
case 'broadcast':
 gate('Broadcast');$aud=choice('audience',['Everyone','seeker','employer','Selected account']);$message=field('message',1500);
 foreach(rows("SELECT id,role FROM users WHERE active=1 AND role<>'admin'") as $recipient)if($aud==='Everyone'||$aud===$recipient['role']||($aud==='Selected account'&&$recipient['id']==field('account')))notice($recipient['id'],$message,'p=inbox');
 break;
case 'ticket':
 check(in_array($role,['employer','seeker']));
 $peer=(int)($_POST['related']??0);if($peer)check(val('SELECT count(*) FROM messages WHERE (sender=? AND recipient=?) OR (sender=? AND recipient=?)',$uid,$peer,$peer,$uid));
 run("INSERT INTO tickets(uid,category,subject,priority,state,related,created) VALUES(?,?,?,?,'Open',?,?)",$uid,field('category',50),field('subject',160),choice('priority',['Normal','High','Urgent']),$peer,time());
 $target=insertId();$next='p=support&id='.$target;
 run('INSERT INTO replies(ticket,actor,body,internal,created) VALUES(?,?,?,0,?)',$target,$uid,field('body',4000),time());break;
case 'reply':
 $t=ticketPermit($target);$internal=can('Support')&&isset($_POST['internal']);
 if(can('Support')){
 $st=choice('state',TICKETSTATES);
 run('UPDATE tickets SET state=?,agent=?,resolved=? WHERE id=?',$st,$uid,in_array($st,['Closed','Resolved'])?time():null,$target);
 if(!$internal)notice($t['uid'],'Support update #'.$target,'p=support&id='.$target);
 }
 run('INSERT INTO replies(ticket,actor,body,internal,created) VALUES(?,?,?,?,?)',$target,$uid,field('body',4000),(int)$internal,time());break;
case 'startTrial':
 role('employer');$plan=one("SELECT * FROM plans WHERE id=? AND visible=1",$target);
 check(!paidCVPlan(sub($uid)),'A trial cannot replace your paid term.');
 $days=decode($plan['rules']??'')['trial']??0;
 check(cfg('Public pricing','On')==='On'&&$days>0&&!val("SELECT count(*) FROM payments WHERE uid=? AND plan=? AND state IN ('Granted','Paid')",$uid,$target),'Trial unavailable.');
 submitSubscription($uid,$target,'Trial',strtotime("+$days days"));
 run("INSERT INTO payments(reference,uid,plan,cycle,amount,provider,state,created) VALUES(?,?,?,'trial',0,'Grant','Granted',?)",bin2hex(random_bytes(20)),$uid,$target,time());$next='p=billing';break;
case 'purchase':require __DIR__.'/purchase.php';break;
default:check(false);
}
