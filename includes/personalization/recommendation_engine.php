<?php
/**
 * RecommendationEngine - Core recommendation algorithm implementation using collaborative filtering with content-based hybrid approach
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

class RecommendationEngine
{
    private $userBehaviorModel;
    private $skillAttributesModel;
    private $userSimilarityMatrix;
    private $itemSimilarityMatrix;
    private $userSkillMatrix;
    private $recommendationCache;
    private $collaborativeFilter;
    private $contentBasedFilter;
    private $similarityCalculator;

    public function __construct()
    {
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
     * Get recommendations for a user using the hybrid approach
     */
    public function getRecommendations($userId, $limit = 10, $algorithm = 'hybrid')
    {
        // Check if recommendations are cached
        $cached = $this->recommendationCache->getRecommendations($userId);
        if ($cached && !$this->areUserPreferencesUpdated($userId, $cached['generated_at'])) {
            return [
                'recommendations' => $cached['recommendations'],
                'algorithm_used' => $cached['algorithm_used'],
                'cache_hit' => true
            ];
        }

        $recommendations = [];

        switch ($algorithm) {
            case 'collaborative':
                $recommendations = $this->collaborativeFilter->getRecommendations($userId, $limit);
                break;
            case 'content_based':
                $recommendations = $this->contentBasedFilter->getRecommendations($userId, $limit);
                break;
            case 'hybrid':
            default:
                $recommendations = $this->getHybridRecommendations($userId, $limit);
                break;
        }

        // Cache the recommendations
        $this->recommendationCache->setRecommendations($userId, $recommendations, $algorithm);

        return [
            'recommendations' => $recommendations,
            'algorithm_used' => $algorithm,
            'cache_hit' => false
        ];
    }

    /**
     * Get hybrid recommendations combining collaborative and content-based filtering
     */
    private function getHybridRecommendations($userId, $limit = 10)
    {
        // Get user's behavior to determine which algorithm to favor
        $userBehaviors = $this->userBehaviorModel->getByUser($userId);
        $interactionCount = count($userBehaviors);
        
        // If user has few interactions, rely more on content-based filtering (cold start problem)
        if ($interactionCount < 5) {
            return $this->contentBasedFilter->getRecommendations($userId, $limit);
        }
        
        // Otherwise, use a weighted hybrid approach
        $collabReco = $this->collaborativeFilter->getRecommendations($userId, $limit * 2);
        $contentReco = $this->contentBasedFilter->getRecommendations($userId, $limit * 2);
        
        // Combine and rank recommendations
        $combinedReco = $this->combineRecommendations($collabReco, $contentReco, $userId);
        
        return array_slice($combinedReco, 0, $limit);
    }

    /**
     * Combine recommendations from different algorithms
     */
    private function combineRecommendations($collaborativeReco, $contentReco, $userId)
    {
        // Create a map of skill_id to aggregated score
        $scoreMap = [];
        
        // Add scores from collaborative filtering (weight: 0.5)
        foreach ($collaborativeReco as $rec) {
            $skillId = $rec['skill_id'];
            if (!isset($scoreMap[$skillId])) {
                $scoreMap[$skillId] = [
                    'skill_id' => $skillId,
                    'skill_name' => $rec['skill_name'] ?? '',
                    'description' => $rec['description'] ?? '',
                    'category' => $rec['category'] ?? '',
                    'collaborative_score' => 0,
                    'content_score' => 0,
                    'final_score' => 0,
                    'reason' => []
                ];
            }
            
            $scoreMap[$skillId]['collaborative_score'] = $rec['relevance_score'] ?? 0;
            $scoreMap[$skillId]['final_score'] += ($rec['relevance_score'] ?? 0) * 0.5;
            $scoreMap[$skillId]['reason'][] = 'Similar users liked this';
        }
        
        // Add scores from content-based filtering (weight: 0.5)
        foreach ($contentReco as $rec) {
            $skillId = $rec['skill_id'];
            if (!isset($scoreMap[$skillId])) {
                $scoreMap[$skillId] = [
                    'skill_id' => $skillId,
                    'skill_name' => $rec['skill_name'] ?? '',
                    'description' => $rec['description'] ?? '',
                    'category' => $rec['category'] ?? '',
                    'collaborative_score' => 0,
                    'content_score' => 0,
                    'final_score' => 0,
                    'reason' => []
                ];
            }
            
            $scoreMap[$skillId]['content_score'] = $rec['relevance_score'] ?? 0;
            $scoreMap[$skillId]['final_score'] += ($rec['relevance_score'] ?? 0) * 0.5;
            $scoreMap[$skillId]['reason'][] = $rec['reason'] ?? 'Content matches your preferences';
        }
        
        // Convert map to array and sort by final score
        $recommendations = array_values($scoreMap);
        usort($recommendations, function($a, $b) {
            return $b['final_score'] <=> $a['final_score'];
        });
        
        // Format the results
        $formattedReco = [];
        foreach ($recommendations as $rec) {
            $formattedReco[] = [
                'skill_id' => $rec['skill_id'],
                'skill_name' => $rec['skill_name'],
                'description' => $rec['description'],
                'category' => $rec['category'],
                'relevance_score' => $rec['final_score'],
                'reason' => implode(', ', $rec['reason']),
                'algorithm_used' => 'hybrid'
            ];
        }
        
        return $formattedReco;
    }

    /**
     * Check if user preferences have been updated since cache was generated
     */
    private function areUserPreferencesUpdated($userId, $cacheTime)
    {
        $recentBehaviors = $this->userBehaviorModel->getByUser($userId);
        foreach ($recentBehaviors as $behavior) {
            if ($behavior['timestamp'] > $cacheTime) {
                return true;
            }
        }
        return false;
    }

    /**
     * Update similarity matrices (should be run periodically)
     */
    public function updateSimilarities()
    {
        $this->similarityCalculator->updateUserSimilarities();
        $this->similarityCalculator->updateItemSimilarities();
    }

    /**
     * Get similar users for a given user
     */
    public function getSimilarUsers($userId, $limit = 10)
    {
        return $this->userSimilarityMatrix->getSimilarUsers($userId, 0.1, $limit);
    }

    /**
     * Get similar skills for a given skill
     */
    public function getSimilarSkills($skillId, $limit = 10)
    {
        return $this->itemSimilarityMatrix->getSimilarSkills($skillId, 0.1, $limit);
    }
}