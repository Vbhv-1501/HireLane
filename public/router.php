<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(preg_match('~^/[a-zA-Z0-9_.-]+\.(js|css|svg|png|jpg|ico|ttf|txt|webmanifest)$~D',$path)&&is_file(__DIR__.$path))return false;
$_SERVER['SCRIPT_NAME']='/index.php';
require __DIR__.'/index.php';
