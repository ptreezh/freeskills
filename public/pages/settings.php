<?php
// FreeAgentSkills.com - User Settings Page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../includes/auth.php';

// Initialize systems
global $i18n;
$i18n = new I18n();
$templateEngine = new TemplateEngine();
$auth = new Auth();

// Check authentication
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Get current user
$currentUser = $auth->getCurrentUser();

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_profile':
            $name = trim($_POST['name'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            $tags = isset($_POST['tags']) ? array_map('trim', explode(',', $_POST['tags'])) : [];
            $website = trim($_POST['website'] ?? '');
            $github = trim($_POST['github'] ?? '');
            $twitter = trim($_POST['twitter'] ?? '');
            $linkedin = trim($_POST['linkedin'] ?? '');
            $showEmail = isset($_POST['show_email']) ? true : false;
            $showProfile = isset($_POST['show_profile']) ? true : false;
            
            // Validate
            if (empty($name)) {
                $error = t('settings.error') . ': Name is required';
            } else {
                // Update user
                $result = $auth->updateUserProfile($currentUser['id'], [
                    'name' => $name,
                    'bio' => $bio,
                    'tags' => array_filter($tags),
                    'social' => [
                        'website' => $website,
                        'github' => $github,
                        'twitter' => $twitter,
                        'linkedin' => $linkedin
                    ],
                    'privacy' => [
                        'show_email' => $showEmail,
                        'show_profile' => $showProfile
                    ]
                ]);
                
                if ($result['success']) {
                    $success = t('settings.success');
                    $currentUser = $auth->getCurrentUser();
                } else {
                    $error = t('settings.error') . ': ' . $result['message'];
                }
            }
            break;
            
        case 'upload_avatar':
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $avatarFile = $_FILES['avatar'];
                
                // Validate file type
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($avatarFile['type'], $allowedTypes)) {
                    $error = 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.';
                } elseif ($avatarFile['size'] > 5 * 1024 * 1024) {
                    $error = 'File size too large. Maximum 5MB allowed.';
                } else {
                    // Create uploads directory if not exists
                    $uploadDir = __DIR__ . '/../uploads/avatars/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $extension = pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
                    $filename = $currentUser['id'] . '_' . time() . '.' . $extension;
                    $filepath = $uploadDir . $filename;
                    
                    // Move file
                    if (move_uploaded_file($avatarFile['tmp_name'], $filepath)) {
                        // Update user avatar
                        $avatarUrl = APP_URL . '/uploads/avatars/' . $filename;
                        $result = $auth->updateUserAvatar($currentUser['id'], $avatarUrl);
                        
                        if ($result['success']) {
                            $success = t('settings.success');
                            $currentUser = $auth->getCurrentUser();
                        } else {
                            $error = t('settings.error');
                        }
                    } else {
                        $error = 'Failed to upload file.';
                    }
                }
            } else {
                $error = 'No file uploaded.';
            }
            break;
            
        case 'remove_avatar':
            $result = $auth->removeUserAvatar($currentUser['id']);
            if ($result['success']) {
                $success = t('settings.success');
                $currentUser = $auth->getCurrentUser();
            } else {
                $error = t('settings.error');
            }
            break;
    }
}

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => t('settings.title'),
    'nav_active' => 'home',
    'flash' => $error ? ['type' => 'error', 'message' => $error] : ($success ? ['type' => 'success', 'message' => $success] : null),
    'content' => $templateEngine->render('settings.html.php', [
        'user' => $currentUser
    ])
]);
?>