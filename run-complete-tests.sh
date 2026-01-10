#!/bin/bash

echo "========================================"
echo "FreeAgentSkills - Complete Test Suite"
echo "========================================"
echo
echo "Running comprehensive Playwright tests covering:"
echo "- Homepage Rendering"
echo "- Language Switching"
echo "- Skill Detail Pages"
echo "- Search Functionality"
echo "- Anonymous Access"
echo "- Responsive Design"
echo "- Performance Tests"
echo "- Security Tests"
echo

START_TIME=$(date)
TEST_COUNT=0
PASS_COUNT=0
FAIL_COUNT=0

echo "========================================"
echo "PRE-TEST CHECKS"
echo "========================================"
echo

# Check PHP server
if netstat -ano 2>/dev/null | grep ":8090" > /dev/null 2>&1 || netstat -an 2>/dev/null | grep ":8090" > /dev/null 2>&1; then
    echo "[✓] PHP Server: RUNNING"
else
    echo "[✗] PHP Server: NOT RUNNING"
    echo "Starting PHP server..."
    php/php/php.exe -S localhost:8090 -t public public/router.php > test-results/server.log 2>&1 &
    sleep 3
fi

# Check PHP version
if php/php/php.exe --version > /dev/null 2>&1; then
    echo "[✓] PHP: INSTALLED"
else
    echo "[✗] PHP: NOT FOUND"
fi

# Check Node.js
if command -v node > /dev/null 2>&1; then
    echo "[✓] Node.js: INSTALLED"
else
    echo "[✗] Node.js: NOT FOUND"
fi

echo
echo "========================================"
echo "RUNNING TESTS"
echo "========================================"
echo

# Change to project directory
cd "$(dirname "$0")" 2>/dev/null || cd /d/freeagentskills

# Run Playwright tests with Chromium
echo "[1/2] Running Chromium tests..."
npx playwright test tests/complete-suite.spec.js --project=chromium --reporter=html --reporter=json --reporter=list 2>&1 | grep -iE "passed|failed|running|slow" > test-results/chromium-output.txt

if [ ${PIPESTATUS[0]} -eq 0 ]; then
    PASS_COUNT=$((PASS_COUNT + 1))
    echo "[✓] Chromium Tests: PASSED"
else
    FAIL_COUNT=$((FAIL_COUNT + 1))
    echo "[✗] Chromium Tests: FAILED"
fi

TEST_COUNT=$((TEST_COUNT + 1))

echo
echo "========================================"
echo "TEST SUMMARY"
echo "========================================"
echo

echo "Total Tests Run: $TEST_COUNT"
echo "Passed: $PASS_COUNT"
echo "Failed: $FAIL_COUNT"

if [ $FAIL_COUNT -eq 0 ]; then
    echo
    echo "========================================"
    echo "✓✓✓ ALL TESTS PASSED ✓✓✓"
    echo "========================================"
    echo
    echo "Detailed HTML Report:"
    echo "test-results/index.html"
else
    echo
    echo "========================================"
    echo "✗✗✗ SOME TESTS FAILED ✗✗✗"
    echo "========================================"
    echo
    echo "View detailed results:"
    echo "test-results/index.html"
    echo
    echo "Review screenshots:"
    echo "test-results/failure-*.png"
fi

echo
echo "Test Duration: $START_TIME to $(date)"
echo
echo "Screenshots saved to: test-results/"
echo
