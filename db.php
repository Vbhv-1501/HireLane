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
 upgradeMarketplace();
}
if($sqlite){run('PRAGMA busy_timeout=5000');run('PRAGMA foreign_keys=ON');}
// Existing hosted installs receive additive tables without rerunning setup.
function upgradeMarketplace(){
 if(val('SELECT 1 FROM upgrades WHERE version=4'))return;
 run('CREATE TABLE IF NOT EXISTS hiring_tasks (app INTEGER, kind VARCHAR(20), prompt TEXT, response TEXT, created BIGINT, PRIMARY KEY(app,kind))');
 run('CREATE TABLE IF NOT EXISTS referrals (code VARCHAR(32) PRIMARY KEY, uid INTEGER, job INTEGER, UNIQUE(uid,job))');
 run('CREATE TABLE IF NOT EXISTS referred_apps (app INTEGER PRIMARY KEY, code VARCHAR(32))');
 run('CREATE TABLE IF NOT EXISTS timezones (uid INTEGER PRIMARY KEY, zone VARCHAR(80))');
 run('CREATE TABLE IF NOT EXISTS job_pay (job INTEGER PRIMARY KEY,low_inr BIGINT,high_inr BIGINT,unit VARCHAR(24))');
 run('CREATE TABLE IF NOT EXISTS cv_terms (uid INTEGER PRIMARY KEY,payment INTEGER NOT NULL,ends BIGINT NOT NULL)');
 run('CREATE TABLE IF NOT EXISTS cv_unlocks (employer INTEGER, student INTEGER, period VARCHAR(7), created BIGINT, PRIMARY KEY(employer,student,period))');
 run('CREATE TABLE IF NOT EXISTS saved_searches (id INTEGER PRIMARY KEY '.($GLOBALS['sqlite']?'AUTOINCREMENT':'AUTO_INCREMENT').', uid INTEGER, filters TEXT)');
 run('CREATE TABLE IF NOT EXISTS follows (uid INTEGER, company INTEGER, PRIMARY KEY(uid,company))');
 run('CREATE TABLE IF NOT EXISTS screening_answers (app INTEGER PRIMARY KEY, answers TEXT)');
 $insert=$GLOBALS['sqlite']?'INSERT OR IGNORE':'INSERT IGNORE';
 run("$insert INTO cv_terms(uid,payment,ends) SELECT s.uid,MAX(p.id),s.expires FROM subscriptions s
 JOIN payments p ON p.uid=s.uid AND p.plan=s.plan AND p.state='Paid' AND p.amount>0 AND p.paid BETWEEN s.created-5 AND s.created
 WHERE s.state='Active' AND s.expires>? GROUP BY s.uid,s.expires",time());
 run("$insert INTO upgrades(version) VALUES(4)");
}
if($demo){
 if(!$sqlite || getenv('HIRE_DSN'))exit('Use default SQLite for demo.');
 if(!val("SELECT count(*) FROM sqlite_master WHERE name='assignments'"))install();
 if(!val('SELECT count(*) FROM users'))require __DIR__.'/seed.php';
}
