# =====================================================================
# tasks.ps1 — PowerShell task runner (Windows host).
# Usage:  .\tasks.ps1 <target> [args]
# Targets: setup | up | down | seed | benchmark | analyze | paper | clean | help
#
# This is the Windows-native equivalent of the Makefile (kept for
# Linux/macOS reproducibility). Both call the same docker compose stack.
# =====================================================================
param(
    [Parameter(Position = 0)]
    [string]$Target = "help",
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$Rest
)

$ErrorActionPreference = "Stop"

# Ensure docker is reachable even if PATH wasn't refreshed since install.
$dockerBin = "C:\Program Files\Docker\Docker\resources\bin"
if (Test-Path $dockerBin) { $env:Path += ";$dockerBin" }

function Invoke-Compose { param([string[]]$Args) & docker compose @Args }

switch ($Target.ToLower()) {
    "setup" {
        Write-Host "==> Copying .env (if missing) and building images..." -ForegroundColor Cyan
        if (-not (Test-Path ".env")) { Copy-Item ".env.example" ".env" }
        Invoke-Compose @("build")
        Write-Host "==> Done. Next: .\tasks.ps1 up" -ForegroundColor Green
    }
    "up" {
        Write-Host "==> Starting infra (mysql, redis, memcached, app, nginx)..." -ForegroundColor Cyan
        Invoke-Compose @("up", "-d", "mysql", "redis", "memcached", "app", "nginx")
        Invoke-Compose @("ps")
    }
    "down" {
        Invoke-Compose @("down")
    }
    "seed" {
        Write-Host "==> Running synthetic EMR seeder (Fase 2)..." -ForegroundColor Cyan
        Write-Host "    [not implemented until Fase 2]" -ForegroundColor Yellow
    }
    "benchmark" {
        Write-Host "==> Running full benchmark (Fase 4)..." -ForegroundColor Cyan
        Write-Host "    [not implemented until Fase 4]" -ForegroundColor Yellow
    }
    "analyze" {
        Write-Host "==> Running statistical analysis (Fase 5)..." -ForegroundColor Cyan
        Write-Host "    [not implemented until Fase 5]" -ForegroundColor Yellow
    }
    "paper" {
        Write-Host "==> Building manuscript docx (Fase 8)..." -ForegroundColor Cyan
        Write-Host "    [not implemented until Fase 8]" -ForegroundColor Yellow
    }
    "clean" {
        Write-Host "==> Stopping stack and removing volumes..." -ForegroundColor Cyan
        Invoke-Compose @("down", "-v")
    }
    default {
        Write-Host @"
Caching-Strategies benchmark — task runner

  .\tasks.ps1 setup       Build all Docker images (.env auto-created)
  .\tasks.ps1 up          Start infra services (detached)
  .\tasks.ps1 down        Stop services
  .\tasks.ps1 seed        Seed synthetic EMR data        [Fase 2]
  .\tasks.ps1 benchmark   Run full benchmark matrix      [Fase 4]
  .\tasks.ps1 analyze     Run statistical analysis       [Fase 5]
  .\tasks.ps1 paper       Build manuscript .docx         [Fase 8]
  .\tasks.ps1 clean       Stop + remove volumes
"@ -ForegroundColor White
    }
}
