@echo off
chcp 65001 >nul
"C:\xampp\php\php.exe" "%~dp0buat_admin.php" %*
echo.
pause
