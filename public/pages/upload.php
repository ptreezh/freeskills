<?php
// FreeAgentSkills.com - Upload Skill Page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Initialize template engine
$templateEngine = new TemplateEngine();

// Check if user is logged in
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    $_SESSION['flash'] = [
        'type' => 'warning',
        'message' => 'Please login to upload skills'
    ];
    header('Location: ' . url('login.php'));
    exit;
}

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => t('upload.title'),
    'description' => t('upload.title'),
    'nav_active' => 'upload',
    'content' => $templateEngine->render('upload.html.php', [])
]);
?>
