<?php
/**
 * RecommendationCache - Caching layer for precomputed recommendations
 */
require_once __DIR__ . '/../models/recommendation_cache_model.php';

class RecommendationCache
{
    private $cacheModel;

    public function __construct()
    {
        $this->cacheModel = new RecommendationCacheModel();
    }

    /**
     * Get cached recommendations for a user
     */
    public function getRecommendations($userId)
    {
        return $this->cacheModel->getRecommendations($userId);
    }

    /**
     * Set cached recommendations for a user
     */
    public function setRecommendations($userId, $recommendations, $algorithmUsed = 'hybrid', $ttl = 3600)
    {
        return $this->cacheModel->setRecommendations($userId, $recommendations, $algorithmUsed, $ttl);
    }

    /**
     * Check if recommendations are cached for a user
     */
    public function hasCachedRecommendations($userId)
    {
        return $this->cacheModel->hasCachedRecommendations($userId);
    }

    /**
     * Remove cached recommendations for a user
     */
    public function removeRecommendations($userId)
    {
        return $this->cacheModel->removeRecommendations($userId);
    }

    /**
     * Clear expired cache entries
     */
    public function clearExpired()
    {
        return $this->cacheModel->clearExpired();
    }
}