@echo off
set "POS_URL=%~1"
if "%POS_URL%"=="" set "POS_URL=http://127.0.0.1:8000/login"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0abrir-pos-kiosco.ps1" -Url "%POS_URL%"
