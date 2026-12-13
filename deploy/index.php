<?php
ini_set('display_errors','0');
if(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){
 http_response_code(403);
 exit('Open Hirelane over HTTPS.');
}
define('HIRE_ORIGIN','https://hirelane.rf.gd');
$configFile=__DIR__.'/private/hosting-config.php';
if(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)==='/setup')$_GET['p']='setup';
if(!is_file($configFile)){
 if(($_GET['p']??'')!=='setup'){
  http_response_code(503);
  exit('Hirelane is awaiting setup.');
 }
 require __DIR__.'/private/setup.php';
 exit;
}
$hosting=require $configFile;
if(!is_array($hosting)||!isset($hosting['dsn'],$hosting['user'],$hosting['password'])){
 http_response_code(503);
 exit('Check hosting configuration.');
}
if(($_GET['p']??'')==='setup'){
 header('Location: /stafflogin');
 exit;
}
require __DIR__.'/private/public/index.php';
