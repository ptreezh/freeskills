<?php
/**
 * SimilarityCalculator - Calculates user and item similarities for collaborative filtering
 */
class SimilarityCalculator
{
    private $userBehaviorModel;
    private $skillAttributesModel;
    private $userSimilarityMatrix;
    private $itemSimilarityMatrix;

    public function __construct($userBehaviorModel, $skillAttributesModel, $userSimilarityMatrix, $itemSimilarityMatrix)
    {
        $this->userBehaviorModel = $userBehaviorModel;
        $this->skillAttributesModel = $skillAttributesModel;
        $this->userSimilarityMatrix = $userSimilarityMatrix;
        $this->itemSimilarityMatrix = $itemSimilarityMatrix;
    }

    /**
     * Update user similarities based on behavior data
     */
    public function updateUserSimilarities()
    {
        // Get all users who have behavior data
        $allBehaviors = $this->userBehaviorModel->getAll();
        $users = [];
        
        foreach ($allBehaviors as $behavior) {
            if (!in_array($behavior['user_id'], $users)) {
                $users[] = $behavior['user_id'];
            }
        }
        
        // Calculate similarities between all pairs of users
        $userCount = count($users);
        for ($i = 0; $i < $userCount; $i++) {
            for ($j = $i + 1; $j < $userCount; $j++) {
                $user1 = $users[$i];
                $user2 = $users[$j];
                
                // Calculate similarity between user1 and user2
                $similarity = $this->calculateUserSimilarity($user1, $user2);
                
                // Store the similarity
                $this->userSimilarityMatrix->setSimilarity($user1, $user2, $similarity);
            }
        }
    }

    /**
     * Calculate similarity between two users using cosine similarity
     */
    private function calculateUserSimilarity($userId1, $userId2)
    {
        // Get interactions for both users
        $user1Interactions = $this->userBehaviorModel->getByUser($userId1);
        $user2Interactions = $this->userBehaviorModel->getByUser($userId2);

        // Create skill interaction vectors for both users
        $user1Skills = [];
        $user2Skills = [];

        foreach ($user1Interactions as $interaction) {
            $skillId = $interaction['skill_id'];
            // Use action value or default to 1, with different weights for different actions
            $user1Skills[$skillId] = $this->getInteractionWeight($interaction);
        }

        foreach ($user2Interactions as $interaction) {
            $skillId = $interaction['skill_id'];
            $user2Skills[$skillId] = $this->getInteractionWeight($interaction);
        }

        // Find common skills
        $commonSkills = array_intersect_key($user1Skills, $user2Skills);

        if (count($commonSkills) === 0) {
            return 0; // No common skills, so no similarity
        }

        // Calculate cosine similarity
        $dotProduct = 0;
        $magnitude1 = 0;
        $magnitude2 = 0;

        foreach ($commonSkills as $skillId => $value) {
            $dotProduct += $user1Skills[$skillId] * $user2Skills[$skillId];
        }

        foreach ($user1Skills as $value) {
            $magnitude1 += $value * $value;
        }

        foreach ($user2Skills as $value) {
            $magnitude2 += $value * $value;
        }

        $magnitude1 = sqrt($magnitude1);
        $magnitude2 = sqrt($magnitude2);

        if ($magnitude1 == 0 || $magnitude2 == 0) {
            return 0;
        }

        $cosineSimilarity = $dotProduct / ($magnitude1 * $magnitude2);
        
        // Ensure similarity is between 0 and 1
        return max(0, min(1, $cosineSimilarity));
    }

    /**
     * Get weighted value for an interaction based on action type
     */
    private function getInteractionWeight($interaction)
    {
        $actionType = $interaction['action_type'];
        $actionValue = $interaction['action_value'] ?? 1;
        
        // Different actions have different weights
        $actionWeights = [
            'bookmark' => 1.0,
            'like' => 0.8,
            'dislike' => -0.8,
            'view' => 0.2,
            'time_spent' => 0.3 // This would be adjusted based on actual time spent
        ];
        
        $weight = $actionWeights[$actionType] ?? 0.1;
        return $weight * $actionValue;
    }

    /**
     * Update item similarities based on skill attributes
     */
    public function updateItemSimilarities()
    {
        // Get all skills with attributes
        $allSkills = $this->getAllSkillsWithAttributes();
        $skillIds = array_keys($allSkills);
        
        // Calculate similarities between all pairs of skills
        $skillCount = count($skillIds);
        for ($i = 0; $i < $skillCount; $i++) {
            for ($j = $i + 1; $j < $skillCount; $j++) {
                $skill1Id = $skillIds[$i];
                $skill2Id = $skillIds[$j];
                
                // Calculate similarity between skill1 and skill2
                $similarity = $this->calculateItemSimilarity($allSkills[$skill1Id], $allSkills[$skill2Id]);
                
                // Store the similarity
                $this->itemSimilarityMatrix->setSimilarity($skill1Id, $skill2Id, $similarity);
            }
        }
    }

    /**
     * Calculate similarity between two items based on their attributes
     */
    private function calculateItemSimilarity($skill1, $skill2)
    {
        // Calculate similarity based on tags
        $tagSimilarity = $this->calculateTagSimilarity($skill1['tags'], $skill2['tags']);
        
        // Calculate similarity based on category
        $categorySimilarity = $skill1['category'] === $skill2['category'] ? 1.0 : 0.0;
        
        // Calculate similarity based on other attributes if available
        $attributeSimilarity = $this->calculateAttributeSimilarity($skill1, $skill2);
        
        // Weighted combination of different similarity measures
        $finalSimilarity = 0.5 * $tagSimilarity + 0.3 * $categorySimilarity + 0.2 * $attributeSimilarity;
        
        return $finalSimilarity;
    }

    /**
     * Calculate similarity based on tags using Jaccard similarity
     */
    private function calculateTagSimilarity($tags1, $tags2)
    {
        if (empty($tags1) && empty($tags2)) {
            return 1.0; // Both have no tags, so they're similar in that way
        }
        
        if (empty($tags1) || empty($tags2)) {
            return 0.0; // One has tags, the other doesn't
        }
        
        $intersection = array_intersect($tags1, $tags2);
        $union = array_unique(array_merge($tags1, $tags2));
        
        if (empty($union)) {
            return 0.0;
        }
        
        return count($intersection) / count($union);
    }

    /**
     * Calculate similarity based on other attributes
     */
    private function calculateAttributeSimilarity($skill1, $skill2)
    {
        // For now, we'll just return 0.5 as a default
        // In a more sophisticated implementation, we would compare
        // other attributes like description, functionality, etc.
        return 0.5;
    }

    /**
     * Get all skills with their attributes
     */
    private function getAllSkillsWithAttributes()
    {
        // In a real implementation, this would fetch from the skill registry
        // For now, we'll return an empty array as a placeholder
        // The actual implementation would need to access the skill registry
        return [];
    }
}