<?php
// FreeAgentSkills.com - Register Page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../includes/auth.php';

session_start();

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Initialize template engine
$templateEngine = new TemplateEngine();

// Initialize auth
$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard');
    exit;
}

$error = '';
$success = '';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate passwords match
    if ($password !== $confirmPassword) {
        $error = t('auth.register.password_mismatch');
    } else {
        $result = $auth->register($email, $password, $name);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Get OAuth URLs
$githubAuthUrl = $auth->getGithubAuthUrl();
$googleAuthUrl = $auth->getGoogleAuthUrl();

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => t('auth.register.title'),
    'nav_active' => 'register',
    'content' => $templateEngine->render('register.html.php', [
        'error' => $error,
        'success' => $success,
        'github_auth_url' => $githubAuthUrl,
        'google_auth_url' => $googleAuthUrl
    ])
]);
?>