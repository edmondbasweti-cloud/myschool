$phpCommand = Get-Command php -ErrorAction SilentlyContinue
if ($null -ne $phpCommand) {
    $php = $phpCommand.Source
} elseif (Test-Path 'C:\xampp\php\php.exe') {
    $php = 'C:\xampp\php\php.exe'
} else {
    Write-Error 'PHP was not found. Add PHP to PATH or install it under C:\xampp\php.'
    exit 1
}

$installer = Join-Path $PSScriptRoot 'database\install-registry.php'
& $php $installer @args
exit $LASTEXITCODE
