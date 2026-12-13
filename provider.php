<?php
function startCheckout($provider,$ref,$amount,$title){
 $base=rtrim(getenv('HIRE_URL')?:'','/');
 check(str_starts_with($base,'https://')&&function_exists('curl'),'Checkout needs HTTPS and PHP cURL.');
 $stripe=$provider==='Stripe';
 $auth=$stripe?getenv('STRIPE_SECRET'):getenv('RAZORPAY_KEY_ID');
 $secret=$stripe?'':getenv('RAZORPAY_KEY_SECRET');
 check($auth&&($stripe||$secret)&&getenv(strtoupper($provider).'_WEBHOOK_SECRET'),'Payment credentials missing.');
 $endpoint=$stripe?'https://api.stripe.com/v1/checkout/sessions':'https://api.razorpay.com/v1/payment_links';
 $payload=$stripe?http_build_query(['mode'=>'payment','client_reference_id'=>$ref,'success_url'=>$base.'/?p=billing','cancel_url'=>$base.'/?p=pricing','line_items'=>[['price_data'=>['currency'=>'inr','unit_amount'=>$amount,'product_data'=>['name'=>$title]],'quantity'=>1]]]):encode(['amount'=>$amount,'currency'=>'INR','reference_id'=>$ref,'description'=>$title,'callback_url'=>$base.'/?p=billing','callback_method'=>'get','accept_partial'=>false]);
 $ch=curl_init($endpoint);
 curl_setopt_array($ch,[CURLOPT_USERPWD=>$auth.':'.$secret,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Content-Type: '.($stripe?'application/x-www-form-urlencoded':'application/json')],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);
 $obj=decode(curl_exec($ch)?:'');$url=$obj[$stripe?'url':'short_url']??'';
 check(!empty($obj['id'])&&linkSafe($url)&&str_starts_with($url,'https://'),'Provider could not create a checkout. Try later.');
 return [$obj['id'],$url];
}
function signatureValid($provider,$body,$secret,$sig){
 if(!$secret||!$sig)return false;
 if($provider==='Razorpay')return hash_equals(hash_hmac('sha256',$body,$secret),$sig);
 $parts=[];foreach(explode(',',$sig) as $pair){[$k,$v]=array_pad(explode('=',$pair,2),2,'');$parts[$k][]=$v;}
 $t=$parts['t'][0]??0;if(abs(time()-(int)$t)>300)return false;
 foreach($parts['v1']??[] as $val)if(hash_equals(hash_hmac('sha256',$t.'.'.$body,$secret),$val))return true;
 return false;
}
