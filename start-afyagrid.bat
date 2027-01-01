@echo off
rem Starts AfyaGrid and its network monitoring. Keep both windows open.
rem It uses port 8010 so it does not clash with other projects on port 8000.
cd /d "%~dp0"
start "AfyaGrid monitoring" cmd /k php artisan schedule:work
start "AfyaGrid" cmd /k php artisan serve --port=8010
timeout /t 4 >nul
start http://localhost:8010
