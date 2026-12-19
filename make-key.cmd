@echo off
setlocal
cd /d "%~dp0"
set "LOG=%~dp0make-key.log"
set "CERTDIR=%USERPROFILE%\.nextcloud\certificates"
set "OPENSSL="
for %%P in ("%LOCALAPPDATA%\Programs\Git\usr\bin\openssl.exe" "%LOCALAPPDATA%\Programs\Git\mingw64\bin\openssl.exe" "%ProgramFiles%\Git\usr\bin\openssl.exe" "%ProgramFiles%\Git\mingw64\bin\openssl.exe") do (
  if not defined OPENSSL if exist %%P set "OPENSSL=%%~P"
)
echo === openssl === > "%LOG%"
if not defined OPENSSL (
  echo ERROR: openssl.exe not found in the Git for Windows folders. >> "%LOG%"
  goto done
)
echo %OPENSSL% >> "%LOG%"
"%OPENSSL%" version >> "%LOG%" 2>&1
if not exist "%CERTDIR%" mkdir "%CERTDIR%"
if exist "%CERTDIR%\qrdecoder.key" (
  echo Key already exists at %CERTDIR%\qrdecoder.key - not overwriting it. >> "%LOG%"
  goto copycsr
)
echo === creating key and CSR in %CERTDIR% === >> "%LOG%"
"%OPENSSL%" req -nodes -newkey rsa:4096 -keyout "%CERTDIR%\qrdecoder.key" -out "%CERTDIR%\qrdecoder.csr" -subj "/CN=qrdecoder" >> "%LOG%" 2>&1
echo exit=%ERRORLEVEL% >> "%LOG%"
:copycsr
copy /y "%CERTDIR%\qrdecoder.csr" "%~dp0qrdecoder.csr" >> "%LOG%" 2>&1
:done
echo === done === >> "%LOG%"
type "%LOG%"
pause
