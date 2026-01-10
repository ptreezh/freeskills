@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Complete Test Suite
echo ========================================
echo.
echo Running comprehensive Playwright tests covering:
echo - Homepage Rendering
echo - Language Switching
echo - Skill Detail Pages
echo - Search Functionality
echo - Anonymous Access
echo - Responsive Design
echo - Performance Tests
echo - Security Tests
echo.

set START_TIME=%time%
set /a TEST_COUNT=0
set /a PASS_COUNT=0
set /a FAIL_COUNT=0

echo ========================================
echo PRE-TEST CHECKS
echo ========================================
echo.

REM Check PHP server
netstat -ano | findstr ":8090" >nul 2>&1
if %errorlevel% == 0 (
    echo [✓] PHP Server: RUNNING
) else (
    echo [✗] PHP Server: NOT RUNNING
    echo Starting PHP server...
    start /min "" "D:\freeagentskills\php\php.exe" -S localhost:8090 -t "D:\freeagentskills\public" "D:\freeagentskills\public\router.php"
    timeout /t 3 >nul 2>&1
)

REM Check PHP version
"D:\freeagentskills\php\php.exe" --version >nul 2>&1
if %errorlevel% == 0 (
    echo [✓] PHP: INSTALLED
) else (
    echo [✗] PHP: NOT FOUND
)

REM Check Node.js
node --version >nul 2>&1
if %errorlevel% == 0 (
    echo [✓] Node.js: INSTALLED
) else (
    echo [✗] Node.js: NOT FOUND
)

echo.
echo ========================================
echo RUNNING TESTS
echo ========================================
echo.

REM Change to project directory
cd /d "D:\freeagentskills"

REM Run Playwright tests with Chromium
echo [1/2] Running Chromium tests...
npx playwright test tests/complete-suite.spec.js --project=chromium --reporter=html --reporter=json --reporter=list 2>&1 | findstr /I "passed\|failed\|running\|slow" > "test-results\chromium-output.txt"
if %errorlevel% == 0 (
    set /a PASS_COUNT=%PASS_COUNT%+1
    echo [✓] Chromium Tests: PASSED
) else (
    set /a FAIL_COUNT=%FAIL_COUNT%+1
    echo [✗] Chromium Tests: FAILED
)

set /a TEST_COUNT=%TEST_COUNT%+1

echo.
echo ========================================
echo TEST SUMMARY
echo ========================================
echo.

echo Total Tests Run: %TEST_COUNT%
echo Passed: %PASS_COUNT%
echo Failed: %FAIL_COUNT%

if %FAIL_COUNT% == 0 (
    echo.
    echo ========================================
    echo ✓✓✓ ALL TESTS PASSED ✓✓✓
    echo ========================================
    echo.
    echo Detailed HTML Report:
    echo test-results\index.html
) else (
    echo.
    echo ========================================
    echo ✗✗✗ SOME TESTS FAILED ✗✗✗
    echo ========================================
    echo.
    echo View detailed results:
    echo test-results\index.html
    echo.
    echo Review screenshots:
    echo test-results\failure-*.png
)

echo.
echo Test Duration: %START_TIME% to %time%
echo.
echo Screenshots saved to: test-results\
echo.
pause
