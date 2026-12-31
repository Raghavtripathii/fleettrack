# Windows PowerShell 5.1+ / PowerShell 7. Local Docker Desktop only.
# Creates a new isolated Compose project and tears down only that project.
$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$composeFile = Join-Path $PSScriptRoot 'compose.security.yml'
$runner = Join-Path $PSScriptRoot 'security-e2e.mjs'
foreach ($name in @('docker','node')) {
    if (-not (Get-Command $name -ErrorAction SilentlyContinue)) { throw "$name is required." }
}
& node -e "if(Number(process.versions.node.split('.')[0]) < 18) process.exit(1)"
if ($LASTEXITCODE -ne 0) { throw 'Node.js 18 or newer is required.' }

if ($env:DOCKER_HOST -and $env:DOCKER_HOST -notmatch '^(npipe|unix)://') {
    throw 'Refusing a non-local Docker host.'
}
$endpoint = & docker context inspect --format '{{.Endpoints.docker.Host}}'
if ($LASTEXITCODE -ne 0 -or $endpoint -notmatch '^(npipe|unix)://') {
    throw 'Select your local Docker Desktop context before running tests.'
}
& docker info --format '{{.OSType}}' | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Start Docker Desktop first.' }
& docker compose version
if ($LASTEXITCODE -ne 0) { throw 'Docker Compose is required.' }

function New-HexSecret([int] $Size) {
    $bytes = New-Object byte[] $Size
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return ([BitConverter]::ToString($bytes)).Replace('-', '').ToLowerInvariant()
}

$runId = [Guid]::NewGuid().ToString('N').Substring(0,12)
$project = "fleettrack-security-$runId"
$tempEnv = [IO.Path]::GetTempFileName()
[IO.File]::WriteAllText($tempEnv, "# isolated security test; no production configuration" + [Environment]::NewLine)
$composeArgs = @('compose','--env-file',$tempEnv,'-p',$project,'-f',$composeFile)
$previous = @{}
$names = @('FT_E2E_RUN_ID','FT_E2E_DB_PASSWORD','FT_E2E_ROOT_PASSWORD','FT_E2E_USER_PASSWORD','FT_E2E_DEVICE_KEY','FT_E2E_JOB_TOKEN')
$started = $false
$failure = $null

function Run-Compose {
    & docker @composeArgs @args
    if ($LASTEXITCODE -ne 0) { throw "Isolated Docker operation failed: $($args[0])" }
}
try {
    foreach ($name in $names) { $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process') }
    $env:FT_E2E_RUN_ID = $runId
    $env:FT_E2E_DB_PASSWORD = New-HexSecret 32
    $env:FT_E2E_ROOT_PASSWORD = New-HexSecret 32
    $env:FT_E2E_USER_PASSWORD = New-HexSecret 16
    $env:FT_E2E_DEVICE_KEY = New-HexSecret 32
    $env:FT_E2E_JOB_TOKEN = New-HexSecret 32

    Set-Location -LiteralPath $repo
    Write-Host "===== ISOLATED SECURITY TEST: $project =====" -ForegroundColor Cyan
    Write-Host 'Building separate app, MySQL and Redis services. No existing data or .env is used.'
    $started = $true
    Run-Compose up -d --build --wait --wait-timeout 180
    Run-Compose exec -T app php database/migrate.php
    Run-Compose exec -T app php tests/Integration/seed-security.php

    $binding = @(Run-Compose port app 80)
    $line = ($binding | Select-Object -Last 1)
    if ($line -notmatch '^127\.0\.0\.1:(\d+)$') { throw 'Test app was not published to an isolated loopback port.' }
    $port = [int]$Matches[1]

    Write-Host ''
    Write-Host '===== HTTP SECURITY AND FUNCTIONAL TESTS =====' -ForegroundColor Cyan
    & node $runner $port
    if ($LASTEXITCODE -ne 0) { throw 'HTTP security and functional checks failed.' }
    Run-Compose exec -T app php tests/Integration/seed-security.php verify

    Write-Host ''
    Write-Host '===== REDIS OUTAGE TEST =====' -ForegroundColor Cyan
    Run-Compose stop redis
    & node $runner $port --redis-fallback
    if ($LASTEXITCODE -ne 0) { throw 'Redis outage fallback verification failed.' }
} catch {
    $failure = $_.Exception.Message
} finally {
    if ($started) {
        Write-Host ''
        Write-Host "===== CLEANUP: $project ONLY =====" -ForegroundColor Cyan
        & docker @composeArgs down --volumes --remove-orphans --rmi local
        if ($LASTEXITCODE -ne 0) {
            Write-Warning "Cleanup failed for $project. Check Docker Desktop for this isolated project only."
            if (-not $failure) { $failure = 'Isolated Docker project cleanup failed.' }
        }
    }
    foreach ($name in $names) {
        if ($previous.ContainsKey($name)) {
            [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process')
        }
    }
    Remove-Item -LiteralPath $tempEnv -Force -ErrorAction SilentlyContinue
}
if ($failure) { throw $failure }
Write-Host ''
Write-Host 'PHASE 3 ISOLATED END-TO-END TESTS PASSED; TEST RESOURCES REMOVED' -ForegroundColor Green
