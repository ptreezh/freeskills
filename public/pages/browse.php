<?php
// FreeAgentSkills.com - Browse Skills Page
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';
require_once __DIR__ . '/../includes/template_engine.php';
require_once __DIR__ . '/../includes/skill_ranking.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Initialize template engine
$templateEngine = new TemplateEngine();

// Get query parameters
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'rating';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 50; // Increased from 20 to 50

// Initialize skill ranking system
$skillRanking = new SkillRanking(14);

// Get all skills
function getAllSkills() {
    $dataDir = __DIR__ . '/../data/';
    $skills = [];

    // Load from main skills.json (includes all skills: local, GitHub, scientific, agent)
    $mainSkillsFile = $dataDir . 'skills.json';
    if (file_exists($mainSkillsFile)) {
        $mainData = json_decode(file_get_contents($mainSkillsFile), true);
        if (isset($mainData['data'])) {
            $skills = array_merge($skills, $mainData['data']);
        }
    }

    // Load from legacy skills_index.json
    $indexFile = $dataDir . 'skills_index.json';
    if (file_exists($indexFile)) {
        $indexData = json_decode(file_get_contents($indexFile), true);
        if (isset($indexData['skills'])) {
            $skills = array_merge($skills, $indexData['skills']);
        }
    }

    // Load GitHub skills (legacy)
    $githubSkillsFile = $dataDir . 'github_skills.json';
    if (file_exists($githubSkillsFile)) {
        $githubData = json_decode(file_get_contents($githubSkillsFile), true);
        if (isset($githubData['skills'])) {
            $skills = array_merge($skills, $githubData['skills']);
        }
    }

    // Load quality skills (legacy)
    $qualitySkillsFile = $dataDir . 'agentskills_quality.json';
    if (file_exists($qualitySkillsFile)) {
        $qualityData = json_decode(file_get_contents($qualitySkillsFile), true);
        if (isset($qualityData['skills'])) {
            $skills = array_merge($skills, $qualityData['skills']);
        }
    }

    // Remove duplicates by ID
    $uniqueSkills = [];
    $seenIds = [];
    foreach ($skills as $skill) {
        $id = $skill['id'] ?? null;
        if ($id && !isset($seenIds[$id])) {
            $seenIds[$id] = true;
            $uniqueSkills[] = $skill;
        }
    }

    return $uniqueSkills;
}

$allSkills = getAllSkills();

// Filter by category
if ($category) {
    $allSkills = array_filter($allSkills, function($skill) use ($category) {
        $categories = $skill['categories'] ?? [];
        return in_array($category, $categories);
    });
}

// Filter by search
if ($search) {
    $searchLower = strtolower($search);
    $allSkills = array_filter($allSkills, function($skill) use ($searchLower) {
        $name = strtolower($skill['name'] ?? '');
        $description = strtolower($skill['description'] ?? '');
        $tags = strtolower(implode(' ', $skill['tags'] ?? []));
        return strpos($name, $searchLower) !== false ||
               strpos($description, $searchLower) !== false ||
               strpos($tags, $searchLower) !== false;
    });
}

// Sort skills
switch ($sort) {
    case 'downloads':
        usort($allSkills, function($a, $b) {
            return ($b['downloads'] ?? 0) - ($a['downloads'] ?? 0);
        });
        break;
    case 'newest':
        usort($allSkills, function($a, $b) {
            return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
        });
        break;
    case 'name':
        usort($allSkills, function($a, $b) {
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        });
        break;
    case 'rating':
    default:
        // Use ranking score if available
        usort($allSkills, function($a, $b) use ($skillRanking) {
            $scoreA = $skillRanking->calculateRankingScore($a);
            $scoreB = $skillRanking->calculateRankingScore($b);
            return $scoreB - $scoreA;
        });
        break;
}

// Pagination
$totalSkills = count($allSkills);
$totalPages = ceil($totalSkills / $perPage);
$offset = ($page - 1) * $perPage;
$displayedSkills = array_slice($allSkills, $offset, $perPage);

// Get all unique categories
$allCategories = [];
foreach (getAllSkills() as $skill) {
    $categories = $skill['categories'] ?? [];
    foreach ($categories as $cat) {
        if (!isset($allCategories[$cat])) {
            $allCategories[$cat] = 0;
        }
        $allCategories[$cat]++;
    }
}
arsort($allCategories);

// Render template
echo $templateEngine->render('layout.html.php', [
    'title' => t('browse.title'),
    'description' => t('browse.title'),
    'nav_active' => 'browse',
    'content' => $templateEngine->render('browse.html.php', [
        'skills' => $displayedSkills,
        'total_count' => $totalSkills,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'current_category' => $category,
        'current_sort' => $sort,
        'current_search' => $search,
        'categories' => $allCategories
    ])
]);
?>
