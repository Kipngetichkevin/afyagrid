@echo off
rem Backs up the data, updates the database, sends the code to GitHub and starts AfyaGrid.
rem "call" is needed because Laravel Herd provides php as a batch file.
cd /d "%~dp0"
title AfyaGrid setup - please do not close
set "LOG=storage\logs\setup.log"
echo AfyaGrid setup %DATE% %TIME% > "%LOG%"
echo.
echo  AfyaGrid setup. It can take a few minutes.
echo  Please do not close this window or press Ctrl+C.
echo.
echo 1 of 4: Backing up your data
if exist database\database.sqlite copy database\database.sqlite "database\backup-%RANDOM%.sqlite" || goto failed
echo BACKUP OK %TIME% >> "%LOG%"
echo.
echo 2 of 4: Updating the database. The first start of PHP can be slow.
call php -v || goto failed
echo PHP OK %TIME% >> "%LOG%"
call php artisan migrate --force --no-interaction || goto failed
call php artisan view:clear || goto failed
echo DATABASE OK %TIME% >> "%LOG%"
echo.
echo 3 of 4: Sending the code to GitHub. Sign in if a window opens.
git add -A
git diff --cached --quiet || git commit -q -m "Add network monitoring and hospital areas"
git push origin main && echo GITHUB OK %TIME% >> "%LOG%" || echo GITHUB FAILED %TIME% >> "%LOG%"
echo.
echo 4 of 4: Starting AfyaGrid
echo STARTED %TIME% >> "%LOG%"
call start-afyagrid.bat
echo.
echo Finished. AfyaGrid is at http://localhost:8010
pause
exit /b 0
:failed
echo FAILED %TIME% >> "%LOG%"
echo.
echo Something went wrong. Please take a photo of this window.
pause
