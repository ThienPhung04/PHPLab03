@echo off
setlocal
cd /d "%~dp0"
set "LAB_PHP=C:\xampp\php\php.exe"
if exist "%LAB_PHP%" goto run
set "LAB_PHP=php"
:run
"%LAB_PHP%" tools\setup.php
if errorlevel 1 goto failed
echo.
echo Hoan tat. Bat Apache va MySQL, mo http://localhost/PHPLab03/
pause
exit /b 0
:failed
echo.
echo Kiem tra MySQL da bat, duong dan PHP va config.php cua tung ung dung.
pause
exit /b 1
