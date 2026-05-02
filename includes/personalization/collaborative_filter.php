<?php
/**
 * CollaborativeFilter - Collaborative filtering implementation using user-based and item-based approaches
 */
require_once __DIR__ . '/matrix_operations.php';

class CollaborativeFilter
{
    private $userBehaviorModel;
    private $userSimilarityMatrix;
    private $userSkillMatrix;
    private $matrixOps;

    public function __construct($userBehaviorModel, $userSimilarityMatrix, $userSkillMatrix)
    {
        $this->userBehaviorModel = $userBehaviorModel;
        $this->userSimilarityMatrix = $userSimilarityMatrix;
        $this->userSkillMatrix = $userSkillMatrix;
        $this->matrixOps = new MatrixOperations();
    }

    /**
     * Get recommendations using user-based collaborative filtering
     */
    public function getRecommendations($userId, $limit = 10)
    {
        // Get similar users
        $similarUsers = $this->userSimilarityMatrix->getSimilarUsers($userId, 0.1, 20);
        
        if (empty($similarUsers)) {
            // If no similar users, fall back to popular items or content-based
            return $this->getFallbackRecommendations($userId, $limit);
        }

        // Get skills that similar users liked but this user hasn't interacted with
        $userInteractions = $this->userBehaviorModel->getByUser($userId);
        $userSkillIds = array_column($userInteractions, 'skill_id');
        
        $candidateSkills = [];
        foreach ($similarUsers as $similarUser) {
            $similarUserInteractions = $this->userBehaviorModel->getByUser($similarUser['user_id']);
            
            foreach ($similarUserInteractions as $interaction) {
                $skillId = $interaction['skill_id'];
                
                // Only consider skills the user hasn't interacted with yet
                if (!in_array($skillId, $userSkillIds)) {
                    if (!isset($candidateSkills[$skillId])) {
                        $candidateSkills[$skillId] = [
                            'skill_id' => $skillId,
                            'total_weighted_score' => 0,
                            'similarity_sum' => 0,
                            'count' => 0
                        ];
                    }
                    
                    // Calculate weighted score based on similarity and interaction value
                    $interactionValue = $interaction['action_value'] ?? 1; // Default to 1 if no value
                    $weight = $similarUser['similarity_score'] * $interactionValue;
                    
                    $candidateSkills[$skillId]['total_weighted_score'] += $weight;
                    $candidateSkills[$skillId]['similarity_sum'] += $similarUser['similarity_score'];
                    $candidateSkills[$skillId]['count']++;
                }
            }
        }

        // Calculate final scores
        $recommendations = [];
        foreach ($candidateSkills as $skillId => $data) {
            // Use weighted average
            $finalScore = $data['total_weighted_score'] / max($data['similarity_sum'], 1);
            
            $recommendations[] = [
                'skill_id' => $skillId,
                'relevance_score' => $finalScore,
                'reason' => 'Users similar to you liked this'
            ];
        }

        // Sort by relevance score (descending)
        usort($recommendations, function($a, $b) {
            return $b['relevance_score'] <=> $a['relevance_score'];
        });

        // Limit results
        $recommendations = array_slice($recommendations, 0, $limit);

        // Enhance with skill details (in a real implementation, you'd fetch from skill registry)
        foreach ($recommendations as &$rec) {
            $rec['skill_name'] = 'Skill ' . $rec['skill_id']; // Placeholder
            $rec['description'] = 'Description for skill ' . $rec['skill_id']; // Placeholder
            $rec['category'] = 'general'; // Placeholder
        }

        return $recommendations;
    }

    /**
     * Get fallback recommendations when no similar users are found
     */
    private function getFallbackRecommendations($userId, $limit = 10)
    {
        // For fallback, return popular skills or skills similar to ones the user already liked
        $userInteractions = $this->userBehaviorModel->getByUser($userId);
        
        if (empty($userInteractions)) {
            // If user has no interactions, return globally popular skills
            return $this->getPopularSkills($limit);
        } else {
            // If user has interactions, return skills similar to ones they liked
            return $this->getSimilarToLikedSkills($userId, $limit);
        }
    }

    /**
     * Get globally popular skills
     */
    private function getPopularSkills($limit = 10)
    {
        // In a real implementation, this would aggregate all user behaviors to find popular skills
        // For now, we'll return a placeholder list
        $recommendations = [];
        for ($i = 0; $i < $limit; $i++) {
            $recommendations[] = [
                'skill_id' => 'popular_skill_' . $i,
                'skill_name' => 'Popular Skill ' . $i,
                'description' => 'A popular skill based on community usage',
                'category' => 'popular',
                'relevance_score' => 0.8 - ($i * 0.05), // Decreasing relevance
                'reason' => 'Popular in the community'
            ];
        }
        return $recommendations;
    }

    /**
     * Get skills similar to ones the user liked
     */
    private function getSimilarToLikedSkills($userId, $limit = 10)
    {
        // This would require item-item similarity matrix
        // For now, we'll return a placeholder implementation
        $recommendations = [];
        for ($i = 0; $i < $limit; $i++) {
            $recommendations[] = [
                'skill_id' => 'similar_to_liked_' . $i,
                'skill_name' => 'Similar to Liked Skill ' . $i,
                'description' => 'Skills similar to ones you liked',
                'category' => 'similar',
                'relevance_score' => 0.7 - ($i * 0.05), // Decreasing relevance
                'reason' => 'Similar to skills you liked'
            ];
        }
        return $recommendations;
    }

    /**
     * Calculate user similarity using cosine similarity
     */
    public function calculateUserSimilarity($userId1, $userId2)
    {
        // Get interactions for both users
        $user1Interactions = $this->userBehaviorModel->getByUser($userId1);
        $user2Interactions = $this->userBehaviorModel->getByUser($userId2);

        // Create skill sets for both users
        $user1Skills = [];
        $user2Skills = [];

        foreach ($user1Interactions as $interaction) {
            $skillId = $interaction['skill_id'];
            $user1Skills[$skillId] = $interaction['action_value'] ?? 1;
        }

        foreach ($user2Interactions as $interaction) {
            $skillId = $interaction['skill_id'];
            $user2Skills[$skillId] = $interaction['action_value'] ?? 1;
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

        return $dotProduct / ($magnitude1 * $magnitude2);
    }
}