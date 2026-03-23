@echo off
setlocal

set XAMPP_PATH=C:\xampp
set PROJECT_PATH=%XAMPP_PATH%\htdocs\rk_rental

echo Starting Apache and MySQL...
if exist "%XAMPP_PATH%\apache\bin\httpd.exe" start "" /b "%XAMPP_PATH%\apache\bin\httpd.exe"
if exist "%XAMPP_PATH%\mysql\bin\mysqld.exe" start "" /b "%XAMPP_PATH%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP_PATH%\mysql\bin\my.ini"

timeout /t 5 /nobreak >nul

echo Running RK Rental DB setup...
powershell -NoProfile -ExecutionPolicy Bypass -File "%PROJECT_PATH%\install_rk_rental.ps1" -XamppPath "%XAMPP_PATH%" -DbHost "localhost" -DbUser "root" -DbPass "" -DbName "rk_rental" -NonInteractive
if errorlevel 1 (
  echo Database setup failed.
  exit /b 1
)

echo Setup complete.
exit /b 0
