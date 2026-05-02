<?php
// FreeAgentSkills.com - Skill Details Page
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
$comment = new Comment();

// Get skill ID
$skillId = $_GET['id'] ?? '';

if (empty($skillId)) {
    header('Location: index.php');
    exit;
}

// Load skill data from multiple sources
function loadSkillById($skillId) {
    $dataDir = __DIR__ . '/../data/';
    $allSkills = [];

    // Load from skills_index.json (contains both local and GitHub skills)
    $indexFile = $dataDir . 'skills_index.json';
    if (file_exists($indexFile)) {
        $data = json_decode(file_get_contents($indexFile), true);
        $allSkills = array_merge($allSkills, $data['skills'] ?? []);
    }

    // Load from skills.json
    $skillsFile = $dataDir . 'skills.json';
    if (file_exists($skillsFile)) {
        $data = json_decode(file_get_contents($skillsFile), true);
        $allSkills = array_merge($allSkills, $data ?? []);
    }

    // Load from github_skills.json
    $githubFile = $dataDir . 'github_skills.json';
    if (file_exists($githubFile)) {
        $data = json_decode(file_get_contents($githubFile), true);
        $allSkills = array_merge($allSkills, $data['skills'] ?? []);
    }

    // Load from agentskills_quality.json
    $qualityFile = $dataDir . 'agentskills_quality.json';
    if (file_exists($qualityFile)) {
        $data = json_decode(file_get_contents($qualityFile), true);
        $allSkills = array_merge($allSkills, $data['skills'] ?? []);
    }

    // Find skill by ID
    foreach ($allSkills as $skill) {
        if (($skill['id'] ?? '') === $skillId) {
            return $skill;
        }
    }

    return null;
}

$skill = loadSkillById($skillId);

if (!$skill) {
    echo $templateEngine->render('layouts/layout.html.php', [
        'title' => t('skill.not_found'),
        'nav_active' => 'browse',
        'content' => '<div class="container"><div class="error-message"><h3>' . t('skill.not_found') . '</h3><p>' . t('skill.not_found_message') . '</p><a href="' . url('browse.php') . '" class="btn">' . t('skill.back_to_list') . '</a></div></div>'
    ]);
    exit;
}

// Get comments
$commentResult = $comment->getComments($skillId, 20, 0);
$comments = $commentResult['comments'] ?? [];
$commentCount = $commentResult['total'] ?? 0;

// Get current user
$currentUser = $auth->getCurrentUser();
$isLoggedIn = $auth->isLoggedIn();

// Render template
echo $templateEngine->render('layouts/layout.html.php', [
    'title' => $skill['name'],
    'nav_active' => 'browse',
    'content' => $templateEngine->render('pages/skill_details.html.php', [
        'skill' => $skill,
        'comments' => $comments,
        'comment_count' => $commentCount,
        'current_user' => $currentUser,
        'is_logged_in' => $isLoggedIn
    ])
]);
?>