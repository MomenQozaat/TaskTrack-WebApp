# TaskTrack shortcuts for Windows PowerShell (same commands as the Makefile).
# Usage:  .\scripts\tasktrack.ps1 <command>
# Example: .\scripts\tasktrack.ps1 up

param(
    [Parameter(Position = 0)]
    [ValidateSet('help', 'env', 'build', 'up', 'down', 'restart', 'logs', 'ps', 'health', 'clean')]
    [string]$Command = 'help'
)

# Always run from the project root (the folder above scripts/)
Set-Location (Split-Path -Parent $PSScriptRoot)

function Initialize-EnvFile {
    if (Test-Path '.env') {
        Write-Host '.env already exists'
    } else {
        Copy-Item '.env.example' '.env'
        Write-Host 'Created .env - change the passwords!'
    }
}

function Get-AppPort {
    $line = Get-Content '.env' -ErrorAction SilentlyContinue | Where-Object { $_ -match '^APP_PORT=' }
    if ($line) { return ($line -split '=', 2)[1].Trim() }
    return '8080'
}

switch ($Command) {
    'help' {
        Write-Host 'env      Create .env from .env.example'
        Write-Host 'build    Build the Docker images'
        Write-Host 'up       Build and start the app, wait until healthy'
        Write-Host 'down     Stop and remove the containers (data is kept)'
        Write-Host 'restart  Restart the containers'
        Write-Host 'logs     Follow the logs'
        Write-Host 'ps       Show container status'
        Write-Host 'health   Call the health endpoint'
        Write-Host 'clean    Stop and DELETE the database volume (all tasks!)'
    }
    'env'     { Initialize-EnvFile }
    'build'   { Initialize-EnvFile; docker compose build }
    'up' {
        Initialize-EnvFile
        docker compose up -d --build --wait
        if ($LASTEXITCODE -eq 0) { Write-Host "TaskTrack is running at http://localhost:$(Get-AppPort)" }
    }
    'down'    { docker compose down }
    'restart' { docker compose restart }
    'logs'    { docker compose logs -f }
    'ps'      { docker compose ps }
    'health'  {
        try {
            (Invoke-WebRequest -UseBasicParsing "http://localhost:$(Get-AppPort)/health.php").Content
        } catch {
            Write-Host "Health check failed: $($_.Exception.Message)"
            exit 1
        }
    }
    'clean' {
        $answer = Read-Host 'This deletes ALL tasks in the database. Type yes to continue'
        if ($answer -eq 'yes') { docker compose down -v --rmi local } else { Write-Host 'Cancelled' }
    }
}

exit $LASTEXITCODE
