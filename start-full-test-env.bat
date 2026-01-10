@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Full Test Environment
echo ========================================
echo.
echo Starting all services for complete testing...
echo.

set START_TIME=%time%

REM Kill any existing PHP servers
echo Cleaning up existing servers...
taskkill /F /IM php.exe >nul 2>&1
timeout /t 1 >nul 2>&1

REM Start PHP main server on port 8090
echo [1/3] Starting main server on port 8090...
start /min "D:\freeagentskills\php\php.exe" -S localhost:8090 -t "D:\freeagentskills\public" "D:\freeagentskills\public\router.php"

timeout /t 3 >nul 2>&1

REM Start OAuth mock service on port 8091
echo [2/3] Starting OAuth mock service on port 8091...
start /min "" "D:\freeagentskills\php\php.exe" -S localhost:8091 -t "D:\freeagentskills\public"

timeout /t 2 >nul 2>&1

REM Verify servers are running
echo [3/3] Verifying servers...
netstat -ano | findstr ":8090" >nul 2>&1
if %errorlevel% == 0 (
    echo   [✓] Main Server: RUNNING (http://localhost:8090)
) else (
    echo   [✗] Main Server: NOT RUNNING
)

netstat -ano | findstr ":8091" >nul 2>&1
if %errorlevel% == 0 (
    echo   [✓] OAuth Service: RUNNING (http://localhost:8091)
) else (
    echo   [✗] OAuth Service: NOT RUNNING
)

echo.
echo ========================================
echo ENVIRONMENT READY
echo ========================================
echo.

echo Services:
echo   - Main: http://localhost:8090
echo   - OAuth: http://localhost:8091
echo.

echo Running automated tests...
echo.

cd /d "D:\freeagentskills"

REM Run Playwright tests
npx playwright test tests/complete-suite.spec.js --project=chromium --reporter=list --reporter=html --timeout=90000 2>&1 | tee test-results\full-test-output.txt

echo.
echo ========================================
echo TEST COMPLETED
echo ========================================
echo.

if %errorlevel% == 0 (
    echo [✓] Tests: PASSED
) else (
    echo [✗] Tests: FAILED
)

echo.
echo Test Duration: %START_TIME% to %time%
echo.
echo View detailed results:
echo   - HTML Report: test-results\index.html
echo   - Screenshots: test-results\*.png
echo   - Output Log: test-results\full-test-output.txt
echo.
echo Test the application manually:
echo   http://localhost:8090
echo.
pause
