@echo off
title Thread & Tale - Enterprise Desktop Suite Launcher
echo ==============================================================================
echo THREAD & TALE - EXECUTIVE DESKTOP APPLICATION LAUNCHER
echo ==============================================================================
echo.
echo Launching High-Performance Administrator Desktop Client...
echo Target: http://localhost:8080/s_website/admin/dashboard.php
echo.

cd /d "%~dp0desktop-app"

if not exist "node_modules\electron" (
    echo [Setup] First time initialization: Installing Electron runtime dependencies...
    call npm install
)

start "" npx electron .
exit

