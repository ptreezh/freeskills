<?php
// FreeAgentSkills.com - Search Page (Simplified)
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Get search query
$query = $_GET['q'] ?? $_POST['q'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;

// Initialize variables
$results = [];
$total_count = 0;
$total_pages = 0;

// Perform search if query exists
if (!empty($query)) {
    // Try skills_index.json first (has more data)
    $skillsFile = __DIR__ . '/../data/skills_index.json';
    $allSkills = [];

    if (file_exists($skillsFile)) {
        $content = file_get_contents($skillsFile);
        $skillsData = json_decode($content, true);
        $allSkills = $skillsData['skills'] ?? [];
    }

    // Fallback to skills.json if skills_index.json is empty
    if (empty($allSkills)) {
        $skillsFile = __DIR__ . '/../data/skills.json';
        if (file_exists($skillsFile)) {
            $skillsData = json_decode(file_get_contents($skillsFile), true);
            $allSkills = $skillsData['skills'] ?? [];
        }
    }

    $queryLower = strtolower($query);
    $matchedSkills = [];

    foreach ($allSkills as $skill) {
        $match = false;
        $relevanceScore = 0;

        $nameLower = strtolower($skill['name'] ?? '');
        if (strpos($nameLower, $queryLower) !== false) {
            $match = true;
            $relevanceScore += 10;
        }

        $descLower = strtolower($skill['description'] ?? '');
        if (strpos($descLower, $queryLower) !== false) {
            $match = true;
            $relevanceScore += 5;
        }

        // Check tags
        if (is_array($skill['tags'] ?? [])) {
            foreach ($skill['tags'] as $tag) {
                if (strpos(strtolower($tag), $queryLower) !== false) {
                    $match = true;
                    $relevanceScore += 3;
                    break;
                }
            }
        }

        // Check categories
        if (is_array($skill['categories'] ?? [])) {
            foreach ($skill['categories'] as $category) {
                if (strpos(strtolower($category), $queryLower) !== false) {
                    $match = true;
                    $relevanceScore += 2;
                    break;
                }
            }
        }

        // Check topics (for GitHub skills)
        if (is_array($skill['topics'] ?? [])) {
            foreach ($skill['topics'] as $topic) {
                if (strpos(strtolower($topic), $queryLower) !== false) {
                    $match = true;
                    $relevanceScore += 2;
                    break;
                }
            }
        }

        if ($match) {
            $skill['relevance_score'] = $relevanceScore;
            $matchedSkills[] = $skill;
        }
    }

    usort($matchedSkills, function($a, $b) {
        return ($b['relevance_score'] ?? 0) <=> ($a['relevance_score'] ?? 0);
    });

    $total_count = count($matchedSkills);
    $total_pages = max(1, ceil($total_count / $limit));
    $offset = ($page - 1) * $limit;
    $results = array_slice($matchedSkills, $offset, $limit);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $i18n->getLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('search.title'); ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <a href="/" class="nav-logo">FreeAgentSkills</a>
                <ul class="nav-menu">
                    <li class="nav-item"><a href="/" class="nav-link">Home</a></li>
                    <li class="nav-item"><a href="/browse.php" class="nav-link">Browse</a></li>
                    <li class="nav-item"><a href="/search.php" class="nav-link active">Search</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="container">
        <h1><?php echo t('search.title'); ?></h1>

        <form method="GET" class="search-form">
            <input type="search" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="<?php echo t('search.placeholder'); ?>">
            <button type="submit">Search</button>
        </form>

        <?php if ($query): ?>
            <div class="results-info">
                <p>找到 <?php echo $total_count; ?> 个结果 "<?php echo htmlspecialchars($query); ?>"</p>
            </div>

            <?php if (!empty($results)): ?>
                <div class="skills-grid">
                    <?php foreach ($results as $skill): ?>
                        <div class="skill-card">
                            <h3><?php echo htmlspecialchars($skill['name']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($skill['description'] ?? '', 0, 150)); ?>...</p>
                            <div class="skill-meta">
                                <span>⭐ <?php echo number_format($skill['rating'] ?? 0, 1); ?></span>
                                <span>👤 <?php echo htmlspecialchars($skill['author'] ?? ''); ?></span>
                            </div>
                            <a href="/skill.php?id=<?php echo urlencode($skill['id'] ?? ''); ?>" class="btn">View Details</a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page - 1; ?>">Previous</a>
                        <?php endif; ?>
                        <span>Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                        <?php if ($page < $total_pages): ?>
                            <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page + 1; ?>">Next</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="no-results">未找到匹配的结果</p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
