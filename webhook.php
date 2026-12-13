<?php
require __DIR__.'/provider.php';
$provider=getv('provider');$stripe=$provider==='Stripe';
$raw=file_get_contents('php://input');
if($_SERVER['REQUEST_METHOD']!=='POST'||!in_array($provider,['Stripe','Razorpay'])||!signatureValid($provider,$raw,getenv(strtoupper($provider).'_WEBHOOK_SECRET'),$_SERVER[$stripe?'HTTP_STRIPE_SIGNATURE':'HTTP_X_RAZORPAY_SIGNATURE']??'')){http_response_code(403);exit;}
$event=decode($raw);$type=$stripe?($event['type']??''):($event['event']??'');
if(!in_array($type,$stripe?['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.expired','checkout.session.async_payment_failed']:['payment_link.paid','payment_link.expired','payment_link.cancelled']))exit('ignored');
$entity=$stripe?$event['data']['object']:$event['payload']['payment_link']['entity'];
$ref=$entity[$stripe?'client_reference_id':'reference_id']??'';
$paid=$stripe?($entity['payment_status']??'')==='paid':($entity['status']??'')==='paid';
if(!$paid&&$type==='checkout.session.completed')exit('awaiting payment');
$amount=$entity[$stripe?'amount_total':($paid?'amount_paid':'amount')]??-1;
$db->beginTransaction();run('UPDATE revisions SET rev=rev+1');
$t=one('SELECT * FROM payments WHERE reference=? AND externalid=? AND provider=?',$ref,$entity['id']??'',$provider);
if(!$t||$t['amount']!=$amount||strtoupper($entity['currency']??'')!=='INR'){$db->rollBack();http_response_code(400);exit;}
if($t['state']==='Pending'){
 run('UPDATE payments SET state=?,paid=? WHERE id=?',$paid?'Paid':'Failed',$paid?time():null,$t['id']);
 if($paid){
 $s=sub($t['uid']);$start=$s['plan']==$t['plan']&&$s['state']==='Active'?max(time(),$s['expires']):time();
 submitSubscription($t['uid'],$t['plan'],'Active',strtotime($t['cycle']==='annual'?'+1 year':'+1 month',$start));
 }
 audit('Provider event',$t['id'],['event'=>$type]);
}
$db->commit();exit('ok');
