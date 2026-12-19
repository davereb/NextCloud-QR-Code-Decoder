@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"
echo Building QR Code Decoder... (log: build.log)
(
echo === tools ===
where node npm git openssl tar
node -v
call npm -v
echo === npm install ===
call npm install --no-fund --no-audit
echo exit=!ERRORLEVEL!
echo === npm run package ===
call npm run package
echo exit=!ERRORLEVEL!
echo === done ===
) > build.log 2>&1
type build.log
pause
