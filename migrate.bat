@echo off
REM Database Migration Script for Windows
REM This script runs all database migrations

echo.
echo ========================================
echo  E2060 School - Database Migration
echo ========================================
echo.

REM Check if PHP is available
where php >nul 2>nul
if errorlevel 1 (
    echo Error: PHP is not installed or not in PATH
    echo Please install PHP or add it to your system PATH
    pause
    exit /b 1
)

REM Run the migration script
php database/migrate.php

REM Pause to see the output
if errorlevel 1 (
    echo.
    echo Migration failed! Check the errors above.
    pause
    exit /b 1
) else (
    echo.
    echo Press any key to close this window...
    pause
)
