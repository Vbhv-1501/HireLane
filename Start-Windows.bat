@echo off
setlocal
cd /d "%~dp0"
set "PHPBIN=php"
if exist "C:\xampp\php\php.exe" set "PHPBIN=C:\xampp\php\php.exe"
set "HIRE_DEMO=1"
set "HIRE_DSN="
"%PHPBIN%" check.php
if errorlevel 1 goto failed
"%PHPBIN%" -S 127.0.0.1:8080 -t public public/router.php
goto done
:failed
echo PHP check failed. See README.md for installation steps.
:done
pause
