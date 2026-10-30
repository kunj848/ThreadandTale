@echo off
title Thread & Tale - Store & MongoDB Atlas Launcher
cls
where php >nul 2>nul
if %errorlevel% neq 0 (
    set PATH=%PATH%;C:\xampp\php
)
php run.php
pause
