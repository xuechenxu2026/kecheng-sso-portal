@echo off
set ROOT=C:\Users\28789\WorkBuddy AI\2026-12-07-21-05-02\sso-portal
set NGINX=E:\BtSoft\nginx\nginx.exe
set PHP=E:\BtSoft\php\82\php-cgi.exe
set REDIS=E:\BtSoft\redis\redis-server.exe
set PHPINI=E:\BtSoft\php\82\php.ini

netstat -ano | findstr /R ":6379 .*LISTENING" >nul
if errorlevel 1 start "sso-redis" "%REDIS%" "E:\BtSoft\redis\redis.windows.conf"
start "sso-php-20086" "%PHP%" -b 127.0.0.1:20086 -c "%PHPINI%"
start "sso-php-20087" "%PHP%" -b 127.0.0.1:20087 -c "%PHPINI%"
start "sso-nginx" "%NGINX%" -p "%ROOT%\local-nginx" -c conf\nginx.conf

echo Local SSO environment starting.
echo Portal: http://127.0.0.1:8088/
echo Demo:   http://127.0.0.1:8089/
