@echo off
echo FreeAgentSkills - Interactive Testing Plan
echo ========================================
echo.
echo Setup Instructions:
echo 1. Install PHP 8.0+ from https://windows.php.net/download/
echo 2. Add PHP to PATH
echo 3. Or use Docker: docker-compose up -d
echo.
echo Testing Scenarios:
echo.
echo [1] Homepage Rendering
echo     - Load http://localhost:8090
echo     - Verify skills display correctly
echo     - Check ranking scores
echo     - Verify GitHub skills show
echo.
echo [2] Language Switching
echo     - Test ?lang=en, ?lang=zh, ?lang=ja, ?lang=ko
echo     - Verify all translations load
echo     - Check language persists in session
echo.
echo [3] Skill Detail Pages
echo     - Click on a skill
echo     - Verify skill details display
echo     - Check download count, rating, likes
echo     - Test GitHub links work
echo.
echo [4] Search Functionality
echo     - Search for skills by name
echo     - Filter by category
echo     - Filter by tags
echo     - Verify results accuracy
echo.
echo [5] User Interactions
echo     - Test like functionality
echo     - Test favorite functionality
echo     - Test rating (1-5 stars)
echo     - Test comment submission
echo.
echo [6] Authentication (OAuth)
echo     - Test GitHub OAuth login
echo     - Test Google OAuth login
echo     - Test email/password registration
echo     - Verify session persists
echo.
echo [7] Anonymous Access
echo     - Browse without login
echo     - View skill details
echo     - Test basic functionality
echo.
echo [8] Responsive Design
echo     - Test on mobile viewport
echo     - Test on tablet viewport
echo     - Test on desktop viewport
echo.
echo [9] Security Validation
echo     - Test XSS prevention
echo     - Test CSRF protection
echo     - Test file upload validation
echo     - Test rate limiting
echo.
echo [10] API Endpoints
echo     - Test POST /api/comment.php
echo     - Test POST /api/user.php
echo     - Verify JSON responses
echo     - Check error handling
echo.
echo ========================================
echo.
pause
