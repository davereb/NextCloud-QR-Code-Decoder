@echo off
setlocal
cd /d "%~dp0"
set "LOG=%~dp0sign-release.log"
set "CERTDIR=%USERPROFILE%\.nextcloud\certificates"
set "KEY=%CERTDIR%\qrdecoder.key"
set "REL=%~dp0release"
set "OPENSSL="
for %%P in ("%LOCALAPPDATA%\Programs\Git\usr\bin\openssl.exe" "%LOCALAPPDATA%\Programs\Git\mingw64\bin\openssl.exe" "%ProgramFiles%\Git\usr\bin\openssl.exe" "%ProgramFiles%\Git\mingw64\bin\openssl.exe") do (
  if not defined OPENSSL if exist %%P set "OPENSSL=%%~P"
)
echo === sign-release === > "%LOG%"
if not defined OPENSSL ( echo ERROR: openssl.exe not found >> "%LOG%" & goto done )
if not exist "%KEY%" ( echo ERROR: %KEY% not found >> "%LOG%" & goto done )

rem Store the certificate next to the key
copy /y "%~dp0qrdecoder.crt" "%CERTDIR%\qrdecoder.crt" >> "%LOG%" 2>&1

rem Check the key belongs to the certificate
"%OPENSSL%" x509 -in "%CERTDIR%\qrdecoder.crt" -noout -pubkey > "%REL%\cert.pub" 2>> "%LOG%"
"%OPENSSL%" pkey -in "%KEY%" -pubout > "%REL%\key.pub" 2>> "%LOG%"
fc /b "%REL%\cert.pub" "%REL%\key.pub" > nul && (echo key matches certificate: YES >> "%LOG%") || (echo key matches certificate: NO >> "%LOG%" & goto done)

rem Signature over the app id (for registering the app)
<nul set /p ="qrdecoder" > "%REL%\appid.txt"
"%OPENSSL%" dgst -sha512 -sign "%KEY%" "%REL%\appid.txt" | "%OPENSSL%" base64 > "%REL%\appid.sig"
echo === app id signature === >> "%LOG%"
type "%REL%\appid.sig" >> "%LOG%"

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
