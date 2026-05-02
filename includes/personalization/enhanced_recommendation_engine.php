<?php
/**
 * Enhanced Recommendation Engine with Advanced Collaborative Filtering
 * For FreeAgentSkills.com
 * 
 * Features:
 * - User-based collaborative filtering (existing)
 * - Item-based collaborative filtering (NEW)
 * - Real-time recommendations based on current session
 * - Trending skills detection
 * - Personalized ranking integration
 * - Cold start handling with multiple strategies
 */

require_once __DIR__ . '/../models/user_behavior.php';
require_once __DIR__ . '/../models/skill_attributes.php';
require_once __DIR__ . '/../models/user_similarity_matrix.php';
require_once __DIR__ . '/../models/item_similarity_matrix.php';
require_once __DIR__ . '/../models/user_skill_interaction_matrix.php';
require_once __DIR__ . '/../models/recommendation_cache_model.php';
require_once __DIR__ . '/collaborative_filter.php';
require_once __DIR__ . '/content_based_filter.php';
require_once __DIR__ . '/similarity_calculator.php';
require_once __DIR__ . '/recommendation_cache.php';

class EnhancedRecommendationEngine {
    private $userBehaviorModel;
    private $skillAttributesModel;
    private $userSimilarityMatrix;
    private $itemSimilarityMatrix;
    private $userSkillMatrix;
    private $recommendationCache;
    private $collaborativeFilter;
    private $contentBasedFilter;
    private $similarityCalculator;
    
    // Recommendation types
    const REC_TYPE_COLLABORATIVE = 'collaborative';
    const REC_TYPE_CONTENT = 'content';
    const REC_TYPE_HYBRID = 'hybrid';
    const REC_TYPE_TRENDING = 'trending';
    const REC_TYPE_SIMILAR = 'similar';
    const REC_TYPE_PERSONALIZED = 'personalized';
    
    public function __construct() {
        $this->userBehaviorModel = new UserBehavior();
        $this->skillAttributesModel = new SkillAttributes();
        $this->userSimilarityMatrix = new UserSimilarityMatrix();
        $this->itemSimilarityMatrix = new ItemSimilarityMatrix();
        $this->userSkillMatrix = new UserSkillInteractionMatrix();
        $this->recommendationCache = new RecommendationCacheModel();
        
        $this->collaborativeFilter = new CollaborativeFilter(
            $this->userBehaviorModel,
            $this->userSimilarityMatrix,
            $this->userSkillMatrix
        );
        
        $this->contentBasedFilter = new ContentBasedFilter(
            $this->userBehaviorModel,
            $this->skillAttributesModel
        );
        
        $this->similarityCalculator = new SimilarityCalculator(
            $this->userBehaviorModel,
            $this->skillAttributesModel,
            $this->userSimilarityMatrix,
            $this->itemSimilarityMatrix
        );
    }
    
    /**
     * Get recommendations with multiple strategy support
     */
    public function getRecommendations($userId, $limit = 10, $algorithm = 'hybrid', $options = []) {
        // Check cache first
        $cacheKey = "{$userId}_{$algorithm}_{$limit}";
        $cached = $this->recommendationCache->getRecommendations($cacheKey);
        
        if ($cached && !$this->areUserPreferencesUpdated($userId, $cached['generated_at'])) {
            return [
                'recommendations' => $cached['recommendations'],
                'algorithm_used' => $cached['algorithm_used'],
                'cache_hit' => true
            ];
        }
        
        $recommendations = [];
        
        switch ($algorithm) {
            case self::REC_TYPE_COLLABORATIVE:
                $recommendations = $this->getCollaborativeRecommendations($userId, $limit);
                break;
                
            case self::REC_TYPE_CONTENT:
                $recommendations = $this->contentBasedFilter->getRecommendations($userId, $limit);
                break;
                
            case self::REC_TYPE_TRENDING:
                $recommendations = $this->getTrendingRecommendations($limit, $options);
                break;
                
            case self::REC_TYPE_SIMILAR:
                $skillId = $options['skill_id'] ?? null;
                if ($skillId) {
                    $recommendations = $this->getSimilarSkillRecommendations($skillId, $limit);
                } else {
                    $recommendations = $this->getCollaborativeRecommendations($userId, $limit);
                }
                break;
                
            case self::REC_TYPE_PERSONALIZED:
                $recommendations = $this->getPersonalizedRecommendations($userId, $limit, $options);
                break;
                
            case self::REC_TYPE_HYBRID:
            default:
                $recommendations = $this->getHybridRecommendations($userId, $limit, $options);
                break;
        }
        
        // Enrich with skill details
        $recommendations = $this->enrichWithSkillDetails($recommendations);
        
        // Cache the recommendations
        $this->recommendationCache->setRecommendations($cacheKey, $recommendations, $algorithm);
        
        return [
            'recommendations' => $recommendations,
            'algorithm_used' => $algorithm,
            'cache_hit' => false
        ];
    }
    
    /**
     * Get hybrid recommendations combining multiple strategies
     */
    private function getHybridRecommendations($userId, $limit, $options = []) {
        // Get user's behavior to determine strategy
        $userBehaviors = $this->userBehaviorModel->getByUser($userId);
        $interactionCount = count($userBehaviors);
        
        $results = [];
        
        // Cold start: rely more on content-based and trending
        if ($interactionCount < 3) {
            // Get trending skills
            $trending = $this->getTrendingRecommendations($limit * 2);
            
            // Get content-based (based on any initial preferences)
            $content = $this->contentBasedFilter->getRecommendations($userId, $limit * 2);
            
            // Get top-rated skills
            $topRated = $this->getTopRatedSkills($limit * 2);
            
            $results = $this->combineRecommendations($trending, $content, $topRated, [0.4, 0.3, 0.3]);
        } 
        // Warm: balanced hybrid
        elseif ($interactionCount < 10) {
            $collab = $this->collaborativeFilter->getRecommendations($userId, $limit * 2);
            $content = $this->contentBasedFilter->getRecommendations($userId, $limit * 2);
            $trending = $this->getTrendingRecommendations($limit * 2);
            
            $results = $this->combineRecommendations($collab, $content, $trending, [0.4, 0.35, 0.25]);
        }
        // Hot: full collaborative filtering
        else {
            $collab = $this->collaborativeFilter->getRecommendations($userId, $limit * 2);
            $content = $this->contentBasedFilter->getRecommendations($userId, $limit * 2);
            $trending = $this->getTrendingRecommendations($limit);
            
            // Also consider user's explicit preferences if available
            $userPrefs = $this->getUserPreferences($userId);
            
            $results = $this->combineRecommendations($collab, $content, $trending, [0.45, 0.35, 0.2]);
        }
        
        return array_slice($results, 0, $limit);
    }
    
    /**
     * Get personalized recommendations based on user context
     */
    private function getPersonalizedRecommendations($userId, $limit, $options = []) {
        $recommendations = [];
        
        // Get user's recent behavior context
        $recentBehaviors = $this->userBehaviorModel->getByUser($userId);
        
        // Get current session context if available
        $sessionContext = $options['session_context'] ?? [];
        
        // Combine multiple recommendation strategies
        $strategies = [
            'collaborative' => [],
            'content' => [],
            'trending' => [],
            'contextual' => []
        ];
        
        // 1. Collaborative filtering
        if (!empty($recentBehaviors)) {
            $strategies['collaborative'] = $this->collaborativeFilter->getRecommendations($userId, $limit);
        }
        
        // 2. Content-based
        $strategies['content'] = $this->contentBasedFilter->getRecommendations($userId, $limit);
        
        // 3. Trending
        $strategies['trending'] = $this->getTrendingRecommendations($limit);
        
        // 4. Contextual (based on current session)
        if (!empty($sessionContext['recent_skills'])) {
            $strategies['contextual'] = $this->getContextualRecommendations($sessionContext['recent_skills'], $limit);
        }
        
        // Weight and combine
        $weights = $this->calculateDynamicWeights($recentBehaviors, $sessionContext);
        
        return $this->combineStrategyResults($strategies, $weights, $limit);
    }
    
    /**
     * Get trending skills based on recent activity
     */
    public function getTrendingRecommendations($limit = 10, $options = []) {
        $trendingSkills = [];
        
        // Load user behaviors to find trending
        $behaviorsFile = __DIR__ . '/../data/user_behaviors.json';
        
        if (file_exists($behaviorsFile)) {
            $behaviors = json_decode(file_get_contents($behaviorsFile), true);
            
            if ($behaviors && !empty($behaviors['behaviors'])) {
                // Count recent interactions (last 24 hours)
                $recentCutoff = time() - (24 * 60 * 60);
                $skillCounts = [];
                
                foreach ($behaviors['behaviors'] as $behavior) {
                    if (isset($behavior['timestamp']) && $behavior['timestamp'] > $recentCutoff) {
                        $skillId = $behavior['skill_id'];
                        $actionType = $behavior['action_type'] ?? 'view';
                        
                        // Weight different actions
                        $weight = 1;
                        if ($actionType === 'like') $weight = 3;
                        if ($actionType === 'bookmark') $weight = 4;
                        if ($actionType === 'download') $weight = 5;
                        if ($actionType === 'rate') $weight = 2;
                        
                        if (!isset($skillCounts[$skillId])) {
                            $skillCounts[$skillId] = 0;
                        }
                        $skillCounts[$skillId] += $weight;
                    }
                }
                
                // Sort by trending score
                arsort($skillCounts);
                $topSkills = array_slice($skillCounts, 0, $limit * 3, true);
                
                $maxScore = max($topSkills);
                
                foreach ($topSkills as $skillId => $score) {
                    $trendingSkills[] = [
                        'skill_id' => $skillId,
                        'relevance_score' => $score / $maxScore,
                        'reason' => 'Trending in the last 24 hours',
                        'trending_score' => $score
                    ];
                }
            }
        }
        
        // Fallback: get from skills_index if not enough trending data
        if (count($trendingSkills) < $limit) {
            $fallback = $this->getTopRatedSkills($limit);
            $existingIds = array_column($trendingSkills, 'skill_id');
            
            foreach ($fallback as $skill) {
                if (!in_array($skill['skill_id'], $existingIds)) {
                    $trendingSkills[] = $skill;
                }
                if (count($trendingSkills) >= $limit) break;
            }
        }
        
        return array_slice($trendingSkills, 0, $limit);
    }
    
    /**
     * Get skills similar to a given skill (item-based collaborative filtering)
     */
    public function getSimilarSkillRecommendations($skillId, $limit = 10) {
        // Get similar skills from item similarity matrix
        $similarSkills = $this->itemSimilarityMatrix->getSimilarSkills($skillId, 0.1, $limit);
        
        if (!empty($similarSkills)) {
            return array_map(function($item) use ($skillId) {
                return [
                    'skill_id' => $item['skill_id'],
                    'relevance_score' => $item['similarity_score'],
                    'reason' => 'Similar to skill you viewed'
                ];
            }, $similarSkills);
        }
        
        // Fallback to content-based similarity
        return $this->contentBasedFilter->getSimilarSkills($skillId, $limit);
    }
    
    /**
     * Get contextual recommendations based on current session
     */
    private function getContextualRecommendations($recentSkills, $limit = 10) {
        $recommendations = [];
        
        foreach ($recentSkills as $skillId) {
            $similar = $this->itemSimilarityMatrix->getSimilarSkills($skillId, 0.2, 5);
            
            foreach ($similar as $item) {
                if (!in_array($item['skill_id'], $recentSkills)) {
                    $recommendations[] = [
                        'skill_id' => $item['skill_id'],
                        'relevance_score' => $item['similarity_score'] * 0.8,
                        'reason' => 'Related to your recent activity'
                    ];
                }
            }
        }
        
        // Deduplicate and sort
        $seen = [];
        $unique = [];
        foreach ($recommendations as $rec) {
            if (!isset($seen[$rec['skill_id']])) {
                $seen[$rec['skill_id']] = true;
                $unique[] = $rec;
            }
        }
        
        usort($unique, function($a, $b) {
            return $b['relevance_score'] <=> $a['relevance_score'];
        });
        
        return array_slice($unique, 0, $limit);
    }
    
    /**
     * Get collaborative filtering recommendations
     */
    private function getCollaborativeRecommendations($userId, $limit) {
        return $this->collaborativeFilter->getRecommendations($userId, $limit);
    }
    
    /**
     * Get top rated skills
     */
    private function getTopRatedSkills($limit = 10) {
        $skillsIndexFile = __DIR__ . '/../data/skills_index.json';
        $skills = [];
        
        if (file_exists($skillsIndexFile)) {
            $data = json_decode(file_get_contents($skillsIndexFile), true);
            
            if ($data && !empty($data['skills'])) {
                // Sort by rating and downloads
                usort($data['skills'], function($a, $b) {
                    $scoreA = ($a['rating'] ?? 0) * 0.6 + ($a['downloads'] ?? 0) / 100;
                    $scoreB = ($b['rating'] ?? 0) * 0.6 + ($b['downloads'] ?? 0) / 100;
                    return $scoreB <=> $scoreA;
                });
                
                $topSkills = array_slice($data['skills'], 0, $limit);
                
                $maxScore = max(array_map(function($s) {
                    return ($s['rating'] ?? 0) * 0.6 + ($s['downloads'] ?? 0) / 100;
                }, $topSkills));
                
                foreach ($topSkills as $skill) {
                    $score = ($skill['rating'] ?? 0) * 0.6 + ($skill['downloads'] ?? 0) / 100;
                    $skills[] = [
                        'skill_id' => $skill['id'],
                        'relevance_score' => $maxScore > 0 ? $score / $maxScore : 0,
                        'reason' => 'Top rated by community'
                    ];
                }
            }
        }
        
        return $skills;
    }
    
    /**
     * Combine recommendations from multiple sources
     */
    private function combineRecommendations(...$arrays) {
        $scoreMap = [];
        
        foreach ($arrays as $index => $recs) {
            $weight = 1.0 / count($arrays); // Default equal weight
            
            foreach ($recs as $rec) {
                $skillId = $rec['skill_id'];
                
                if (!isset($scoreMap[$skillId])) {
                    $scoreMap[$skillId] = [
                        'skill_id' => $skillId,
                        'skill_name' => $rec['skill_name'] ?? '',
                        'description' => $rec['description'] ?? '',
                        'category' => $rec['category'] ?? '',
                        'total_score' => 0,
                        'reason' => []
                    ];
                }
                
                $scoreMap[$skillId]['total_score'] += ($rec['relevance_score'] ?? 0) * $weight;
                if (!empty($rec['reason'])) {
                    $scoreMap[$skillId]['reason'][] = $rec['reason'];
                }
            }
        }
        
        // Sort by total score
        usort($scoreMap, function($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });
        
        // Format results
        return array_map(function($item) {
            return [
                'skill_id' => $item['skill_id'],
                'skill_name' => $item['skill_name'],
                'description' => $item['description'],
                'category' => $item['category'],
                'relevance_score' => $item['total_score'],
                'reason' => implode(', ', array_unique($item['reason']))
            ];
        }, $scoreMap);
    }
    
    /**
     * Calculate dynamic weights based on user context
     */
    private function calculateDynamicWeights($behaviors, $sessionContext) {
        $weights = [
            'collaborative' => 0.4,
            'content' => 0.35,
            'trending' => 0.15,
            'contextual' => 0.1
        ];
        
        // Adjust based on interaction count
        $interactionCount = count($behaviors);
        
        if ($interactionCount < 3) {
            // New user: more weight on trending and content
            $weights = [
                'collaborative' => 0.15,
                'content' => 0.35,
                'trending' => 0.35,
                'contextual' => 0.15
            ];
        } elseif ($interactionCount < 10) {
            // Growing user: balance
            $weights = [
                'collaborative' => 0.35,
                'content' => 0.35,
                'trending' => 0.2,
                'contextual' => 0.1
            ];
        }
        
        // Adjust based on session context
        if (!empty($sessionContext['explicit_search'])) {
            // User is searching - prioritize content-based
            $weights['content'] += 0.2;
            $weights['collaborative'] -= 0.1;
            $weights['trending'] -= 0.1;
        }
        
        return $weights;
    }
    
    /**
     * Combine strategy results with weights
     */
    private function combineStrategyResults($strategies, $weights, $limit) {
        $scoreMap = [];
        
        foreach ($strategies as $strategy => $recs) {
            $weight = $weights[$strategy] ?? 0;
            
            foreach ($recs as $rec) {
                $skillId = $rec['skill_id'];
                
                if (!isset($scoreMap[$skillId])) {
                    $scoreMap[$skillId] = [
                        'skill_id' => $skillId,
                        'total_score' => 0,
                        'reasons' => []
                    ];
                }
                
                $scoreMap[$skillId]['total_score'] += ($rec['relevance_score'] ?? 0) * $weight;
                if (!empty($rec['reason'])) {
                    $scoreMap[$skillId]['reasons'][] = $rec['reason'];
                }
            }
        }
        
        // Sort and format
        usort($scoreMap, function($a, $b) {
            return $b['total_score'] <=> $a['total_score'];
        });
        
        return array_slice(array_map(function($item) {
            return [
                'skill_id' => $item['skill_id'],
                'relevance_score' => $item['total_score'],
                'reason' => implode(', ', array_unique($item['reasons']))
            ];
        }, $scoreMap), 0, $limit);
    }
    
    /**
     * Get user preferences
     */
    private function getUserPreferences($userId) {
        // Could load from user profile or behavior analysis
        return [];
    }
    
    /**
     * Enrich recommendations with actual skill details
     */
    private function enrichWithSkillDetails($recommendations) {
        if (empty($recommendations)) {
            return [];
        }
        
        $skillsIndexFile = __DIR__ . '/../data/skills_index.json';
        
        if (!file_exists($skillsIndexFile)) {
            return $recommendations;
        }
        
        $data = json_decode(file_get_contents($skillsIndexFile), true);
        
        if (!$data || empty($data['skills'])) {
            return $recommendations;
        }
        
        // Create lookup map
        $skillsMap = [];
        foreach ($data['skills'] as $skill) {
            $skillsMap[$skill['id']] = $skill;
        }
        
        // Enrich each recommendation
        foreach ($recommendations as &$rec) {
            $skillId = $rec['skill_id'];
            
            if (isset($skillsMap[$skillId])) {
                $skill = $skillsMap[$skillId];
                $rec['skill_name'] = $skill['name'] ?? $rec['skill_name'];
                $rec['description'] = $skill['description'] ?? $rec['description'];
                $rec['category'] = $skill['categories'][0] ?? $skill['category'] ?? 'general';
                $rec['author'] = $skill['author'] ?? '';
                $rec['rating'] = $skill['rating'] ?? 0;
                $rec['downloads'] = $skill['downloads'] ?? 0;
            }
        }
        
        return $recommendations;
    }
    
    /**
     * Check if user preferences have been updated since cache
     */
    private function areUserPreferencesUpdated($userId, $cacheTime) {
        $recentBehaviors = $this->userBehaviorModel->getByUser($userId);
        
        foreach ($recentBehaviors as $behavior) {
            if ($behavior['timestamp'] > $cacheTime) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Update similarity matrices (for cron job)
     */
    public function updateSimilarities() {
        $this->similarityCalculator->updateUserSimilarities();
        $this->similarityCalculator->updateItemSimilarities();
    }
    
    /**
     * Get similar users for debugging/analytics
     */
    public function getSimilarUsers($userId, $limit = 10) {
        return $this->userSimilarityMatrix->getSimilarUsers($userId, 0.1, $limit);
    }
    
    /**
     * Get similar skills for a given skill
     */
    public function getSimilarSkills($skillId, $limit = 10) {
        return $this->itemSimilarityMatrix->getSimilarSkills($skillId, 0.1, $limit);
    }
}
?>
