@echo off
setlocal
set "ANTAM_PHP=C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
if not exist "%ANTAM_PHP%" (
    where php.exe >nul 2>&1
    if errorlevel 1 (
        echo Khong tim thay PHP. Hay them PHP 8.3 tro len vao PATH.
        exit /b 1
    )
    set "ANTAM_PHP=php.exe"
)

pushd "%~dp0" || exit /b 1
"%ANTAM_PHP%" artisan reverb:start %*
set "ANTAM_EXIT=%ERRORLEVEL%"
popd
exit /b %ANTAM_EXIT%
