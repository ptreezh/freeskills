<?php
// FreeAgentSkills.com - Main Entry Point
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../includes/skill_ranking.php';
require_once __DIR__ . '/../includes/personalization_integration.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Initialize template engine
$templateEngine = new TemplateEngine();

// Initialize skill ranking system
$skillRanking = new SkillRanking(14); // 14 days priority period

// Initialize personalization integration
$personalizationIntegration = new PersonalizationIntegration();

// Get user ID (from session or cookie)
$userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? null;

if (!$userId) {
    // Generate an anonymous session ID if none exists
    $userId = $_COOKIE['session_id'] ?? uniqid('anon_', true);
    setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
}

// Get featured skills with ranking
function getFeaturedSkills() {
    $ranking = new SkillRanking(14);
    return $ranking->getRankedSkills(20); // Get top 20 ranked skills
}

// Get new skills with priority ranking
function getNewSkills() {
    $ranking = new SkillRanking(14);
    return $ranking->getNewSkills(20); // Get top 20 new skills
}

// Get scientific skills (new category section)
function getScientificSkills() {
    $dataDir = __DIR__ . '/../data/';
    $skillsFile = $dataDir . 'skills.json';
    if (!file_exists($skillsFile)) {
        return [];
    }

    $skillsData = json_decode(file_get_contents($skillsFile), true);
    $allSkills = $skillsData['data'] ?? [];

    // Filter scientific skills
    $scientificSkills = array_filter($allSkills, function($skill) {
        $category = $skill['category'] ?? '';
        return in_array($category, ['scientific', 'bioinformatics', 'medical', 'cheminformatics']);
    });

    // Return first 20
    return array_slice($scientificSkills, 0, 20);
}

$featuredSkills = getFeaturedSkills();
$newSkills = getNewSkills();
$scientificSkills = getScientificSkills();

// Get personalized recommendations if user has interacted with skills
$personalizedSkills = [];
if ($userId) {
    $personalizedData = $personalizationIntegration->integrateWithHomepage($userId);
    $personalizedSkills = $personalizedData['personalized_skills'] ?? [];
}

// Render template
echo $templateEngine->render('layouts/layout.html.php', [
    'title' => t('app.name'),
    'description' => t('app.description'),
    'nav_active' => 'home',
    'content' => $templateEngine->render('pages/index.html.php', [
        'featured_skills' => $featuredSkills,
        'new_skills' => $newSkills,
        'scientific_skills' => $scientificSkills,
        'personalized_skills' => $personalizedSkills,
        'user_id' => $userId
    ])
]);
?>