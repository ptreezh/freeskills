<?php
// FreeAgentSkills.com - User Profile Page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/comment.php';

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

// Get user ID from URL (viewing another user's profile)
$userId = $_GET['id'] ?? $currentUser['id'];
$userId = htmlspecialchars($userId);

// Load user data
$usersFile = __DIR__ . '/../data/users.json';
$users = [];
if (file_exists($usersFile)) {
    $users = json_decode(file_get_contents($usersFile), true) ?? [];
}

// Find user
$user = null;
foreach ($users as $u) {
    if ($u['id'] === $userId) {
        $user = $u;
        break;
    }
}

if (!$user) {
    echo $templateEngine->render('layout.html.php', [
        'title' => t('profile.not_found'),
        'nav_active' => 'home',
        'content' => '<div class="container"><div class="error-message"><h3>' . t('profile.not_found') . '</h3><a href="' . url('index.php') . '" class="btn">' . t('navigation.home') . '</a></div></div>'
    ]);
    exit;
}

// Check if viewing own profile
$isOwnProfile = ($currentUser['id'] === $user['id']);

// Load user's skills
$skillsFile = __DIR__ . '/../data/skills.json';
$skills = [];
if (file_exists($skillsFile)) {
    $skills = json_decode(file_get_contents($skillsFile), true) ?? [];
}

$userSkills = array_filter($skills, function($skill) use ($userId) {
    return isset($skill['author_id']) && $skill['author_id'] === $userId;
});

// Calculate user stats
$totalDownloads = array_sum(array_column($userSkills, 'downloads') ?? [0]);
$totalLikes = array_sum(array_column($userSkills, 'likes') ?? [0]);
$averageRating = 0;
if (!empty($userSkills)) {
    $ratings = array_filter(array_column($userSkills, 'rating'));
    if (!empty($ratings)) {
        $averageRating = array_sum($ratings) / count($ratings);
    }
}

// Load comments data
$comment = new Comment();
$commentsFile = __DIR__ . '/../data/comments/index.json';
$comments = [];
if (file_exists($commentsFile)) {
    $comments = json_decode(file_get_contents($commentsFile), true) ?? [];
}

// Count user's comments
$userCommentCount = 0;
foreach ($comments as $skillComments) {
    foreach ($skillComments as $c) {
        if (isset($c['user_id']) && $c['user_id'] === $userId) {
            $userCommentCount++;
        }
    }
}

// Calculate points (simple point system)
$points = count($userSkills) * 100 + $totalDownloads + $totalLikes * 5 + $userCommentCount * 10;

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => $user['name'],
    'nav_active' => 'home',
    'content' => $templateEngine->render('profile.html.php', [
        'user' => $user,
        'is_own_profile' => $isOwnProfile,
        'current_user' => $currentUser,
        'skills' => array_values($userSkills),
        'total_downloads' => $totalDownloads,
        'total_likes' => $totalLikes,
        'average_rating' => $averageRating,
        'comment_count' => $userCommentCount,
        'points' => $points
    ])
]);
?>