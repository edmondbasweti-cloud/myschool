[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path

function Get-DotEnvValue {
    param(
        [Parameter(Mandatory = $true)]
        [string] $Name
    )

    $pattern = '^\s*' + [regex]::Escape($Name) + '\s*=\s*(.*)$'
    foreach ($fileName in @('.env.local', '.env')) {
        $filePath = Join-Path $projectRoot $fileName
        if (-not (Test-Path -LiteralPath $filePath -PathType Leaf)) {
            continue
        }

        foreach ($line in Get-Content -LiteralPath $filePath) {
            $match = [regex]::Match($line, $pattern)
            if (-not $match.Success) {
                continue
            }

            $value = $match.Groups[1].Value.Trim()
            if ($value.Length -ge 2) {
                $first = $value[0]
                $last = $value[$value.Length - 1]
                if (($first -eq '"' -and $last -eq '"') -or ($first -eq "'" -and $last -eq "'")) {
                    $value = $value.Substring(1, $value.Length - 2)
                }
            }
            return $value
        }
    }

    return $null
}

$databaseHost = Get-DotEnvValue -Name 'DB_HOST'
$databaseName = Get-DotEnvValue -Name 'DB_DATABASE'
if ($databaseHost -notmatch '^[a-z0-9.-]+\.tidbcloud\.com$') {
    throw 'Refusing to reset: .env.local/.env does not identify a TiDB Cloud host.'
}
if ([string]::IsNullOrWhiteSpace($databaseName)) {
    throw 'DB_DATABASE is missing from .env.local/.env.'
}

$targetEmail = 'superadmin@ebassoft.com'
Write-Host "This will reset $targetEmail on remote TiDB Cloud database '$databaseName' ($databaseHost)."
$databaseConfirmationText = "RESET $databaseName ON $databaseHost"
$databaseConfirmation = Read-Host "Type $databaseConfirmationText to continue"
if ($databaseConfirmation -cne $databaseConfirmationText) {
    throw 'Confirmation did not match; no changes were made.'
}

$securePassword = $null
$secureConfirmation = $null
$passwordPointer = [IntPtr]::Zero
$confirmationPointer = [IntPtr]::Zero
$password = $null
$confirmation = $null
$process = $null

try {
    $securePassword = Read-Host 'New password (input hidden; minimum 16 characters)' -AsSecureString
    $secureConfirmation = Read-Host 'Confirm new password (input hidden)' -AsSecureString
    $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
    $confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureConfirmation)
    $password = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    $confirmation = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)

    if ($password.Length -lt 16) {
        throw 'The new password must be at least 16 characters.'
    }
    if (-not [string]::Equals($password, $confirmation, [StringComparison]::Ordinal)) {
        throw 'Password confirmation did not match; no changes were made.'
    }

    $php = (Get-Command php -ErrorAction Stop).Source
    $phpScript = Join-Path $PSScriptRoot 'reset-platform-superadmin.php'
    $startInfo = New-Object System.Diagnostics.ProcessStartInfo
    $startInfo.FileName = $php
    $startInfo.Arguments = '"' + $phpScript + '"'
    $startInfo.WorkingDirectory = $projectRoot
    $startInfo.UseShellExecute = $false
    $startInfo.RedirectStandardInput = $true
    $startInfo.RedirectStandardOutput = $true
    $startInfo.RedirectStandardError = $true

    $process = New-Object System.Diagnostics.Process
    $process.StartInfo = $startInfo
    if (-not $process.Start()) {
        throw 'Could not start PHP; no changes were made.'
    }
    $process.StandardInput.WriteLine($databaseConfirmation)
    $process.StandardInput.WriteLine($password)
    $process.StandardInput.WriteLine($confirmation)
    $process.StandardInput.Close()
    $outputTask = $process.StandardOutput.ReadToEndAsync()
    $errorTask = $process.StandardError.ReadToEndAsync()
    $process.WaitForExit()
    $output = $outputTask.Result
    $errorOutput = $errorTask.Result

    if ($process.ExitCode -ne 0) {
        throw (($errorOutput + $output).Trim())
    }
    Write-Output $output.Trim()
}
finally {
    if ($null -ne $process) {
        $process.Dispose()
    }
    if ($passwordPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    }
    if ($confirmationPointer -ne [IntPtr]::Zero) {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
    }
    if ($null -ne $securePassword) {
        $securePassword.Dispose()
    }
    if ($null -ne $secureConfirmation) {
        $secureConfirmation.Dispose()
    }
    $password = $null
    $confirmation = $null
}
