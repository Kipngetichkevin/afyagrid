@echo off
rem Sends the code in this folder to GitHub.
cd /d "%~dp0"
git add -A || goto failed
git diff --cached --quiet && echo No new changes to save. || git commit -m "Update AfyaGrid" || goto failed
git push origin main || goto failed
echo.
echo GitHub is up to date.
pause
exit /b 0
:failed
echo.
echo GitHub was not updated. Take a screenshot of this window.
pause
