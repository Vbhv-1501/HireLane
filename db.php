<?php
date_default_timezone_set('Asia/Kolkata');
$demo=PHP_SAPI==='cli-server' && in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1']) && getenv('HIRE_DEMO')==='1';
$dsn=$hosting['dsn']??(getenv('HIRE_DSN') ?: 'sqlite:'.__DIR__.'/storage/'.($demo?'demo':'portal').'.sqlite');
$db=new PDO($dsn,$hosting['user']??(getenv('HIRE_USER')?:null),$hosting['password']??(getenv('HIRE_PASSWORD')?:null),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
unset($hosting);
$sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
function run($sql,...$args){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function rows($sql,...$args){return run($sql,...$args)->fetchAll();}
function one($sql,...$args){return run($sql,...$args)->fetch()?:[];}
function val($sql,...$args){return run($sql,...$args)->fetchColumn();}
function insertId(){global $db;return (int)$db->lastInsertId();}
function install(){
 global $sqlite;
 $schema=file_get_contents(__DIR__.'/schema.sql');
 if(!$sqlite)$schema=str_replace('AUTOINCREMENT','AUTO_INCREMENT',$schema);
 foreach(explode(';',$schema) as $s)if(trim($s))run($s);
 if(!one('SELECT * FROM revisions WHERE id=1'))run('INSERT INTO revisions VALUES(1,1)');
 require __DIR__.'/migrate.php';
}
if($sqlite){run('PRAGMA busy_timeout=5000');run('PRAGMA foreign_keys=ON');}
if($demo){
 if(!$sqlite || getenv('HIRE_DSN'))exit('Use default SQLite for demo.');
 if(!val("SELECT count(*) FROM sqlite_master WHERE name='assignments'"))install();
 if(!val('SELECT count(*) FROM users'))require __DIR__.'/seed.php';
}
