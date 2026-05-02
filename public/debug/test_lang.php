<?php
// Simple language test page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';

session_start();

// Handle language change
if (isset($_GET['lang'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Initialize i18n
global $i18n;
$i18n = new I18n();

$currentLang = $i18n->getLanguage();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Language Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .lang-box { border: 1px solid #ccc; padding: 20px; margin: 10px 0; }
        select { padding: 10px; font-size: 16px; }
    </style>
</head>
<body>
    <h1>Language Switch Test</h1>

    <div class="lang-box">
        <p><strong>Current Language:</strong> <?php echo $currentLang; ?></p>
        <p><strong>Switch Language:</strong></p>
        <select onchange="window.location.href='?lang='+this.value">
            <option value="">Select Language...</option>
            <option value="en" <?php echo $currentLang === 'en' ? 'selected' : ''; ?>>English</option>
            <option value="zh" <?php echo $currentLang === 'zh' ? 'selected' : ''; ?>>中文</option>
            <option value="ja" <?php echo $currentLang === 'ja' ? 'selected' : ''; ?>>日本語</option>
            <option value="ko" <?php echo $currentLang === 'ko' ? 'selected' : ''; ?>>한국어</option>
        </select>
    </div>

    <div class="lang-box">
        <h2>Trust Badge Translations Test</h2>

        <h3>Title:</h3>
        <p><strong><?php echo $currentLang; ?>:</strong> <?php echo htmlspecialchars(t('home.trust_badge.title')); ?></p>

        <hr>

        <h3>Subtitle:</h3>
        <p><strong><?php echo $currentLang; ?>:</strong> <?php echo htmlspecialchars(t('home.trust_badge.subtitle')); ?></p>

        <hr>

        <h3>Security Title:</h3>
        <p><strong><?php echo $currentLang; ?>:</strong> <?php echo htmlspecialchars(t('home.trust_badge.security.title')); ?></p>

        <hr>

        <h3>Security Checks (Array):</h3>
        <?php $checks = t('home.trust_badge.security.checks'); ?>
        <?php if (is_array($checks)): ?>
            <ul>
                <?php foreach ($checks as $check): ?>
                    <li><?php echo htmlspecialchars($check); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: red;">ERROR: Expected array but got: <?php echo var_export($checks, true); ?></p>
        <?php endif; ?>

        <hr>

        <h3>Quality Metrics (Array):</h3>
        <?php $metrics = t('home.trust_badge.quality.metrics'); ?>
        <?php if (is_array($metrics)): ?>
            <ul>
                <?php foreach ($metrics as $metric): ?>
                    <li><?php echo htmlspecialchars($metric); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p style="color: red;">ERROR: Expected array but got: <?php echo var_export($metrics, true); ?></p>
        <?php endif; ?>
    </div>

    <div class="lang-box">
        <h3>Debug Info</h3>
        <pre>
Session Language: <?php echo var_export($_SESSION['language'] ?? 'not set'); ?>
Detected Language: <?php echo $currentLang; ?>
Translation File: <?php echo __DIR__ . '/../locales/' . $currentLang . '/messages.json'; ?>
File Exists: <?php echo file_exists(__DIR__ . '/../locales/' . $currentLang . '/messages.json') ? 'YES' : 'NO'; ?>
        </pre>
    </div>

    <p><a href="index.php">← Back to Homepage</a></p>
</body>
</html>
