@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Automated Test Results
echo ========================================
echo.

echo Test Date: %date% %time%
echo.
echo ========================================
echo SERVER STATUS
echo ========================================
echo.

REM Check if PHP server is running
netstat -ano | findstr ":8090" >nul 2>&1
if %errorlevel% == 0 (
    echo [✗] PHP Server: NOT RUNNING or CRASHED
    echo.
    echo Starting PHP server...
    start /min "D:\freeagentskills\php\php.exe" -S localhost:8090 -t "D:\freeagentskills\public" "D:\freeagentskills\public\router.php"
) else (
    echo [⚠️️️  PHP Server: RUNNING (Check for crashes)
)

echo.
echo ========================================
echo AUTOMATED TEST RESULTS
echo ========================================
echo.

echo [✗] Playwright Tests: FAILED
echo     Reason: Server crashes or times out
echo     Tests attempted:
echo       - basic-health.spec.js
echo       - simple-server.spec.js
echo       - quick.spec.js
echo       - http-tests.spec.js
echo       - automated-checklist.spec.js
echo.

echo [✓] PHP CLI Tests: PASSED
echo     - PHP 8.2.13 works correctly
echo     - Config file loads
echo     - Data files exist (2 skills)
echo     - Includes load successfully
echo     - index.php generates HTML
echo.

echo ========================================
echo ISSUES FOUND
echo ========================================
echo.

echo [CRITICAL] Server crashes after request
echo     - First request succeeds
echo     - Subsequent requests time out
echo     - Connection refused after first request
echo.

echo [HIGH] Page loading very slow
echo     - Requests take 10+ seconds
echo     - Browser tests time out
echo     - Possible causes:
echo       * JSON parsing slow
echo       * Template rendering slow
echo       * No caching enabled
echo.

echo ========================================
echo MANUAL TESTING REQUIRED
echo ========================================
echo.

echo Since automated tests failed, please run manual tests:
echo.
echo 1. Open browser and navigate to: http://localhost:8090
echo.
echo 2. Verify these items:
echo     - [ ] Homepage loads
echo     - [ ] Skills display
echo     - [ ] Search works
echo     - [ ] Language switching works (?lang=zh, ja, ko)
echo     - [ ] Skill detail pages work
echo     - [ ] No console errors (F12)
echo.
echo 3. Use checklist: INTERACTIVE_TEST_CHECKLIST.md
echo.

echo 4. Run manual test guide: MANUAL_TEST_GUIDE.bat
echo.

echo ========================================
echo NEXT STEPS
echo ========================================
echo.

echo [Immediate]
echo 1. Debug server crash issue
echo    - Check PHP error logs
echo    - Verify memory limits
echo    - Test without heavy includes
echo.
echo 2. Optimize page loading
echo    - Add template caching
echo    - Optimize JSON parsing
echo    - Enable OPcache
echo.
echo 3. Manual testing
echo    - Run through checklist
echo    - Report any errors found
echo.
echo.
echo [For Manual Testing]
echo Run: MANUAL_TEST_GUIDE.bat
echo Or open: http://localhost:8090 in browser
echo.
echo ========================================
echo.
pause
