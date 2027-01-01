@echo off
rem Starts AfyaGrid so other computers on the same network can open it.
rem Change the default admin password before using this.
cd /d "%~dp0"
echo Other computers can open AfyaGrid at http://YOUR-IP:8010
echo Your IP address is one of these:
ipconfig | findstr IPv4
start "AfyaGrid monitoring" cmd /k php artisan schedule:work
call php artisan serve --host=0.0.0.0 --port=8010
pause
