@echo off
title RFID Attendance System Launcher

echo ================================
echo STARTING RFID ATTENDANCE SYSTEM
echo ================================

:: 🟢 1. Start MySQL
echo Starting MySQL...
net start MySQL80

:: 🟢 2. Start PHP Server
echo Starting PHP Backend...
cd /d C:\xampp_new\htdocs\UiAttend-rfid-attendance-system
start cmd /k php -S localhost:8000

:: 🟢 3. Start Python RFID Bridge
echo Starting Python RFID Bridge...
start cmd /k python rfid_bridge.py

:: 🟢 4. Start React Frontend
echo Starting React Frontend...
cd /d C:\xampp_new\htdocs\UiAttend-rfid-attendance-system\frontend
start cmd /k npm run dev

:: 🟢 5. Open Browser
timeout /t 5 >nul
start http://localhost:3000

echo ================================
echo SYSTEM STARTED SUCCESSFULLY
echo ================================
pause