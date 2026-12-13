<?php
// All endpoints are fixed by the server. No request may select a host.
function apiCall($url,$data=null,$headers=[],$auth=''){
 check(function_exists('curl'),'Enable PHP cURL for this integration.');
 $ch=curl_init($url);$opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>$headers];
 if($data!==null)$opts[CURLOPT_POSTFIELDS]=is_string($data)?$data:http_build_query($data);
 if($auth)$opts[CURLOPT_USERPWD]=$auth;
 curl_setopt_array($ch,$opts);
 $response=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
 check($code>=200&&$code<300&&$response,'Provider request failed. Check account configuration.');
 return decode($response);
}
function googleAvailable(){return getenv('GOOGLE_CLIENT_ID')&&getenv('GOOGLE_CLIENT_SECRET')&&getenv('HIRE_URL');}
function smsAvailable(){return getenv('TWILIO_VERIFY_SID')&&getenv('TWILIO_ACCOUNT_SID')&&getenv('TWILIO_AUTH_TOKEN');}
function verifyPhone($user,$code=''){
 check(smsAvailable()&&preg_match('/^\+[1-9][0-9]{7,14}$/D',$user['phone']),'Enter an international phone number in Profile first.');
 $sid=getenv('TWILIO_VERIFY_SID');
 $params=['To'=>$user['phone']]+($code?['Code'=>$code]:['Channel'=>'sms']);
 $res=apiCall('https://verify.twilio.com/v2/Services/'.rawurlencode($sid).'/'.($code?'VerificationCheck':'Verifications'),$params,[],getenv('TWILIO_ACCOUNT_SID').':'.getenv('TWILIO_AUTH_TOKEN'));
 if($code)check(($res['status']??'')==='approved','Invalid code.');
}
function assist($kind,$content){
 check(getenv('OPENAI_API_KEY')&&getenv('OPENAI_MODEL'),'Writing assistant not configured.');
 $response=apiCall('https://api.openai.com/v1/responses',encode(['model'=>getenv('OPENAI_MODEL'),'store'=>false,'max_output_tokens'=>650,'instructions'=>'Write a concise '.$kind.' for a recruitment portal. Only use supplied facts. Do not invent credentials or infer sensitive traits. Return plain text.','input'=>$content]),['Authorization: Bearer '.getenv('OPENAI_API_KEY'),'Content-Type: application/json']);
 foreach($response['output']??[] as $item)foreach($item['content']??[] as $part)if(($part['type']??'')==='output_text')return $part['text'];
 check(false,'No draft returned.');
}
