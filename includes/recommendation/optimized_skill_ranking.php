<?php
/**
 * Optimized Skill Ranking with Caching
 * Pre-calculates and caches rankings
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/cache_manager.php';
require_once __DIR__ . '/optimized_skill_fetcher.php';

class OptimizedSkillRanking {
    private $cacheManager;
    private $skillFetcher;
    private $priorityDays;

    public function __construct($priorityDays = 14) {
        $this->cacheManager = new CacheManager(CACHE_DIR, CACHE_TTL);
        $this->skillFetcher = new OptimizedSkillFetcher();
        $this->priorityDays = $priorityDays;
    }

    /**
     * Get ranked skills (from cache if available)
     */
    public function getRankedSkills($limit = 20, $forceRefresh = false) {
        // Try to get from cache first
        $rankedSkills = $this->cacheManager->getRanking($forceRefresh);

        if ($rankedSkills !== null) {
            return array_slice($rankedSkills, 0, $limit);
        }

        // Cache miss, calculate rankings
        $skills = $this->skillFetcher->getAllSkills();

        if (empty($skills)) {
            return [];
        }

        // Calculate ranking scores
        $now = time();
        $priorityThreshold = $now - ($this->priorityDays * 86400);

        foreach ($skills as &$skill) {
            $score = 0;
            $isNewSkill = isset($skill['upload_date']) && strtotime($skill['upload_date']) >= $priorityThreshold;

            // GitHub skills
            if (isset($skill['is_github_skill']) && $skill['is_github_skill']) {
                $stars = $skill['stars'] ?? 0;
                $forks = $skill['forks'] ?? 0;
                $language = $skill['language'] ?? '';

                $score += $stars * 40;   // Stars: 40%
                $score += $forks * 20;   // Forks: 20%

                // Activity score (based on pushes)
                $activity = $skill['pushed_at'] ?? '';
                if ($activity) {
                    $lastUpdate = strtotime($activity);
                    $daysSinceUpdate = ($now - $lastUpdate) / 86400;
                    $activityScore = max(0, 20 - $daysSinceUpdate); // Decay over 20 days
                    $score += $activityScore * 20; // Activity: 20%
                }

                // Language score (prefer popular languages)
                $popularLanguages = ['JavaScript', 'TypeScript', 'Python', 'PHP', 'Go', 'Rust'];
                if (in_array($language, $popularLanguages)) {
                    $score += 10; // Language: 10%
                }
            } else {
                // Local skills
                $downloads = $skill['downloads'] ?? 0;
                $rating = $skill['rating'] ?? 0;
                $likes = $skill['likes'] ?? 0;

                // Normalize scores
                $normalizedDownloads = min(100, $downloads / 10); // Assume 1000 downloads = max
                $normalizedRating = $rating / 5; // 1-5 stars normalized to 0-1
                $normalizedLikes = min(100, $likes / 5); // Assume 50 likes = max

                $score += $normalizedDownloads * 40;   // Downloads: 40%
                $score += $normalizedRating * 30;      // Rating: 30%
                $score += $normalizedLikes * 20;       // Likes: 20%
            }

            // Priority bonus for new skills (up to 10 points)
            if ($isNewSkill) {
                $daysSinceUpload = ($now - strtotime($skill['upload_date'])) / 86400;
                $priorityBonus = max(0, 10 - $daysSinceUpload);
                $score += $priorityBonus * 10; // Priority: 10%
            }

            $skill['ranking_score'] = round($score, 2);
        }

        // Sort by ranking score (descending)
        usort($skills, function($a, $b) {
            return $b['ranking_score'] <=> $a['ranking_score'];
        });

        // Cache the ranked skills
        $this->cacheManager->setRanking($skills);

        return array_slice($skills, 0, $limit);
    }

    /**
     * Get new skills with priority bonus
     */
    public function getNewSkills($limit = 20, $forceRefresh = false) {
        $skills = $this->skillFetcher->getAllSkills($forceRefresh);

        if (empty($skills)) {
            return [];
        }

        $now = time();
        $priorityThreshold = $now - ($this->priorityDays * 86400);

        $newSkills = array_filter($skills, function($skill) use ($priorityThreshold, $now) {
            return isset($skill['upload_date']) && strtotime($skill['upload_date']) >= $priorityThreshold;
        });

        // Sort by upload date (newest first)
        usort($newSkills, function($a, $b) {
            return strtotime($b['upload_date']) <=> strtotime($a['upload_date']);
        });

        return array_slice($newSkills, 0, $limit);
    }

    /**
     * Invalidate ranking cache
     */
    public function invalidateCache() {
        $this->cacheManager->clear('ranking');
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats() {
        return $this->cacheManager->getStats();
    }
}
?>
