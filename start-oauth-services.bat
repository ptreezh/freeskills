@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - OAuth Test Service
echo ========================================
echo.

REM Start PHP main server
echo [1/2] Starting PHP server on port 8090...
start /min "" "D:\freeagentskills\php\php.exe" -S localhost:8090 -t "D:\freeagentskills\public" "D:\freeagentskills\public\router.php"

timeout /t 2 >nul 2>&1

REM Start PHP OAuth server on port 8091
echo [2/2] Starting OAuth test service on port 8091...
start /min "" "D:\freeagentskills\php\php.exe" -S localhost:8091 -t "D:\freeagentskills\public" -d "auto_prepend_file=public/api/mock-oauth.php"

echo.
echo ========================================
echo SERVICES STARTED
echo ========================================
echo.
echo [✓] Main Server: http://localhost:8090
echo [✓] OAuth Mock: http://localhost:8091/api/mock-oauth.php
echo.
echo OAuth Test Endpoints:
echo   - GitHub Mock: http://localhost:8091/api/mock-oauth.php/github
echo   - Google Mock: http://localhost:8091/api/mock-oauth.php/google
echo.
echo Test Callback URLs:
echo   - GitHub: http://localhost:8091/api/mock-oauth.php?oauth_mock=github_callback
echo   - Google: http://localhost:8091/api/mock-oauth.php?oauth_mock=google_callback
echo.
echo ========================================
echo Testing OAuth Service...
echo ========================================
echo.

REM Test GitHub OAuth
echo Testing GitHub OAuth...
curl -s http://localhost:8091/api/mock-oauth.php/github 2>&1
echo.
echo.

REM Test Google OAuth
echo Testing Google OAuth...
curl -s http://localhost:8091/api/mock-oauth.php/google 2>&1
echo.
echo.

echo ========================================
echo OAuth Service Status
echo ========================================
echo.
netstat -ano | findstr ":8090"
netstat -ano | findstr ":8091"

echo.
echo Services are ready for testing!
echo.
pause
