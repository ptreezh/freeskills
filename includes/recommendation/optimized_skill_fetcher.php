<?php
/**
 * Optimized Skill Fetcher with Caching
 * Loads skills from cache when available
 */

require_once __DIR__ . '/../config.php';

class OptimizedSkillFetcher {
    private $cacheManager;
    private $skillsFile;

    public function __construct() {
        $this->cacheManager = new CacheManager(CACHE_DIR, CACHE_TTL);
        $this->skillsFile = __DIR__ . '/../data/skills.json';
    }

    /**
     * Get all skills (from cache if available)
     */
    public function getAllSkills($forceRefresh = false) {
        // Try to get from cache first
        $skills = $this->cacheManager->getSkills($forceRefresh);

        if ($skills !== null) {
            return $skills;
        }

        // Cache miss, load from file
        if (file_exists($this->skillsFile)) {
            $skills = json_decode(file_get_contents($this->skillsFile), true);

            if ($skills) {
                // Cache the loaded skills
                $this->cacheManager->setSkills($skills);
                return $skills;
            }
        }

        return [];
    }

    /**
     * Get skills by category with caching
     */
    public function getSkillsByCategory($category, $forceRefresh = false) {
        $skills = $this->getAllSkills($forceRefresh);

        if (empty($skills)) {
            return [];
        }

        return array_filter($skills, function($skill) use ($category) {
            return isset($skill['categories']) && in_array($category, $skill['categories']);
        });
    }

    /**
     * Search skills with caching
     */
    public function searchSkills($query, $forceRefresh = false) {
        $skills = $this->getAllSkills($forceRefresh);

        if (empty($skills)) {
            return [];
        }

        $query = strtolower(trim($query));

        if (empty($query)) {
            return $skills;
        }

        return array_filter($skills, function($skill) use ($query) {
            $name = strtolower($skill['name'] ?? '');
            $description = strtolower($skill['description'] ?? '');
            $tags = isset($skill['tags']) ? array_map('strtolower', $skill['tags']) : [];

            return strpos($name, $query) !== false ||
                   strpos($description, $query) !== false ||
                   !empty(array_filter($tags, function($tag) use ($query) {
                       return strpos($tag, $query) !== false;
                   }));
        });
    }

    /**
     * Get skill by ID
     */
    public function getSkillById($id, $forceRefresh = false) {
        $skills = $this->getAllSkills($forceRefresh);

        if (empty($skills)) {
            return null;
        }

        foreach ($skills as $skill) {
            if (isset($skill['id']) && $skill['id'] === $id) {
                return $skill;
            }
        }

        return null;
    }

    /**
     * Invalidate skills cache
     */
    public function invalidateCache() {
        $this->cacheManager->clear('skills');
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats() {
        return $this->cacheManager->getStats();
    }
}
?>
