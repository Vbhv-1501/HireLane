<?php
function paymentsView($employer=0){
 $items=rows('SELECT t.*,p.name,u.company FROM payments t JOIN plans p ON p.id=t.plan JOIN users u ON u.id=t.uid '.($employer?'WHERE t.uid='.intval($employer):'').' ORDER BY t.id DESC');
 if(!$items)blank('No transactions recorded.');
 foreach($items as $r){
 echo '<div class="card row"><div><strong>'.e($r['company'].' · '.$r['name']).'</strong><small>'.stamp($r['created']).' · '.e($r['provider']).' · '.e($r['state']).'</small></div>₹'.number_format($r['amount']/100,2);
 if($r['state']==='Paid')linkTo('p=invoice&id='.$r['id'],'Receipt');echo '</div>';
 }}
if($page==='invoice'){
 $t=one("SELECT t.*,p.name,u.company FROM payments t JOIN plans p ON p.id=t.plan JOIN users u ON u.id=t.uid WHERE t.id=? AND t.state='Paid'",$id);
 check($t&&($uid==$t['uid']||can('Payments')));
 echo '<section class="card stack"><h1>Payment receipt #'.$id.'</h1><h3>'.e($t['company']).'</h3>'.e($t['name'].' · '.$t['cycle'].' · '.$t['reference']).'<p>'.e($t['billing']).'</p><small>'.stamp($t['paid']).'</small><h2>₹'.number_format($t['amount']/100,2).'</h2><button class="outline print">Print / Save PDF</button></section>';return;
}
if($page==='billing'){
 if(isset($_SESSION['checkoutUrl'])){role('employer');echo '<a class="primary" href="'.e($_SESSION['checkoutUrl']).'" rel="noreferrer">Continue to secure checkout</a>';unset($_SESSION['checkoutUrl']);}
 role('employer');$s=sub($uid);titleRow('Billing & usage','p=pricing','View plans');
 echo '<div class="card stack"><h2>'.e($s['name']).' · '.e($s['state']).'</h2><small>'.($s['expires']?'Ends '.stamp($s['expires']):'No expiry').' · Monthly credits reset on the first day (IST)</small>';
 if(!limitFor($uid,'resume'))echo '<p>Choose a paid plan to unlock student CVs and applicant contact details.</p>';
 foreach(RULES as $k=>$label)if(!in_array($k,['messages','analytics','trial','seats'])){
 $limit=limitFor($uid,$k);$spent=used($uid,$k);echo '<div class="row"><strong>'.$label.'</strong><span>'.max(0,$limit-$spent).' of '.$limit.' remaining</span></div>';
 }echo '</div>';
 if(limitFor($uid,'resume')){
  echo '<section class="card stack"><h3>Students unlocked this month</h3>';
  $unlocks=rows('SELECT c.student,c.created,u.name FROM cv_unlocks c JOIN users u ON u.id=c.student WHERE c.employer=? AND c.period=? AND u.active=1 ORDER BY c.created DESC',$uid,date('Y-m'));
  if(!$unlocks)echo '<p>Unlock a CV from an application, talent search or shared document.</p>';
  foreach($unlocks as $unlock){
   $student=$unlock['student'];if(blockedPair($uid,$student))continue;
   $app=val("SELECT a.id FROM applications a JOIN jobs j ON j.id=a.job WHERE a.seeker=? AND j.owner=? AND a.stage<>'Withdrawn' AND a.cv<>'' ORDER BY a.id DESC LIMIT 1",$student,$uid);
   $url=$app?'p=thread&id='.$app:(candidateAllowed($student)?'p=candidate&id='.$student:(contact($me,account($student))?'p=chat&id='.$student:''));
   if($url)linkTo($url,e($unlock['name'].' · '.stamp($unlock['created'])),'');
  }
  echo '</section>';
 }
 echo '<h3>Payment history</h3>';paymentsView($uid);return;
}
if($page==='pricing'){
 check(cfg('Public pricing','On')==='On'||can('Plans'),'Pricing is currently private.');
 $cycle=getv('cycle')==='annual'?'annual':'monthly';
 echo '<h1>Employer plans</h1><p>Students apply free. Paid plans unlock student CVs. One credit covers the same student through the end of the calendar month while your subscription is active. Free trials and zero-cost grants exclude CVs. Changing paid plans replaces your current term. Renewing the same plan extends it.</p><div class="actions">';foreach(['monthly','annual'] as $k)linkTo('p=pricing&cycle='.$k,ucfirst($k),$cycle===$k?'primary':'outline');echo '</div><div class="fields">';
 foreach(rows('SELECT * FROM plans WHERE visible=1 ORDER BY monthly') as $plan){
 echo '<section class="card stack"><h3>'.e($plan['name']).'</h3><h2>₹'.number_format($plan[$cycle]).' <small>'.$cycle.'</small></h2><p>'.e($plan['description']).'</p>';
 $limits=decode($plan['rules']);if(!$plan[$cycle])$limits['resume']=0;foreach($limits as $key=>$v)echo '<div class="row"><small>'.e(RULES[$key]).'</small><strong>'.$v.'</strong></div>';
 if(!$uid)linkTo('p=register&r=employer','Create company account');
 elseif($role==='employer'){
 if(!paidCVPlan(sub($uid))&&!empty(decode($plan['rules'])['trial'])&&!val("SELECT count(*) FROM payments WHERE uid=? AND plan=? AND state IN ('Granted','Paid')",$uid,$plan['id']))action('startTrial',$plan['id'],'Start free trial');
 if(!$plan[$cycle]&&paidCVPlan(sub($uid)))echo 'Available after your paid term';
 elseif(sub($uid)['plan']==$plan['id']&&!$plan[$cycle])echo 'Current plan';
 else{
 form('purchase',$plan['id']);hiddenField('cycle',$cycle);input('Coupon','code','','text','');input('Billing address / GSTIN','billing','','text','');
 btn($plan[$cycle]&&cfg('Checkout','Off')==='Off'?'Request upgrade':'Choose plan');echo '</form>';
 }}
 echo '</section>';
 }echo '</div><details class="card"><summary>What happens when access expires?</summary>Existing jobs and applications are retained. Renew or ask support to change your plan. Paid periods use one-time checkout.</details>';
 if($uid)linkTo('p=support','Contact sales');return;
}
switch($tab){
case 'Plans':
 foreach(array_merge(rows('SELECT * FROM plans ORDER BY id'),[[]]) as $p){
 $r=decode($p['rules']??'');if(empty($p['monthly'])&&empty($p['annual']))$r['resume']=0;echo '<details class="card"><summary>'.e($p['name']??'+ Create plan').'</summary>';form('plan',$p['id']??0);
 input('Plan name','name',$p['name']??'');area('Description','description',$p['description']??'');
 echo '<div class="fields">';foreach(['monthly'=>'Monthly ₹','annual'=>'Annual ₹'] as $k=>$l)input($l,$k,$p[$k]??0,'number','min="0" required');
 foreach(RULES as $k=>$l)input($l,'rule_'.$k,$r[$k]??0,'number','min="0" required');echo '</div>';
 flag('visible','Visible in pricing',$p['visible']??true);btn('Save plan');echo '</form></details>';
 }break;
case 'Subscriptions':
 searchAdmin();foreach(rows("SELECT id,company,email FROM users WHERE role='employer'") as $u){
 if(!found($u))continue;$s=sub($u['id']);
 echo '<details class="card"><summary>'.e($u['company'].' · '.$s['name'].' · '.$s['state']).'</summary>';
 form('subscription',$u['id']);planSelect($s['plan']);selectBox('Status','state',SUBSTATES,$s['state']);input('End date (blank for no expiry)','expires',$s['expires']?date('Y-m-d',$s['expires']):'','date','');btn('Apply subscription');echo '</form>';
 if(can('Payments')){
 form('manualPayment',$u['id']);echo '<h3>Record a received payment</h3><small>Only record settled bank payments. A different plan replaces any remaining term.</small>';planSelect($s['plan']);selectBox('Paid term','cycle',['monthly','annual']);input('Bank transaction reference','reference');flag('received','I verified receipt of the full listed price');btn('Record payment and activate');echo '</form>';
 }
 foreach(rows("SELECT * FROM audit WHERE event='Subscription changed' AND subject=? ORDER BY id DESC",(string)$u['id']) as $x)echo '<p>'.stamp($x['created']).' · '.e($x['detail']).'</p>';
 echo '</details>';
 }break;
case 'Coupons':
 form('coupon',0,'card stack');input('Coupon code','code');planSelect(0,true);selectBox('Type','kind',['Percent','Fixed','Annual percent','First month percent','Trial days']);echo '<div class="fields">';
 foreach(['amount'=>'Discount (₹, % or days)','cap'=>'Usage cap','peruser'=>'Max per employer','minimum'=>'Minimum ₹'] as $k=>$l)input($l,$k,$k==='minimum'?0:1,'number','min="0" required');
 input('Starts','validfrom',date('Y-m-d'),'date');input('Expires','expires',date('Y-m-d',strtotime('+30 days')),'date');echo '</div>';btn('Create coupon');echo '</form>';
 foreach(rows('SELECT * FROM coupons ORDER BY id DESC') as $c){
 echo '<div class="card row">'.e($c['code']).' · '.val("SELECT COUNT(*) FROM payments WHERE coupon=? AND state IN ('Paid','Granted')",$c['id']).' used';action('couponToggle',$c['id'],$c['enabled']?'Disable':'Enable');echo '</div>';
 }break;
case 'Payments':
 $gross=val("SELECT SUM(amount) FROM payments WHERE state IN ('Paid','Refunded')")/100;$refund=val("SELECT SUM(amount) FROM payments WHERE state='Refunded'")/100;
 $runrate=val("SELECT SUM(CASE WHEN t.cycle='annual' THEN t.amount/12.0 ELSE t.amount END) FROM payments t JOIN subscriptions s ON s.uid=t.uid AND s.plan=t.plan WHERE t.state='Paid' AND s.state='Active' AND s.expires>? AND t.id=(SELECT MAX(p.id) FROM payments p WHERE p.uid=t.uid AND p.state='Paid')",time())/100;
 echo '<div class="tiles">';foreach(['Gross receipts'=>$gross,'Refunds'=>$refund,'After refunds'=>$gross-$refund,'Monthly equivalent'=>$runrate,'Annual equivalent'=>$runrate*12] as $l=>$v)metric($l,'₹'.number_format($v,2));
 metric('Student CV unlocks this month',val('SELECT COUNT(*) FROM cv_unlocks WHERE period=?',date('Y-m')));
 metric('Paying hirers with CV activity',val('SELECT COUNT(DISTINCT employer) FROM cv_unlocks WHERE period=?',date('Y-m')));
 foreach(['Pending','Failed'] as $state)metric($state,val('SELECT count(*) FROM payments WHERE state=?',$state));echo '</div><p>Monthly and annual figures normalize active paid periods. Recurring debits are disabled.</p><div class="actions">';linkTo('p=export','Download CSV');echo '<button class="outline print">Print / PDF</button></div>';echo '<section class="card stack"><h3>Verified receipts by employer and plan</h3>';
 foreach(rows("SELECT u.company,p.name,SUM(t.amount) AS gross,COUNT(t.id) AS volume FROM payments t JOIN users u ON u.id=t.uid JOIN plans p ON p.id=t.plan WHERE t.state='Paid' GROUP BY u.company,p.name") as $line)echo '<div class="row"><strong>'.e($line['company'].' · '.$line['name']).'</strong><span>'.$line['volume'].' receipts · ₹'.number_format($line['gross']/100,2).'</span></div>';
 echo '</section>';paymentsView();break;
}
