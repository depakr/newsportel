@echo off
REM Windows Task Scheduler: run daily at morning time (e.g. 6:00 AM)
cd /d "%~dp0.."
"C:\xampp\php\php.exe" "%~dp0ipo-sync-cron.php"
