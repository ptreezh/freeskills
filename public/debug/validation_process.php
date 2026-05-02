<?php
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../config.php';

// Load i18n
require_once __DIR__ . '/../includes/i18n.php';
$lang = $_SESSION['lang'] ?? $config['default_language'];
$i18n = new I18n($lang);

// Template data
$data = [
    'page_title' => t('page.validation_process.title'),
    'skills_count' => 155,
    'rejected_count' => 1035
];

// Render template
renderTemplate('validation_process', $data);
?>
