<?php
/**
 * RecommendationCache model - Cache of precomputed recommendations to improve response time
 */
require_once __DIR__ . '/base_model.php';

class RecommendationCacheModel extends BaseModel
{
    public function __construct()
    {
        parent::__construct('recommendation_cache/recommendation_cache.json');
    }

    /**
     * Get cached recommendations for a user
     */
    public function getRecommendations($userId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $cacheEntry) {
            if ($cacheEntry['user_id'] === $userId) {
                // Check if cache is still valid
                if ($cacheEntry['expires_at'] > time()) {
                    return $cacheEntry;
                } else {
                    // Cache expired, remove it
                    $this->removeRecommendations($userId);
                }
            }
        }
        
        return null;
    }

    /**
     * Set cached recommendations for a user
     */
    public function setRecommendations($userId, $recommendations, $algorithmUsed = 'hybrid', $ttl = 3600) // 1 hour default TTL
    {
        $data = $this->loadData();
        
        $cacheEntry = [
            'user_id' => $userId,
            'recommendations' => $recommendations,
            'generated_at' => time(),
            'expires_at' => time() + $ttl,
            'algorithm_used' => $algorithmUsed
        ];
        
        // Check if cache entry already exists and update it
        $updated = false;
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['user_id'] === $userId) {
                $data['data'][$i] = $cacheEntry;
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            $data['data'][] = $cacheEntry;
        }
        
        $this->saveData($data);
        return true;
    }

    /**
     * Remove cached recommendations for a user
     */
    public function removeRecommendations($userId)
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) use ($userId) {
            return $item['user_id'] !== $userId;
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }

    /**
     * Clear expired cache entries
     */
    public function clearExpired()
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) {
            return $item['expires_at'] > time();
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }

    /**
     * Get all cached recommendations
     */
    public function getAllRecommendations()
    {
        $data = $this->loadData();
        return $data['data'];
    }

    /**
     * Check if recommendations are cached for a user
     */
    public function hasCachedRecommendations($userId)
    {
        $cached = $this->getRecommendations($userId);
        return $cached !== null;
    }
}