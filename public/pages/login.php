<?php
// FreeAgentSkills.com - Login Page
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

$error = $_GET['error'] ?? '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $result = $auth->login($email, $password);
    
    if ($result['success']) {
        $_SESSION['user'] = $result['user'];
        header('Location: ' . APP_URL . '/dashboard');
        exit;
    } else {
        $error = $result['message'];
    }
}

// Get OAuth URLs
$githubAuthUrl = $auth->getGithubAuthUrl();
$microsoftAuthUrl = $auth->getMicrosoftAuthUrl();
$googleAuthUrl = $auth->getGoogleAuthUrl();
$wechatAuthUrl = $auth->getWeChatAuthUrl();
$larkAuthUrl = $auth->getLarkAuthUrl();

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => t('auth.login.title'),
    'nav_active' => 'login',
    'content' => $templateEngine->render('login.html.php', [
        'error' => $error,
        'github_auth_url' => $githubAuthUrl,
        'microsoft_auth_url' => $microsoftAuthUrl,
        'google_auth_url' => $googleAuthUrl,
        'wechat_auth_url' => $wechatAuthUrl,
        'lark_auth_url' => $larkAuthUrl
    ])
]);
?>