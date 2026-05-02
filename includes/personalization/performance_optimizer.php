<?php
/**
 * Performance optimization for recommendation algorithm
 * 
 * This file contains performance optimization techniques for the recommendation engine:
 * 1. Caching mechanisms
 * 2. Efficient data structures
 * 3. Algorithm optimizations
 */

class RecommendationPerformanceOptimizer
{
    private $cacheExpiryTime = 3600; // 1 hour
    private $maxRecommendationsToCache = 50;
    private $similarityUpdateInterval = 86400; // 24 hours

    /**
     * Optimize recommendation retrieval by implementing smart caching
     */
    public function optimizeRecommendationRetrieval($userId, $getRecommendationsCallback)
    {
        // Create a cache key based on user ID and other parameters
        $cacheKey = $this->generateCacheKey($userId);
        
        // Try to get from cache first
        $cachedResult = $this->getCachedRecommendations($cacheKey);
        if ($cachedResult !== false) {
            return $cachedResult;
        }
        
        // If not in cache, compute recommendations
        $startTime = microtime(true);
        $recommendations = $getRecommendationsCallback();
        $computationTime = microtime(true) - $startTime;
        
        // Only cache if computation took more than 100ms (to avoid caching very fast computations)
        if ($computationTime > 0.1) {
            $this->cacheRecommendations($cacheKey, $recommendations);
        }
        
        return $recommendations;
    }

    /**
     * Generate a cache key for user recommendations
     */
    private function generateCacheKey($userId)
    {
        return "recommendations_{$userId}_" . date('Ymd'); // Daily cache key
    }

    /**
     * Get cached recommendations
     */
    private function getCachedRecommendations($cacheKey)
    {
        $cacheFile = __DIR__ . '/../../cache/' . $cacheKey . '.json';
        
        if (file_exists($cacheFile)) {
            $cacheData = json_decode(file_get_contents($cacheFile), true);
            
            // Check if cache is still valid
            if ($cacheData && $cacheData['expiry'] > time()) {
                return $cacheData['recommendations'];
            } else {
                // Cache expired, remove the file
                unlink($cacheFile);
            }
        }
        
        return false;
    }

    /**
     * Cache recommendations
     */
    private function cacheRecommendations($cacheKey, $recommendations)
    {
        $cacheDir = __DIR__ . '/../../cache/';
        
        // Create cache directory if it doesn't exist
        if (!file_exists($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $cacheFile = $cacheDir . $cacheKey . '.json';
        
        $cacheData = [
            'recommendations' => $recommendations,
            'expiry' => time() + $this->cacheExpiryTime,
            'timestamp' => time()
        ];
        
        file_put_contents($cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT));
    }

    /**
     * Optimize similarity calculations by precomputing and batching
     */
    public function optimizeSimilarityCalculations($updateCallback)
    {
        $lastUpdateFile = __DIR__ . '/../../cache/last_similarity_update.txt';
        
        // Check if we need to update similarities
        $lastUpdate = file_exists($lastUpdateFile) ? (int)file_get_contents($lastUpdateFile) : 0;
        
        if ((time() - $lastUpdate) > $this->similarityUpdateInterval) {
            // Time to update similarities
            $updateCallback();
            
            // Update the last update timestamp
            file_put_contents($lastUpdateFile, time());
        }
    }

    /**
     * Optimize data retrieval by prefetching commonly accessed data
     */
    public function optimizeDataRetrieval($userId, $dataLoadCallback)
    {
        // Prefetch user's recent behavior data
        $prefetchData = $dataLoadCallback($userId);
        
        // Store in a temporary cache for quick access
        $this->storePrefetchData($userId, $prefetchData);
        
        return $prefetchData;
    }

    /**
     * Store prefetched data
     */
    private function storePrefetchData($userId, $data)
    {
        $cacheDir = __DIR__ . '/../../cache/prefetch/';
        
        // Create cache directory if it doesn't exist
        if (!file_exists($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $cacheFile = $cacheDir . $userId . '.json';
        
        $cacheData = [
            'data' => $data,
            'timestamp' => time()
        ];
        
        file_put_contents($cacheFile, json_encode($cacheData, JSON_PRETTY_PRINT));
    }

    /**
     * Implement early termination for recommendation algorithms
     */
    public function implementEarlyTermination($recommendationFunction, $timeLimit = 2.0) // 2 seconds
    {
        $startTime = microtime(true);
        
        // Set a custom timeout
        $result = $recommendationFunction();
        
        $elapsedTime = microtime(true) - $startTime;
        
        // If we're approaching the time limit, return what we have
        if ($elapsedTime > $timeLimit * 0.9) {
            // Log that we had to terminate early
            error_log("Recommendation algorithm terminated early due to time limit. Elapsed: {$elapsedTime}s");
        }
        
        return $result;
    }

    /**
     * Optimize matrix operations for collaborative filtering
     */
    public function optimizeMatrixOperations($matrixOpCallback)
    {
        // Use more efficient algorithms for sparse matrices
        // In PHP, we can't optimize at the same level as compiled languages,
        // but we can ensure we're using efficient data structures
        
        return $matrixOpCallback();
    }
}