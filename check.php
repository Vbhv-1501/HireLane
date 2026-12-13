<?php
if(PHP_SAPI!=='cli')exit;
if(PHP_VERSION_ID<80200){echo "Install PHP 8.2 or newer.\n";exit(1);}
foreach(['pdo_sqlite','session'] as $ext)if(!extension_loaded($ext)){fwrite(STDERR,"Enable $ext in your PHP configuration and retry.\n");exit(1);}
if(!is_writable(__DIR__.'/storage')||!session_start()){fwrite(STDERR,"Check storage and session directory permissions.\n");exit(1);}
echo "PHP ready. Open http://127.0.0.1:8080 in your browser. Stop with Ctrl+C.\n";
