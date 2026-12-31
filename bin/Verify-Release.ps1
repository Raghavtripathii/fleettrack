# Run on Windows PowerShell with local Docker Desktop running. No production changes.
$ErrorActionPreference = 'Stop'
$repo = Split-Path $PSScriptRoot -Parent
Set-Location -LiteralPath $repo

function Run-Step([string] $Tool, [string[]] $Arguments) {
    & $Tool @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "Release gate failed: $Tool $($Arguments -join ' ')"
    }
}

foreach ($tool in @('git', 'php', 'composer', 'node', 'docker')) {
    if (!(Get-Command $tool -ErrorAction SilentlyContinue)) {
        throw "$tool is not available. Install the local development prerequisites first."
    }
}

Write-Host '===== PHP / LOCKED DEPENDENCIES =====' -ForegroundColor Cyan
Run-Step 'composer' @('validate','--no-check-publish')
Run-Step 'composer' @('install','--no-interaction','--prefer-dist')
Run-Step 'composer' @('audit','--locked','--no-interaction')
Run-Step 'composer' @('lint')
foreach ($file in Get-ChildItem tests -Recurse -Filter *.php -File) {
    Run-Step 'php' @('-l',$file.FullName)
}
Run-Step 'composer' @('test')
Run-Step 'composer' @('analyse')

Write-Host '===== JAVASCRIPT / FRONTEND =====' -ForegroundColor Cyan
foreach ($file in Get-ChildItem public/assets/js -Filter *.js -File) {
    Run-Step 'node' @('--check',$file.FullName)
}
Run-Step 'node' @('--check','tests/Integration/security-e2e.mjs')
Run-Step 'node' @('--check','scheduler/cloudflare/worker.mjs')
Run-Step 'node' @('tests/Frontend/smoke.cjs','.')

Write-Host '===== DISPOSABLE SECURITY / FUNCTIONAL TESTS =====' -ForegroundColor Cyan
Run-Step 'powershell.exe' @('-NoProfile','-ExecutionPolicy','Bypass','-File',(Join-Path $repo 'tests/Integration/Run-SecurityE2E.ps1'))

Run-Step 'git' @('diff','--check')
Run-Step 'git' @('diff','--cached','--check')
Write-Host 'LOCAL RELEASE GATES PASSED. CI, browser and hosted gates still required.' -ForegroundColor Green
