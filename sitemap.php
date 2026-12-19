<?php
header('Content-Type: application/xml; charset=UTF-8');
$base=rtrim(defined('HIRE_ORIGIN')?HIRE_ORIGIN:(getenv('HIRE_URL')?:'http://127.0.0.1:8080'),'/');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach(['','blog'] as $path)echo '<url><loc>'.e($base.'/'.$path).'</loc></url>';
foreach(rows("SELECT j.id FROM jobs j JOIN users u ON u.id=j.owner WHERE j.state='Open' AND j.blocked=0 AND u.active=1 AND j.deadline>=?",date('Y-m-d')) as $job)
 echo '<url><loc>'.e($base.'/jobs/'.$job['id']).'</loc></url>';
foreach(rows("SELECT * FROM articles WHERE kind IN ('Blog','Page') AND published BETWEEN 1 AND ?",time()) as $a)if(empty(decode($a['metadata'])['Noindex']))echo '<url><loc>'.e($base.'/'.articlePath($a['slug'])).'</loc></url>';
echo '</urlset>';exit;
