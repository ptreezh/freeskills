<?php
/**
 * PersonalizationService - Service layer for personalization features
 */
require_once __DIR__ . '/../personalization/recommendation_engine.php';
require_once __DIR__ . '/../personalization/user_behavior_tracker.php';

class PersonalizationService
{
    private $recommendationEngine;
    private $userBehaviorTracker;

    public function __construct()
    {
        $this->recommendationEngine = new RecommendationEngine();
        $this->userBehaviorTracker = new UserBehaviorTracker();
    }

    /**
     * Get personalized recommendations for a user
     */
    public function getRecommendations($userId, $limit = 10, $algorithm = 'hybrid')
    {
        return $this->recommendationEngine->getRecommendations($userId, $limit, $algorithm);
    }

    /**
     * Record a user behavior
     */
    public function recordUserBehavior($userId, $skillId, $actionType, $actionValue = null, $metadata = [])
    {
        return $this->userBehaviorTracker->recordAction($userId, $skillId, $actionType, $actionValue, $metadata);
    }

    /**
     * Record a bookmark
     */
    public function recordBookmark($userId, $skillId, $metadata = [])
    {
        return $this->userBehaviorTracker->recordBookmark($userId, $skillId, $metadata);
    }

    /**
     * Record a like
     */
    public function recordLike($userId, $skillId, $metadata = [])
    {
        return $this->userBehaviorTracker->recordLike($userId, $skillId, $metadata);
    }

    /**
     * Get user's behavior history
     */
    public function getUserBehavior($userId)
    {
        return $this->userBehaviorTracker->getUserBehavior($userId);
    }

    /**
     * Get user's bookmarks
     */
    public function getUserBookmarks($userId)
    {
        return $this->userBehaviorTracker->getUserBookmarks($userId);
    }

    /**
     * Update similarity matrices (should be run periodically)
     */
    public function updateSimilarities()
    {
        $this->recommendationEngine->updateSimilarities();
    }

    /**
     * Get similar users for a given user
     */
    public function getSimilarUsers($userId, $limit = 10)
    {
        return $this->recommendationEngine->getSimilarUsers($userId, $limit);
    }

    /**
     * Get similar skills for a given skill
     */
    public function getSimilarSkills($skillId, $limit = 10)
    {
        return $this->recommendationEngine->getSimilarSkills($skillId, $limit);
    }

    /**
     * Get personalization settings for a user
     */
    public function getPersonalizationSettings($userId)
    {
        // In a real implementation, this would fetch from the PersonalizationSettings model
        // For now, we'll return default settings
        return [
            'user_id' => $userId,
            'recommendation_preferences' => [
                'weight_collaborative' => 0.5,
                'weight_content_based' => 0.5,
                'min_interactions_for_collab' => 5
            ],
            'interface_customizations' => [],
            'privacy_settings' => [
                'allow_collaborative_filtering' => true,
                'allow_data_sharing' => false
            ],
            'last_updated' => time()
        ];
    }

    /**
     * Update personalization settings for a user
     */
    public function updatePersonalizationSettings($userId, $settings)
    {
        // In a real implementation, this would update the PersonalizationSettings model
        // For now, we'll just return success
        return true;
    }
}