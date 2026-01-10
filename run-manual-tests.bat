@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Manual Test Runner
echo ========================================
echo.
echo Test Time: %date% %time%
echo.
set /a PASSED=0
set /a FAILED=0
set /a SKIPPED=0

echo ========================================
echo PRE-TEST CHECKS
echo ========================================
echo.

REM Check servers
netstat -ano | findstr ":8090" >nul 2>&1
if %errorlevel% == 0 (
    echo [✓] Main Server: RUNNING
) else (
    echo [✗] Main Server: NOT RUNNING - Starting now...
    start /min "" "D:\freeagentskills\php\php.exe" -S localhost:8090 -t "D:\freeagentskills\public" "D:\freeagentskills\public\router.php"
    timeout /t 3 >nul 2>&1
)

REM Create results directory
if not exist "test-results" mkdir "test-results"

echo.
echo ========================================
echo TEST EXECUTION
echo ========================================
echo.

REM TEST 1: Homepage loads
echo [1/10] Testing Homepage Load...
set TEST_START=%time%
curl -m 30 -o test-results\homepage-test.html http://localhost:8090/ 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Homepage loads
    type test-results\homepage-test.html | findstr "FreeAgentSkills" >nul 2>&1
    if %errorlevel% == 0 (
        echo     - Content verified
    )
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Homepage load timeout
)

REM TEST 2: Chinese language
echo [2/10] Testing Chinese Language...
curl -m 30 -o test-results\chinese-test.html http://localhost:8090/?lang=zh 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Chinese page loads
    type test-results\chinese-test.html | findstr "技能" >nul 2>&1
    if %errorlevel% == 0 (
        echo     - Chinese content found
    )
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Chinese page timeout
)

REM TEST 3: Japanese language
echo [3/10] Testing Japanese Language...
curl -m 30 -o test-results\apanese-test.html http://localhost:8090/?lang=ja 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Japanese page loads
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Japanese page timeout
)

REM TEST 4: Search functionality
echo [4/10] Testing Search...
set SEARCH_URL=http://localhost:8090/?q=claude
curl -m 30 -o test-results\search-test.html "%SEARCH_URL%" 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Search page loads
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Search timeout
)

REM TEST 5: PHP health check
echo [5/10] Testing PHP Health...
"D:\freeagentskills\php\php.exe" -r error_reporting=E_ALL "D:\freeagentskills\health_check.php" 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: PHP health check
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: PHP health check
)

REM TEST 6: Skills file exists
echo [6/10] Testing Skills Data...
if exist "D:\freeagentskills\data\skills.json" (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Skills data file exists
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Skills data missing
)

REM TEST 7: Templates exist
echo [7/10] Testing Templates...
if exist "D:\freeagentskills\templates" (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Templates directory exists
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Templates missing
)

REM TEST 8: Config exists
echo [8/10] Testing Config...
if exist "D:\freeagentskills\config.php" (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Config file exists
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Config missing
)

REM TEST 9: Playwright installed
echo [9/10] Testing Playwright...
npx playwright --version >nul 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Playwright installed
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Playwright not found
)

REM TEST 10: Git status
echo [10/10] Testing Git...
git status >nul 2>&1
if %errorlevel% == 0 (
    set /a PASSED=%PASSED%+1
    echo [✓] PASSED: Git working
) else (
    set /a FAILED=%FAILED%+1
    echo [✗] FAILED: Git not available
)

echo.
echo ========================================
echo TEST RESULTS SUMMARY
echo ========================================
echo.

echo Total Tests: 10
echo Passed: %PASSED%
echo Failed: %FAILED%

if %FAILED% == 0 (
    echo.
    echo ========================================
    echo ✓✓✓ ALL TESTS PASSED ✓✓✓
    echo ========================================
) else (
    echo.
    echo ========================================
    echo ✗✗✗ %FAILED% TEST(S) FAILED ✗✗✗
    echo ========================================
    echo.
    echo Review test files in test-results\
)

echo.
echo Test Duration: %TEST_START% to %time%
echo.
echo Test files saved to test-results\
echo.
pause
