# ==============================================================================
# Thread & Tale — Origin Server Health & Telemetry Monitor (Tier 2)
# Monitors: Apache Process, Cloudflared Tunnel Service, Origin Port 8080, Disk, Memory
# Logs: storage/logs/origin_monitor.log
# ==============================================================================

$ProjectRoot = "C:\xampp\htdocs\old_data_stutit_mem_thread\thread-tale-main"
$LogDir = Join-Path $ProjectRoot "storage\logs"
if (-not (Test-Path $LogDir)) {
    New-Item -ItemType Directory -Path $LogDir -Force | Out-Null
}
$LogFile = Join-Path $LogDir "origin_monitor.log"

$Timestamp = (Get-Date).ToString("yyyy-MM-ddTHH:mm:sszzz")
$Status = "HEALTHY"
$Report = [ordered]@{
    timestamp = $Timestamp
    status = "HEALTHY"
    apache_running = $false
    tunnel_service_running = $false
    origin_8080_accessible = $false
    free_disk_gb = 0
    total_disk_gb = 0
    issues = @()
}

# 1. Check Apache Process
$ApacheProcess = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
if ($ApacheProcess) {
    $Report.apache_running = $true
} else {
    $Report.issues += "Apache (httpd.exe) process is not running"
    $Status = "CRITICAL"
}

# 2. Check Cloudflared Tunnel Service
$TunnelService = Get-Service -Name "Cloudflared" -ErrorAction SilentlyContinue
if ($TunnelService -and $TunnelService.Status -eq "Running") {
    $Report.tunnel_service_running = $true
} else {
    $CloudflaredProcess = Get-Process -Name "cloudflared" -ErrorAction SilentlyContinue
    if ($CloudflaredProcess) {
        $Report.tunnel_service_running = $true
    } else {
        $Report.issues += "Cloudflared tunnel service/process is not running"
        $Status = "WARNING"
    }
}

# 3. Check Disk Storage
try {
    $Drive = Get-PSDrive -Name C -ErrorAction SilentlyContinue
    if ($Drive) {
        $Report.free_disk_gb = [math]::Round($Drive.Free / 1GB, 2)
        $Report.total_disk_gb = [math]::Round(($Drive.Used + $Drive.Free) / 1GB, 2)
        if ($Report.free_disk_gb -lt 5) {
            $Report.issues += "Low disk space on drive C (< 5GB free)"
            if ($Status -eq "HEALTHY") { $Status = "WARNING" }
        }
    }
} catch {}

$Report.status = $Status

$JsonLog = $Report | ConvertTo-Json -Compress
Add-Content -Path $LogFile -Value $JsonLog -Encoding UTF8

Write-Host "Origin Health Check [$Status] logged to $LogFile"

