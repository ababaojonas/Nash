param(
    [string]$XamppPath = "C:\xampp",
    [string]$DbHost = "localhost",
    [string]$DbUser = "root",
    [string]$DbPass = "",
    [string]$DbName = "rk_rental",
    [switch]$SkipConfigUpdate,
    [switch]$NonInteractive
)

$ErrorActionPreference = "Stop"

function Write-Step([string]$msg) {
    Write-Host ""
    Write-Host "==> $msg" -ForegroundColor Cyan
}

function Ask-Value([string]$label, [string]$default) {
    $value = Read-Host "$label [$default]"
    if ([string]::IsNullOrWhiteSpace($value)) { return $default }
    return $value
}

function Ask-Secret([string]$label) {
    $secure = Read-Host $label -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
    }
}

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$sqlFile = Join-Path $projectRoot "rk_rental.sql"
$dbConnectFile = Join-Path $projectRoot "db_connect.php"

Write-Host "RK Rental Installer" -ForegroundColor Yellow
Write-Host "Project path: $projectRoot"

if (!(Test-Path $sqlFile)) {
    throw "Missing SQL file: $sqlFile"
}
if (!(Test-Path $dbConnectFile)) {
    throw "Missing db_connect.php: $dbConnectFile"
}

$autoXampp = $XamppPath
if (!(Test-Path $autoXampp)) {
    if ($NonInteractive) {
        throw "XAMPP path not found in non-interactive mode: $autoXampp"
    }
    $autoXampp = Ask-Value "Enter XAMPP path" "C:\xampp"
}

$mysqlExe = Join-Path $autoXampp "mysql\bin\mysql.exe"
if (!(Test-Path $mysqlExe)) {
    throw "mysql.exe not found at: $mysqlExe"
}

Write-Step "Database Configuration"
if (-not $NonInteractive) {
    $DbHost = Ask-Value "MySQL Host" $DbHost
    $DbUser = Ask-Value "MySQL Username" $DbUser
    $DbName = Ask-Value "Database Name" $DbName
    $enteredPass = Ask-Secret "MySQL Password (leave empty for default XAMPP)"
    if ($enteredPass -ne $null) {
        $DbPass = $enteredPass
    }
} else {
    Write-Host "Using non-interactive DB settings:"
    Write-Host "Host: $DbHost"
    Write-Host "User: $DbUser"
    Write-Host "DB:   $DbName"
}

$authArgs = @("--host=$DbHost", "--user=$DbUser", "--default-character-set=utf8mb4")
if (![string]::IsNullOrEmpty($DbPass)) {
    $authArgs += "--password=$DbPass"
}

Write-Step "Creating database if missing"
& $mysqlExe @authArgs --execute="CREATE DATABASE IF NOT EXISTS \`$DbName\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
if ($LASTEXITCODE -ne 0) {
    throw "Failed to create database '$DbName'."
}

Write-Step "Importing rk_rental.sql"
$escapedMysql = '"' + $mysqlExe.Replace('"', '\"') + '"'
$authForCmd = @("--host=$DbHost", "--user=$DbUser")
if (![string]::IsNullOrEmpty($DbPass)) { $authForCmd += "--password=$DbPass" }
$authForCmd += @("--default-character-set=utf8mb4", $DbName)
$cmdImport = "$escapedMysql $($authForCmd -join ' ') < `"$sqlFile`""
cmd /c $cmdImport | Out-Null
if ($LASTEXITCODE -ne 0) {
    throw "Failed to import SQL into '$DbName'."
}

if (-not $SkipConfigUpdate) {
    Write-Step "Updating db_connect.php"
    $content = Get-Content $dbConnectFile -Raw
    $escape = {
        param([string]$s)
        return $s.Replace("\", "\\").Replace("'", "\'")
    }
    $hostEsc = & $escape $DbHost
    $userEsc = & $escape $DbUser
    $passEsc = & $escape $DbPass
    $nameEsc = & $escape $DbName

    $content = $content -replace '(?m)^\$host\s*=\s*".*?";', ('$host = "' + $hostEsc + '";')
    $content = $content -replace '(?m)^\$user\s*=\s*".*?";', ('$user = "' + $userEsc + '";')
    $content = $content -replace '(?m)^\$pass\s*=\s*".*?";', ('$pass = "' + $passEsc + '";')
    $content = $content -replace '(?m)^\$dbname\s*=\s*".*?";', ('$dbname = "' + $nameEsc + '";')
    Set-Content -Path $dbConnectFile -Value $content -Encoding UTF8
}

Write-Step "Setup Complete"
Write-Host "Database: $DbName"
Write-Host "db_connect.php updated: $([bool](-not $SkipConfigUpdate))"
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Green
Write-Host "1. Start Apache and MySQL from XAMPP."
Write-Host "2. Open: http://localhost/rk_rental/login.php"
