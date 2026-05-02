<?php
// FreeAgentSkills.com - Skill Ranking System with Priority for New Skills

// 引入热榜算法
require_once __DIR__ . '/hot_ranking.php';

class SkillRanking {
    private $indexPath;
    private $priorityPeriod; // Priority period in days (default: 14 days)
    
    public function __construct($priorityPeriod = 14) {
        $this->indexPath = __DIR__ . '/../data/skills_index.json';
        $this->priorityPeriod = $priorityPeriod;
    }
    
    /**
     * Calculate ranking score for a skill
     * New skills get priority for first 14 days
     * Also handles GitHub skills with different metrics
     */
    public function calculateRankingScore($skill) {
        $baseScore = 0;

        // Check if this is a GitHub skill
        $isGithubSkill = isset($skill['is_github_skill']) && $skill['is_github_skill'];

        if ($isGithubSkill) {
            // For GitHub skills, use stars and other metrics
            // 1. Star score (40% weight)
            $stars = $skill['stars'] ?? 0;
            $starScore = min($stars / 1000, 1) * 40; // Normalize based on stars

            // 2. Fork score (20% weight)
            $forks = $skill['forks'] ?? 0;
            $forkScore = min($forks / 100, 1) * 20; // Normalize based on forks

            // 3. Activity score based on last update (20% weight)
            $lastUpdate = strtotime($skill['updated_at'] ?? '');
            $currentTime = time();
            $daysSinceUpdate = ($currentTime - $lastUpdate) / (24 * 60 * 60);

            // More recent updates get higher scores
            $activityScore = max(0, (30 - min($daysSinceUpdate, 30)) / 30) * 20;

            // 4. Language/technology score (10% weight)
            $languageScore = $this->getLanguageScore($skill['language'] ?? '');

            $baseScore = $starScore + $forkScore + $activityScore + $languageScore;
        } else {
            // For local skills, use the original scoring
            // 1. Download score (40% weight)
            $downloads = $skill['downloads'] ?? 0;
            $downloadScore = min($downloads / 100, 1) * 40;

            // 2. Rating score (30% weight)
            $rating = $skill['rating'] ?? 0;
            $ratingScore = ($rating / 5) * 30;

            // 3. Likes score (20% weight)
            $likes = $skill['likes'] ?? 0;
            $likesScore = min($likes / 50, 1) * 20;

            // 4. New skill priority (10% weight for first 14 days)
            $priorityScore = $this->calculatePriorityScore($skill['upload_date'] ?? '');

            $baseScore = $downloadScore + $ratingScore + $likesScore + $priorityScore;
        }

        return round($baseScore, 2);
    }

    /**
     * Assign score based on programming language
     */
    private function getLanguageScore($language) {
        $languageScores = [
            'Python' => 10,    // High score for Python (popular for AI)
            'JavaScript' => 8,  // High score for JS (web integration)
            'TypeScript' => 8,  // High score for TS (modern web dev)
            'PHP' => 7,         // Good score for PHP (web backend)
            'Java' => 7,        // Good score for Java
            'C++' => 6,         // Good score for C++
            'C#' => 6,          // Good score for C#
            'Go' => 7,          // Good score for Go
            'Rust' => 7,        // Good score for Rust
            'Swift' => 5,       // Moderate score for Swift
            'Kotlin' => 6,      // Good score for Kotlin
            null => 0,          // No language specified
            '' => 0             // Empty language
        ];

        return $languageScores[$language] ?? 5; // Default score for other languages
    }
    
    /**
     * Calculate priority score for new skills
     * Skills uploaded within the priority period get boosted ranking
     */
    private function calculatePriorityScore($uploadDate) {
        if (empty($uploadDate)) {
            return 0;
        }
        
        try {
            $uploadTime = strtotime($uploadDate);
            $currentTime = time();
            $daysSinceUpload = ($currentTime - $uploadTime) / (24 * 60 * 60);
            
            if ($daysSinceUpload <= $this->priorityPeriod) {
                // Linear decay: 10 points on day 0, 0 points on day 14
                $priorityScore = 10 * (1 - ($daysSinceUpload / $this->priorityPeriod));
                return max(0, $priorityScore);
            }
        } catch (Exception $e) {
            error_log("Error calculating priority score: " . $e->getMessage());
        }
        
        return 0;
    }
    
    /**
     * Get sorted skills by ranking
     */
    public function getRankedSkills($limit = null) {
        if (!file_exists($this->indexPath)) {
            return [];
        }
        
        $index = json_decode(file_get_contents($this->indexPath), true);
        $skills = $index['skills'] ?? [];
        
        // Filter only verified skills
        $verifiedSkills = array_filter($skills, function($skill) {
            return ($skill['status'] ?? '') === 'verified';
        });
        
        // Calculate ranking scores
        foreach ($verifiedSkills as &$skill) {
            $skill['ranking_score'] = $this->calculateRankingScore($skill);
            $skill['is_new'] = $this->isNewSkill($skill['upload_date'] ?? '');
            $skill['priority_days_left'] = $this->getPriorityDaysLeft($skill['upload_date'] ?? '');
        }
        
        // Sort by ranking score (descending)
        usort($verifiedSkills, function($a, $b) {
            return $b['ranking_score'] <=> $a['ranking_score'];
        });
        
        // Apply limit if specified
        if ($limit !== null) {
            $verifiedSkills = array_slice($verifiedSkills, 0, $limit);
        }
        
        return $verifiedSkills;
    }
    
    /**
     * Check if skill is within priority period
     */
    public function isNewSkill($uploadDate) {
        return $this->getPriorityDaysLeft($uploadDate) > 0;
    }
    
    /**
     * Get days left in priority period
     */
    public function getPriorityDaysLeft($uploadDate) {
        if (empty($uploadDate)) {
            return 0;
        }
        
        try {
            $uploadTime = strtotime($uploadDate);
            $currentTime = time();
            $daysSinceUpload = ($currentTime - $uploadTime) / (24 * 60 * 60);
            $daysLeft = $this->priorityPeriod - $daysSinceUpload;
            
            return max(0, ceil($daysLeft));
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Get skills by category with ranking
     */
    public function getSkillsByCategory($category, $limit = null) {
        $rankedSkills = $this->getRankedSkills();
        
        // Filter by category
        $categorySkills = array_filter($rankedSkills, function($skill) use ($category) {
            return in_array($category, $skill['categories'] ?? []) || 
                   in_array($category, $skill['tags'] ?? []);
        });
        
        // Apply limit if specified
        if ($limit !== null) {
            $categorySkills = array_slice($categorySkills, 0, $limit);
        }
        
        return array_values($categorySkills);
    }
    
    /**
     * Get trending skills (high ranking score)
     */
    public function getTrendingSkills($limit = 10) {
        $rankedSkills = $this->getRankedSkills();
        
        // Sort by recent activity (downloads + likes in last 7 days)
        $trendingSkills = $rankedSkills;
        usort($trendingSkills, function($a, $b) {
            $activityA = ($a['downloads'] ?? 0) + ($a['likes'] ?? 0);
            $activityB = ($b['downloads'] ?? 0) + ($b['likes'] ?? 0);
            return $activityB <=> $activityA;
        });
        
        return array_slice($trendingSkills, 0, $limit);
    }
    
    /**
     * Get new skills (within priority period)
     */
    public function getNewSkills($limit = 10) {
        $rankedSkills = $this->getRankedSkills();
        
        // Filter new skills
        $newSkills = array_filter($rankedSkills, function($skill) {
            return $skill['is_new'] ?? false;
        });
        
        // Sort by upload date (newest first)
        usort($newSkills, function($a, $b) {
            return strtotime($b['upload_date'] ?? '') <=> strtotime($a['upload_date'] ?? '');
        });
        
        return array_slice($newSkills, 0, $limit);
    }
    
    /**
     * Update skill ranking in index
     */
    public function updateSkillRanking($skillId) {
        if (!file_exists($this->indexPath)) {
            return false;
        }
        
        $index = json_decode(file_get_contents($this->indexPath), true);
        
        foreach ($index['skills'] as &$skill) {
            if ($skill['id'] === $skillId) {
                $skill['ranking_score'] = $this->calculateRankingScore($skill);
                break;
            }
        }
        
        return file_put_contents($this->indexPath, json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

// Global function to get ranking badge HTML
function getRankingBadge($skill) {
    $ranking = new SkillRanking();
    $daysLeft = $ranking->getPriorityDaysLeft($skill['upload_date'] ?? '');
    
    if ($daysLeft > 0) {
        return sprintf(
            '<span class="badge badge-new" title="%s days priority remaining">🆕 NEW (%d days)</span>',
            $daysLeft,
            $daysLeft
        );
    }
    
    $rankingScore = $skill['ranking_score'] ?? 0;
    if ($rankingScore >= 80) {
        return '<span class="badge badge-hot">🔥 HOT</span>';
    } elseif ($rankingScore >= 60) {
        return '<span class="badge badge-trending">📈 TRENDING</span>';
    }
    
    return '';
}
?>