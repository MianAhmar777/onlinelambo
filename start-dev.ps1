$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$php = "C:\Users\Ahmar\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.2_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
$ini = Join-Path $root "php.ini"

if (-not (Test-Path $php)) {
    Write-Host "PHP not found. Install with: winget install PHP.PHP.8.2"
    exit 1
}

$env:ONLINELAMBO_DEBUG = "1"
Set-Location $root
Write-Host "Starting OnlineLambo at http://localhost:8080"
Write-Host "Press Ctrl+C to stop."
& $php -c $ini -S localhost:8080 -t (Join-Path $root "public_html")
