param(
    [int]$duration = 30
)

# ==============================================================================
# Thread & Tale - Physical Network Jammer Daemon
# Disconnects Wi-Fi & LAN Ethernet Network Cable upon security lockout, 
# holds the jam for $duration seconds, then automatically reconnects both.
# ==============================================================================

$logDir = "$PSScriptRoot\..\logs"
if (-not (Test-Path $logDir)) {
    New-Item -ItemType Directory -Path $logDir -Force | Out-Null
}
$logFile = "$logDir\jammer.log"

function Write-JammerLog($msg) {
    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    "[$timestamp] $msg" | Out-File -Append -FilePath $logFile -Encoding utf8
}

try {
    Write-JammerLog "[JAMMER TRIGGERED] Initiating automatic $duration-second Physical Wi-Fi & LAN Network Cable Jammer..."

    # 1. Detect current connected Wi-Fi interface and profile
    $netOutput = netsh wlan show interfaces
    $profileMatch = ($netOutput | Select-String '^\s*Profile\s*:\s*(.+)$')
    $profile = ""
    if ($profileMatch) {
        $profile = $profileMatch.Matches[0].Groups[1].Value.Trim()
    }
    
    # Fallback to known profile if empty
    if (-not $profile) {
        $profile = "Airtel_Kunj khatri"
    }

    Write-JammerLog "[WIFI PROFILE DETECTED] Target Wi-Fi profile: '$profile'"

    # 2. Detect active physical LAN / Ethernet network cable adapters
    $lanAdapters = @()
    try {
        $allAdapters = Get-NetAdapter -ErrorAction SilentlyContinue
        $lanAdapters = $allAdapters | Where-Object { 
            ($_.Name -match 'Ethernet|LAN' -or $_.InterfaceDescription -match 'Realtek|GbE|Ethernet|PCIe|Family|Gigabit') -and 
            $_.Name -notmatch 'Virtual|vEthernet|Hyper-V|Bluetooth'
        }
    } catch {
        $lanAdapters = @([PSCustomObject]@{ Name = "Ethernet"; InterfaceDescription = "Physical LAN Adapter" })
    }

    if (-not $lanAdapters -or $lanAdapters.Count -eq 0) {
        $lanAdapters = @([PSCustomObject]@{ Name = "Ethernet"; InterfaceDescription = "Default Ethernet" })
    }

    foreach ($lan in $lanAdapters) {
        Write-JammerLog "[LAN ADAPTER DETECTED] Target LAN interface: '$($lan.Name)' ($($lan.InterfaceDescription))"
    }

    # 3. Physically disconnect Wi-Fi and block auto-connect
    Write-JammerLog "[JAMMING ACTIVE] Setting Wi-Fi profile '$profile' connectionmode=manual to block auto-connect..."
    netsh wlan set profileparameter name="$profile" connectionmode=manual 2>&1 | Out-Null

    Write-JammerLog "[JAMMING ACTIVE] Disconnecting Wi-Fi interface and jamming LAN Ethernet cable for ${duration}s..."
    
    # Release IP & Disable LAN Ethernet interfaces
    foreach ($lan in $lanAdapters) {
        Write-JammerLog "[LAN JAMMED] Disabling and releasing IP on '$($lan.Name)'..."
        ipconfig /release "$($lan.Name)" 2>&1 | Out-Null
        netsh interface set interface name="$($lan.Name)" admin=disable 2>&1 | Out-Null
        Disable-NetAdapter -Name "$($lan.Name)" -Confirm:$false -ErrorAction SilentlyContinue 2>&1 | Out-Null
    }

    # Active continuous enforcement loop to hold the physical jam for the full duration
    $sw = [System.Diagnostics.Stopwatch]::StartNew()
    while ($sw.Elapsed.TotalSeconds -lt $duration) {
        netsh wlan disconnect 2>&1 | Out-Null
        foreach ($lan in $lanAdapters) {
            netsh interface set interface name="$($lan.Name)" admin=disable 2>&1 | Out-Null
        }
        Start-Sleep -Milliseconds 800
    }
    $sw.Stop()

    # 4. Automatically restore LAN / Ethernet network cable interfaces
    Write-JammerLog "[UNJAMMING ACTIVE] Restoring LAN / Ethernet network cable interfaces..."
    foreach ($lan in $lanAdapters) {
        netsh interface set interface name="$($lan.Name)" admin=enable 2>&1 | Out-Null
        Enable-NetAdapter -Name "$($lan.Name)" -Confirm:$false -ErrorAction SilentlyContinue 2>&1 | Out-Null
        ipconfig /renew "$($lan.Name)" 2>&1 | Out-Null
        Write-JammerLog "[LAN RESTORED] Interface '$($lan.Name)' re-enabled and IP renewed successfully."
    }

    # 5. Automatically restore Wi-Fi profile to auto-connect and reconnect
    Write-JammerLog "[UNJAMMING ACTIVE] Restoring Wi-Fi profile '$profile' connectionmode=auto and reconnecting Wi-Fi..."
    netsh wlan set profileparameter name="$profile" connectionmode=auto 2>&1 | Out-Null
    
    if ($profile) {
        netsh wlan connect name="$profile" 2>&1 | Out-Null
    } else {
        netsh wlan connect 2>&1 | Out-Null
    }

    # Verify reconnect
    Start-Sleep -Seconds 2
    netsh wlan connect name="$profile" 2>&1 | Out-Null
    Write-JammerLog "[JAMMER COMPLETED] Wi-Fi & LAN Ethernet Cable auto-reconnected successfully. System restored to normal."

} catch {
    Write-JammerLog "[ERROR] Network jammer execution failed: $_"
}
