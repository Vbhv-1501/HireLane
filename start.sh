#!/bin/sh
set -e
cd "$(dirname "$0")"
unset HIRE_DSN
export HIRE_DEMO=1
php check.php
exec php -S 127.0.0.1:8080 -t public public/router.php
