@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"
set "LOG=%~dp0sign-release.log"
set "CERTDIR=%USERPROFILE%\.nextcloud\certificates"
set "KEY=%CERTDIR%\qrdecoder.key"
set "REL=%~dp0release"
set "OPENSSL="
for %%P in ("%LOCALAPPDATA%\Programs\Git\usr\bin\openssl.exe" "%LOCALAPPDATA%\Programs\Git\mingw64\bin\openssl.exe" "%ProgramFiles%\Git\usr\bin\openssl.exe" "%ProgramFiles%\Git\mingw64\bin\openssl.exe") do (
  if not defined OPENSSL if exist %%P set "OPENSSL=%%~P"
)
if not exist "%REL%" mkdir "%REL%"
echo === sign-release === > "%LOG%"
if not defined OPENSSL ( echo ERROR: openssl.exe not found >> "%LOG%" & goto done )
if not exist "%KEY%" ( echo ERROR: %KEY% not found >> "%LOG%" & goto done )

rem Store the certificate next to the key, if a copy is in this folder
if exist "%~dp0qrdecoder.crt" copy /y "%~dp0qrdecoder.crt" "%CERTDIR%\qrdecoder.crt" >> "%LOG%" 2>&1
if not exist "%CERTDIR%\qrdecoder.crt" ( echo ERROR: %CERTDIR%\qrdecoder.crt not found >> "%LOG%" & goto done )

rem Check the key belongs to the certificate
"%OPENSSL%" x509 -in "%CERTDIR%\qrdecoder.crt" -noout -pubkey > "%REL%\cert.pub" 2>> "%LOG%"
"%OPENSSL%" pkey -in "%KEY%" -pubout > "%REL%\key.pub" 2>> "%LOG%"
fc /b "%REL%\cert.pub" "%REL%\key.pub" > nul && (echo key matches certificate: YES >> "%LOG%") || (echo key matches certificate: NO >> "%LOG%" & goto done)

rem Copy a fresh build into release\ under its version number
if exist "%~dp0build\qrdecoder.tar.gz" (
  for /f "usebackq delims=" %%V in (`node -e "console.log(require('fs').readFileSync('appinfo/info.xml','utf8').match(/<version>([^<]+)<\/version>/)[1])"`) do set "VER=%%V"
  if defined VER (
    copy /y "%~dp0build\qrdecoder.tar.gz" "%REL%\qrdecoder-!VER!.tar.gz" >> "%LOG%" 2>&1
    echo build copied to release\qrdecoder-!VER!.tar.gz >> "%LOG%"
  )
)

rem Signature over the app id (for registering the app)
<nul set /p ="qrdecoder" > "%REL%\appid.txt"
"%OPENSSL%" dgst -sha512 -sign "%KEY%" "%REL%\appid.txt" | "%OPENSSL%" base64 > "%REL%\appid.sig"

rem Signature over each release archive
for %%F in ("%REL%\qrdecoder-*.tar.gz") do (
  "%OPENSSL%" dgst -sha512 -sign "%KEY%" "%%~F" | "%OPENSSL%" base64 > "%%~F.sig"
  echo === %%~nxF signature === >> "%LOG%"
  type "%%~F.sig" >> "%LOG%"
)
:done
echo === done === >> "%LOG%"
type "%LOG%"
pause
