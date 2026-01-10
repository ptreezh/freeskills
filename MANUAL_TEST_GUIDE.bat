@echo off
setlocal enabledelayedexpansion

echo ========================================
echo FreeAgentSkills - Manual Test Guide
echo ========================================
echo.
echo Server: http://localhost:8090
echo.
echo Automated tests are timing out due to slow page loading.
echo Please run manual tests using this guide.
echo.

echo [1] Open browser and navigate to: http://localhost:8090
echo.
pause

echo.
echo [2] Check Homepage:
echo     - Page loads without errors
echo     - Skills display in cards
echo     - No console errors (F12)
echo.
pause

echo.
echo [3] Test Search:
echo     - Type "claude" in search box
echo     - Press Enter
echo     - Check results appear
echo.
pause

echo.
echo [4] Test Language Switching:
echo     - Add ?lang=zh to URL (e.g., http://localhost:8090/?lang=zh)
echo     - Check Chinese text displays
echo     - Try ?lang=ja (Japanese)
echo     - Try ?lang=ko (Korean)
echo.
pause

echo.
echo [5] Test Skill Details:
echo     - Click on any skill card
echo     - Check name, description, author display
echo     - Check rating, likes, download count
echo.
pause

echo.
echo [6] Test Anonymous Access:
echo     - Try to like a skill (should prompt login)
echo     - Try to comment (should prompt login)
echo     - Refresh page (should still be anonymous)
echo.
pause

echo.
echo [7] Test Responsive Design:
echo     - Resize browser to mobile size (375px)
echo     - Check hamburger menu appears
echo     - Resize to tablet (768px)
echo     - Resize to desktop (1200px)
echo.
pause

echo.
echo [8] Check Console (F12):
echo     - Open Developer Tools (F12)
echo     - Go to Console tab
echo     - Check for red errors
echo     - Note any warnings
echo.
pause

echo.
echo ========================================
echo Test Summary
echo ========================================
echo.
echo Please record your results:
echo.
echo [ ] Homepage loads correctly
echo [ ] Search works
echo [ ] Language switching works
echo [ ] Skill details display
echo [ ] Anonymous access works
echo [ ] No console errors
echo [ ] Responsive design works
echo.
echo.
echo Report any issues to:
echo - Check PHP logs: logs/php_errors.log
echo - Check server output: server.log
echo.
pause
