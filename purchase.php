<?php
role('employer');
$plan=one('SELECT * FROM plans WHERE id=? AND visible=1',$target);check($plan&&cfg('Public pricing','On')==='On');
$cycle=choice('cycle',['monthly','annual']);$price=(int)$plan[$cycle];$code=strtoupper(field('code',50,false));
$coupon=null;$trial=0;
if($code){
 $c=one('SELECT * FROM coupons WHERE code=? AND enabled=1 AND validfrom<=? AND expires>=?',$code,time(),time());
 check($c&&(!$c['plan']||$c['plan']==$target)&&$price>=$c['minimum'],'Coupon unavailable.');
 $coupon=$c['id'];$where=" FROM payments WHERE coupon=? AND state IN ('Paid','Granted','Pending')";
 check(val('SELECT count(*)'.$where,$coupon)<$c['cap']&&val('SELECT count(*)'.$where.' AND uid=?',$coupon,$uid)<$c['peruser'],'Coupon usage exhausted.');
 if($c['kind']==='Annual percent')check($cycle==='annual','Annual plans only.');
 if($c['kind']==='First month percent')check($cycle==='monthly'&&!val("SELECT count(*) FROM payments WHERE uid=? AND state IN ('Paid','Granted')",$uid),'First month only.');
 if($c['kind']==='Trial days'){$trial=$c['amount'];check($trial>0);$price=0;}
 else $price=max(0,$price-($c['kind']==='Fixed'?$c['amount']:round($price*$c['amount']/100,2)));
}
$provider=cfg('Checkout','Off');$amount=(int)round($price*100);
$ref='hl_'.bin2hex(random_bytes(15));$external='';$state=$amount?'Pending':'Granted';
check($amount>0||!paidCVPlan(sub($uid)),'A free plan cannot replace your paid term.');
if($amount&&$provider==='Off'){
 run("INSERT INTO tickets(uid,category,subject,priority,state,created) VALUES(?,'Sales',?,'Normal','Open',?)",$uid,'Upgrade request · '.$plan['name'].' · '.$cycle,time());
 $msg='Upgrade request sent to support. No charge was made.';$next='p=support';
}else{
 if($amount){
 require_once __DIR__.'/provider.php';
 [$external,$checkoutUrl]=startCheckout($provider,$ref,$amount,$plan['name']);
 }else{
 $end=$trial?strtotime("+$trial days"):($plan[$cycle]?strtotime($cycle==='annual'?'+1 year':'+1 month'):0);
 submitSubscription($uid,$target,$trial?'Trial':'Active',$end);
 }
 run('INSERT INTO payments(reference,uid,plan,cycle,amount,coupon,provider,externalid,state,created,billing) VALUES(?,?,?,?,?,?,?,?,?,?,?)',$ref,$uid,$target,$cycle,$amount,$coupon,$amount?$provider:'Grant',$external,$state,time(),field('billing',500,false));$next='p=billing';
}
