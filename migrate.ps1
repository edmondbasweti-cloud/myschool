# Database Migration Script for Windows PowerShell
# E2060 School Management System
# Usage: .\migrate.ps1

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  E2060 School - Database Migration" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check if PHP is available
$phpExists = $null
try {
    $phpExists = (Get-Command php -ErrorAction Stop)
} catch {
    Write-Host "Error: PHP is not installed or not in PATH" -ForegroundColor Red
    Write-Host "Please install PHP or add it to your system PATH" -ForegroundColor Yellow
    Write-Host ""
    Read-Host "Press Enter to exit"
    exit 1
}

Write-Host "✓ PHP found at: $($phpExists.Source)" -ForegroundColor Green
Write-Host ""

# Run the migration script
Write-Host "Running migrations..." -ForegroundColor Cyan
Write-Host ""

& php database/migrate.php

$exitCode = $LASTEXITCODE

Write-Host ""
if ($exitCode -eq 0) {
    Write-Host "✓ Database migration completed successfully!" -ForegroundColor Green
} else {
    Write-Host "✗ Migration failed! Check the errors above." -ForegroundColor Red
}

Write-Host ""
Read-Host "Press Enter to exit"
exit $exitCode
