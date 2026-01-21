@echo off
setlocal

cd /d "%~dp0\.."

echo Starting PHP built-in server on http://localhost:8000 ...
php -S 0.0.0.0:8000 -t public
