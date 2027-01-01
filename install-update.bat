@echo off
rem Run once after copying an AfyaGrid update into this folder.
cd /d "%~dp0"
if exist database\database.sqlite (
  copy database\database.sqlite "database\backup-%RANDOM%.sqlite" >nul || goto failed
  echo Your data is backed up in the database folder.
)
call php artisan migrate --force || goto failed
call php artisan view:clear || goto failed
echo.
echo Update finished. Now double-click start-afyagrid.bat
pause
exit /b 0
:failed
echo.
echo The update did not finish. Take a screenshot of this window.
pause
