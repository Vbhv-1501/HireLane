<?php
if(!defined('HIRE_ORIGIN'))exit;
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
$keyFile=__DIR__.'/setup-key.php';
if(!is_file($keyFile)){http_response_code(503);exit('Initial deployment ZIP required.');}
$token=$_SESSION['setup_token']??=bin2hex(random_bytes(24));
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=$_POST['database']??'';
 $email=strtolower(trim($_POST['email']??''));
 $password=$_POST['admin']??'';
 if(!hash_equals($token,$_POST['token']??'')||!hash_equals(require $keyFile,hash('sha256',trim($_POST['key']??'')))){
  $error='Invalid setup key or expired session.';
 }elseif(!preg_match('/^if0_43453770_[a-zA-Z0-9_]+$/D',$name)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||strlen(trim($password))<12||strlen($password)>72||$password===$_POST['dbpass']){
  $error='Check your database name, email and unique 12–72 byte admin password.';
 }else{
  $lock=fopen(__DIR__.'/setup.lock','c');
  if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)||is_file($configFile))exit('Setup already running or complete.');
  $hosting=['dsn'=>"mysql:host=sql105.infinityfree.com;port=3306;dbname=$name;charset=utf8mb4",'user'=>'if0_43453770','password'=>$_POST['dbpass']];
  $config="<?php\nreturn ".var_export($hosting,true).";\n";
  try{
   $error='Check the database name, password and MySQL host.';
   require __DIR__.'/db.php';
   $error='Use a fresh, empty database for the first installation.';
   if(rows('SHOW TABLES'))throw new RuntimeException();
   $error='Check write permissions for private/ and private/storage/.';
   $pending=__DIR__.'/pending-config.php';
   if(!is_writable(__DIR__.'/storage')||file_put_contents($pending,$config,LOCK_EX)!==strlen($config))throw new RuntimeException();
   $error='Database initialization failed. Check your hosting error log before retrying.';
   install();
   $db->beginTransaction();
   run("INSERT INTO users(role,email,pass,name,created) VALUES('admin',?,?,?,?)",$email,password_hash($password,PASSWORD_DEFAULT),'Administrator',time());
   run("INSERT INTO staff(uid,rankname) VALUES(?,'Super Admin')",insertId());
   $db->commit();
   $error='Setup completed. Rename private/pending-config.php to hosting-config.php in File Manager.';
   if(!rename($pending,$configFile))throw new RuntimeException();
   unset($_SESSION['setup_token']);
   header('Location: /stafflogin',true,303);
   exit;
  }catch(Throwable $ex){
   if(isset($db)&&$db->inTransaction())$db->rollBack();
   error_log('Hirelane setup failed: '.$ex->getCode());
  }
 }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Set up Hirelane</title>
<link rel="icon" href="/favicon.ico"><link rel="stylesheet" href="/style.css"><link rel="stylesheet" href="/brand.css"><link rel="stylesheet" href="/portal.css"></head>
<body><main class="wrap inner"><form method="post" class="auth card stack">
<img width="150" src="/hirelane.png" alt="Hirelane"><h2>Set up your website</h2>
<?php if($error)echo '<p class="error" role="alert">'.htmlspecialchars($error).'</p>';?>
<input type="hidden" name="token" value="<?=$token?>">
<label>Setup key from setup-key.txt<input name="key" type="password" autocomplete="off" required></label>
<label>Full name of an empty MySQL database<input name="database" value="if0_43453770_hirelane" required></label>
<label>MySQL password<input name="dbpass" type="password" autocomplete="off" required></label>
<h3>Create Super Admin</h3>
<label>Email<input name="email" type="email" required></label>
<label>New admin password (12–72 bytes)<input name="admin" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<button class="primary">Install Hirelane</button></form></main></body></html>
