@echo off
echo Installing Node.js LTS and Git for Windows (includes OpenSSL) with winget...
winget install --id OpenJS.NodeJS.LTS -e --accept-package-agreements --accept-source-agreements
winget install --id Git.Git -e --accept-package-agreements --accept-source-agreements
echo.
echo Done. Close this window, then double-click build.cmd.
pause
