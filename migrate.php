<?php
if(!val('SELECT COUNT(*) FROM upgrades WHERE version=3')){
 foreach(['messages(recipient,sender,id)','messages(sender,recipient,id)','portfolio(uid,section)','invitations(employer,created)','history(uid,category,created)','usage_log(uid,feature,created)','jobs(state,deadline)','jobs(owner,state)','applications(seeker,stage)','events(app,id)','notices(uid,seen)','audit(actor,created)','articles(kind,published)','payments(uid,state)'] as $k=>$index){
 try{run("CREATE INDEX hl3_$k ON $index");}catch(PDOException $x){if(!str_contains($x->getMessage(),'already exists')&&!str_contains($x->getMessage(),'Duplicate key name'))throw $x;}
 }
 if(!val('SELECT COUNT(*) FROM plans'))foreach([['Free',0,0,2,10,5,2],['Starter',799,7900,8,100,40,20],['Professional',2499,24900,30,500,200,100],['Enterprise',5999,59900,100,2000,800,500]] as [$label,$month,$annual,$jobs,$search,$invite,$cv]){
 $rules=['active'=>$jobs,'publish'=>$jobs*3,'search'=>$search,'invite'=>$invite,'resume'=>$cv,'contact'=>$invite,'seats'=>$month>=5999?10:1,'featured'=>$month?2:0,'messages'=>1,'analytics'=>1,'trial'=>0];
 run('INSERT INTO plans(name,monthly,annual,description,rules,visible) VALUES(?,?,?,?,?,1)',$label,$month,$annual,'',json_encode($rules));
 }
 run('INSERT INTO upgrades VALUES(3)');
}
run("INSERT INTO staff(uid,rankname) SELECT id,'Super Admin' FROM users WHERE role='admin' AND NOT EXISTS (SELECT 1 FROM staff WHERE staff.uid=users.id)");
run("INSERT INTO subscriptions(uid,plan,state,expires,created) SELECT id,1,'Active',0,created FROM users WHERE role='employer' AND NOT EXISTS (SELECT 1 FROM subscriptions WHERE subscriptions.uid=users.id)");
