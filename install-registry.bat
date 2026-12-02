@echo off
setlocal
cd /d "%~dp0"

where php >nul 2>nul
if not errorlevel 1 (
    set "PHP_EXE=php"
) else if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
) else (
    echo PHP was not found. Add PHP to PATH or install it under C:\xampp\php.
    exit /b 1
)

"%PHP_EXE%" database\install-registry.php %*
set "EXIT_CODE=%ERRORLEVEL%"
if not "%EXIT_CODE%"=="0" (
    echo Registry installation failed.
    exit /b %EXIT_CODE%
)
echo Registry installer completed successfully.
