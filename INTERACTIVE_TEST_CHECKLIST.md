# FreeAgentSkills Interactive Testing Checklist

## Environment Setup
- [ ] PHP 8.0+ installed and in PATH
- [ ] Server running on http://localhost:8090
- [ ] Data files loaded (`data/skills.json`, `data/users.json`, etc.)
- [ ] Git initialized and tracked

## Test Scenarios

### 1. Homepage Rendering
- [ ] Page loads without errors
- [ ] Skills display in ranking order
- [ ] GitHub skills show with star/fork counts
- [ ] Local skills show with download/rating/likes
- [ ] Pagination works correctly
- [ ] No console errors

### 2. Language Switching
- [ ] English loads by default
- [ ] `?lang=zh` loads Chinese
- [ ] `?lang=ja` loads Japanese
- [ ] `?lang=ko` loads Korean
- [ ] Language persists across page navigation
- [ ] All UI elements translated

### 3. Skill Detail Pages
- [ ] Click skill card navigates to detail page
- [ ] Skill name, description, author display
- [ ] GitHub link works (for GitHub skills)
- [ ] Download count displays
- [ ] Rating displays (stars)
- [ ] Like count displays
- [ ] Category tags display
- [ ] File download link works

### 4. Search Functionality
- [ ] Search by skill name works
- [ ] Category filter works
- [ ] Tag filter works
- [ ] Combined filters work
- [ ] Results page correctly
- [ ] No results message shows

### 5. User Interactions (Logged In)
- [ ] Like button increments counter
- [ ] Favorite button adds to favorites
- [ ] Rating submission works (1-5 stars)
- [ ] Comment submission works
- [ ] All interactions persist after refresh

### 6. Authentication
#### GitHub OAuth
- [ ] Click "Login with GitHub" redirects correctly
- [ ] GitHub authorization page loads
- [ ] After authorization, user logged in
- [ ] User profile shows GitHub username
#### Google OAuth
- [ ] Click "Login with Google" redirects correctly
- [ ] Google authorization page loads
- [ ] After authorization, user logged in
- [ ] User profile shows Google email
#### Email/Password
- [ ] Registration form validates email format
- [ ] Registration form requires password
- [ ] Registration sends verification email (if configured)
- [ ] Login form validates credentials
- [ ] Failed login shows error message

### 7. Anonymous Access
- [ ] Homepage loads without login
- [ ] Can view skill details
- [ ] Can browse skills
- [ ] Cannot like/favorite without login (shows login prompt)
- [ ] Cannot comment without login (shows login prompt)

### 8. Responsive Design
#### Mobile (320px - 767px)
- [ ] Navigation menu is hamburger menu
- [ ] Skill cards stack vertically
- [ ] All buttons touch-friendly
- [ ] No horizontal scrolling
#### Tablet (768px - 1023px)
- [ ] Grid layout shows 2 columns
- [ ] All features accessible
- [ ] No horizontal scrolling
#### Desktop (1024px+)
- [ ] Grid layout shows 3-4 columns
- [ ] All features accessible
- [ ] Optimal spacing and layout

### 9. Security Validation
- [ ] XSS: Script tags in comments are escaped
- [ ] CSRF: Form submissions have valid tokens
- [ ] File upload: Only ZIP files accepted
- [ ] File upload: Size limit enforced
- [ ] Rate limiting: Excessive requests blocked
- [ ] SQL injection: No SQL errors in logs

### 10. API Endpoints
#### POST /api/comment.php
- [ ] Accepts valid comment data
- [ ] Returns success JSON response
- [ ] Returns error for invalid data
- [ ] Requires authentication
#### POST /api/user.php
- [ ] Accepts valid user data
- [ ] Updates user profile
- [ ] Returns success JSON response
- [ ] Returns error for invalid data

### 11. Admin Functions (if admin user)
- [ ] Can upload new skills
- [ ] Can moderate comments
- [ ] Can update skill metadata
- [ ] Can manage users

### 12. Performance
- [ ] Homepage loads in < 2 seconds
- [ ] Skill detail page loads in < 1 second
- [ ] Search results in < 500ms
- [ ] No memory leaks
- [ ] Database queries are optimized

## Critical Path Testing Order
1. Start server
2. Load homepage
3. Test language switching
4. Click a skill (detail page)
5. Search for something
6. Try to like/favorite (should prompt login)
7. Login with GitHub/Google
8. Like/favorite a skill
9. Submit a comment
10. Logout
11. Verify session cleared

## Known Issues to Check
- [ ] GitHub API rate limiting
- [ ] File permissions on `data/` directory
- [ ] Session timeout configuration
- [ ] Cache invalidation
- [ ] Long skill names truncate properly

## Test Data
- Test user email: `test@example.com`
- Test user password: `Test123!`
- Test comment: `This is a test comment`
- Test skill search: `claude`

## Environment Variables
Check `config.php`:
- `TEMPLATE_ENGINE`: `native` or `twig`
- `DEFAULT_LANGUAGE`: `en`
- `SUPPORTED_LANGUAGES`: `['en', 'zh', 'ja', 'ko']`
- `UPLOAD_MAX_SIZE`: `10485760` (10MB)
- `ALLOWED_FILE_TYPES`: `['zip']`
