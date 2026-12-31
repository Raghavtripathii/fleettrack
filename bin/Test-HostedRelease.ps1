# Read-only HTTPS smoke check. No credentials, mutations, redirects or production data tests.
param([string]$BaseUrl = 'https://fleettrack-31l7.onrender.com')
$ErrorActionPreference = 'Stop'

$uri = $null
if (![Uri]::TryCreate($BaseUrl, [UriKind]::Absolute, [ref]$uri) -or
    $uri.Scheme -ne 'https' -or $uri.UserInfo -or $uri.Query -or $uri.Fragment -or
    $uri.AbsolutePath -ne '/') {
    throw 'Use the authorized bare HTTPS application origin, without credentials or paths.'
}
if (!(Get-Command curl.exe -ErrorAction SilentlyContinue)) {
    throw 'curl.exe is required.'
}
$base = $uri.GetLeftPart([UriPartial]::Authority)
$temp = Join-Path ([IO.Path]::GetTempPath()) ('FleetTrack_HostedSmoke_' + [Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $temp | Out-Null

function Require-Match([string] $Value, [string] $Pattern, [string] $Label) {
    if ($Value -notmatch $Pattern) { throw "Hosted check failed: $Label" }
}

function Test-Endpoint([string] $Path, [int] $ExpectedCode, [string] $ExpectedStatus = '') {
    $headersFile = Join-Path $temp 'headers.txt'
    $bodyFile = Join-Path $temp 'body.txt'
    $code = ''
    $maxAttempts = 1
    if ($Path -in @('/health','/ready')) { $maxAttempts = 3 }
    for ($attempt = 1; $attempt -le $maxAttempts; $attempt++) {
        $code = & curl.exe --silent --show-error --connect-timeout 15 --max-time 90 --proto '=https' --dump-header $headersFile --output $bodyFile --write-out '%{http_code}' "$base$Path"
        $curlExit = $LASTEXITCODE
        if ($curlExit -eq 0 -and $code -eq [string]$ExpectedCode) { break }
        if ($attempt -lt $maxAttempts) {
            Write-Host "Waiting for $Path (attempt $attempt/$maxAttempts)"
            Start-Sleep -Seconds 5
        }
    }
    if ($curlExit -ne 0 -or $code -ne [string]$ExpectedCode) {
        throw "$Path expected HTTP $ExpectedCode, received $code (curl exit $curlExit)"
    }
    $headers = Get-Content -LiteralPath $headersFile -Raw
    Require-Match $headers '(?im)^strict-transport-security:\s*max-age=[1-9][0-9]*' "$Path HSTS"
    Require-Match $headers '(?im)^x-content-type-options:\s*nosniff\s*$' "$Path MIME header"
    Require-Match $headers '(?im)^x-frame-options:\s*DENY\s*$' "$Path framing header"
    Require-Match $headers '(?im)^cache-control:[^\r\n]*\bno-store\b' "$Path no-store"
    if ($ExpectedStatus) {
        $json = Get-Content -LiteralPath $bodyFile -Raw | ConvertFrom-Json
        if ($json.status -ne $ExpectedStatus) { throw "$Path unexpected JSON status" }
    } elseif ($Path -eq '/login') {
        Require-Match $headers '(?im)^content-security-policy:[^\r\n]*frame-ancestors\s+''none''' "$Path CSP"
        $html = Get-Content -LiteralPath $bodyFile -Raw
        Require-Match $html '(?i)type\s*=\s*["'']password["'']' 'Login password field'
    } elseif ($Path -eq '/api/v1/fleet/live') {
        $json = Get-Content -LiteralPath $bodyFile -Raw | ConvertFrom-Json
        if ($json.error -ne 'Unauthenticated' -or $null -ne $json.vehicles) {
            throw 'Anonymous live endpoint did not return the expected private-data rejection'
        }
    }
    Write-Host "[PASS] $Path HTTP $ExpectedCode" -ForegroundColor Green
}

try {
    Write-Host "Read-only verification: $base" -ForegroundColor Cyan
    Test-Endpoint '/health' 200 'ok'
    Test-Endpoint '/ready' 200 'ready'
    Test-Endpoint '/login' 200
    Test-Endpoint '/api/v1/fleet/live' 401
    Write-Host 'HOSTED HTTP GATES PASSED. Confirm Render commit, authenticated UI and scheduler separately.' -ForegroundColor Green
}
finally {
    Remove-Item -LiteralPath $temp -Recurse -Force -ErrorAction SilentlyContinue
}
