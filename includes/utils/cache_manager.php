<?php
/**
 * Cache Manager - Performance Optimization
 * Handles caching for skills, rankings, and parsed data
 */

class CacheManager {
    private $cacheDir;
    private $ttl;
    private $skillsCacheFile;
    private $rankingCacheFile;

    public function __construct($cacheDir, $ttl) {
        $this->cacheDir = $cacheDir;
        $this->ttl = $ttl;
        $this->skillsCacheFile = $cacheDir . '/skills.cache.json';
        $this->rankingCacheFile = $cacheDir . '/ranking.cache.json';

        // Create cache directory if it doesn't exist
        if (!file_exists($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Get cached data with validation
     */
    public function get($key, $default = null) {
        $cacheFile = $this->cacheDir . '/' . $key . '.json';

        if (!file_exists($cacheFile)) {
            return $default;
        }

        $cache = json_decode(file_get_contents($cacheFile), true);

        if (!$cache || !isset($cache['data']) || !isset($cache['timestamp'])) {
            return $default;
        }

        // Check if cache is expired
        if (time() - $cache['timestamp'] > $this->ttl) {
            @unlink($cacheFile);
            return $default;
        }

        return $cache['data'];
    }

    /**
     * Set cache data with timestamp
     */
    public function set($key, $data, $customTtl = null) {
        $cacheFile = $this->cacheDir . '/' . $key . '.json';

        $cache = [
            'data' => $data,
            'timestamp' => time(),
            'ttl' => $customTtl ?: $this->ttl
        ];

        file_put_contents($cacheFile, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Clear specific cache
     */
    public function clear($key) {
        $cacheFile = $this->cacheDir . '/' . $key . '.json';
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    /**
     * Clear all cache
     */
    public function clearAll() {
        $files = glob($this->cacheDir . '/*.json');
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    /**
     * Get cached skills data
     */
    public function getSkills($forceRefresh = false) {
        if ($forceRefresh) {
            return null;
        }

        return $this->get('skills');
    }

    /**
     * Set skills cache
     */
    public function setSkills($skills) {
        $this->set('skills', $skills, 3600); // Cache for 1 hour
    }

    /**
     * Get cached ranking data
     */
    public function getRanking($forceRefresh = false) {
        if ($forceRefresh) {
            return null;
        }

        return $this->get('ranking');
    }

    /**
     * Set ranking cache
     */
    public function setRanking($ranking) {
        $this->set('ranking', $ranking, 1800); // Cache for 30 minutes
    }

    /**
     * Get cache statistics
     */
    public function getStats() {
        $files = glob($this->cacheDir . '/*.json');
        $totalSize = 0;
        $cacheCount = count($files);

        foreach ($files as $file) {
            $totalSize += filesize($file);
        }

        return [
            'cache_count' => $cacheCount,
            'total_size' => $totalSize,
            'total_size_human' => $this->formatBytes($totalSize)
        ];
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }
}
?>
