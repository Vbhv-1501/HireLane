<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/db.php';
install();
if(val("SELECT count(*) FROM users WHERE role='admin'"))exit("Already installed.\n");
$email=strtolower(trim(prompt('Admin email: ')));
$p=prompt('Admin password (visible, 12-72 characters): ');
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($p)<12||strlen($p)>72)exit("Invalid input. Run again.\n");
run("INSERT INTO users(role,email,pass,name,created) VALUES('admin',?,?,?,?)",$email,password_hash($p,PASSWORD_DEFAULT),'Administrator',time());
require __DIR__."/migrate.php";
echo "Ready. Serve public/ only.\n";
function prompt($s){echo $s;return trim(fgets(STDIN));}
