<?php
/**
 * ContentBasedFilter - Content-based filtering implementation using skill attributes and user preferences
 */
class ContentBasedFilter
{
    private $userBehaviorModel;
    private $skillAttributesModel;

    public function __construct($userBehaviorModel, $skillAttributesModel)
    {
        $this->userBehaviorModel = $userBehaviorModel;
        $this->skillAttributesModel = $skillAttributesModel;
    }

    /**
     * Get recommendations using content-based filtering
     */
    public function getRecommendations($userId, $limit = 10)
    {
        // Get user's behavior to understand their preferences
        $userBehaviors = $this->userBehaviorModel->getByUser($userId);
        
        if (empty($userBehaviors)) {
            // If user has no behavior, return popular skills
            return $this->getPopularSkills($limit);
        }

        // Calculate user profile based on their interactions
        $userProfile = $this->calculateUserProfile($userId, $userBehaviors);
        
        // Get all skills to compare against user profile
        // In a real implementation, we'd have a skill registry to pull from
        // For now, we'll create a mock list of skills
        $allSkills = $this->getAllSkills();
        
        // Calculate similarity between user profile and each skill
        $skillScores = [];
        foreach ($allSkills as $skill) {
            $similarity = $this->calculateSkillSimilarity($userProfile, $skill);
            $skillScores[] = [
                'skill' => $skill,
                'similarity' => $similarity
            ];
        }
        
        // Sort by similarity score (descending)
        usort($skillScores, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });
        
        // Format recommendations
        $recommendations = [];
        foreach (array_slice($skillScores, 0, $limit) as $scoredSkill) {
            $skill = $scoredSkill['skill'];
            $recommendations[] = [
                'skill_id' => $skill['skill_id'],
                'skill_name' => $skill['name'],
                'description' => $skill['description'],
                'category' => $skill['category'],
                'relevance_score' => $scoredSkill['similarity'],
                'reason' => 'Matches your preferences based on previous interactions'
            ];
        }
        
        return $recommendations;
    }

    /**
     * Calculate user profile based on their behavior
     */
    private function calculateUserProfile($userId, $behaviors)
    {
        $profile = [
            'categories' => [],
            'tags' => [],
            'preferred_features' => [],
            'interaction_weights' => []
        ];
        
        // Calculate weights based on interaction types and frequency
        foreach ($behaviors as $behavior) {
            $skillId = $behavior['skill_id'];
            $actionType = $behavior['action_type'];
            $actionValue = $behavior['action_value'] ?? 1;
            
            // Get skill attributes to understand what the user liked
            $skillAttributes = $this->skillAttributesModel->getBySkill($skillId);
            
            if ($skillAttributes) {
                // Weight based on action type and value
                $weight = $this->getActionWeight($actionType) * $actionValue;
                
                // Add categories to profile
                if (!isset($profile['categories'][$skillAttributes['category']])) {
                    $profile['categories'][$skillAttributes['category']] = 0;
                }
                $profile['categories'][$skillAttributes['category']] += $weight;
                
                // Add tags to profile
                foreach ($skillAttributes['tags'] as $tag) {
                    if (!isset($profile['tags'][$tag])) {
                        $profile['tags'][$tag] = 0;
                    }
                    $profile['tags'][$tag] += $weight;
                }
            }
            
            // Store interaction weights
            if (!isset($profile['interaction_weights'][$skillId])) {
                $profile['interaction_weights'][$skillId] = 0;
            }
            $profile['interaction_weights'][$skillId] += $weight;
        }
        
        // Normalize the profile values
        $profile['categories'] = $this->normalizeWeights($profile['categories']);
        $profile['tags'] = $this->normalizeWeights($profile['tags']);
        
        return $profile;
    }

    /**
     * Get weight for different action types
     */
    private function getActionWeight($actionType)
    {
        $weights = [
            'bookmark' => 1.0,
            'like' => 0.8,
            'view' => 0.3,
            'time_spent' => 0.5 // This would be adjusted based on actual time spent
        ];
        
        return $weights[$actionType] ?? 0.1;
    }

    /**
     * Normalize weights to be between 0 and 1
     */
    private function normalizeWeights($weights)
    {
        if (empty($weights)) {
            return $weights;
        }
        
        $maxWeight = max($weights);
        if ($maxWeight == 0) {
            return $weights;
        }
        
        $normalized = [];
        foreach ($weights as $key => $value) {
            $normalized[$key] = $value / $maxWeight;
        }
        
        return $normalized;
    }

    /**
     * Calculate similarity between user profile and a skill
     */
    private function calculateSkillSimilarity($userProfile, $skill)
    {
        $similarity = 0;
        $totalWeight = 0;
        
        // Check category match
        if (isset($userProfile['categories'][$skill['category']])) {
            $similarity += $userProfile['categories'][$skill['category']] * 0.4; // 40% weight
            $totalWeight += 0.4;
        }
        
        // Check tag matches
        foreach ($skill['tags'] as $tag) {
            if (isset($userProfile['tags'][$tag])) {
                $similarity += $userProfile['tags'][$tag] * 0.6 / count($skill['tags']); // 60% weight distributed among tags
            }
        }
        $totalWeight += 0.6;
        
        // If no matches, return 0
        if ($totalWeight == 0) {
            return 0;
        }
        
        return min($similarity / $totalWeight, 1.0); // Normalize to 0-1 range
    }

    /**
     * Get all skills (mock implementation)
     */
    private function getAllSkills()
    {
        // In a real implementation, this would fetch from the skill registry
        // For now, we'll return a mock list of skills
        return [
            [
                'skill_id' => 'skill_1',
                'name' => 'Code Formatter',
                'description' => 'Formats code according to specified standards',
                'category' => 'development',
                'tags' => ['formatting', 'code-quality', 'linting']
            ],
            [
                'skill_id' => 'skill_2',
                'name' => 'API Client',
                'description' => 'Makes HTTP requests to REST APIs',
                'category' => 'development',
                'tags' => ['http', 'rest', 'api']
            ],
            [
                'skill_id' => 'skill_3',
                'name' => 'Data Visualizer',
                'description' => 'Creates charts and graphs from data',
                'category' => 'data',
                'tags' => ['visualization', 'charts', 'graphs']
            ],
            [
                'skill_id' => 'skill_4',
                'name' => 'Text Summarizer',
                'description' => 'Summarizes long text documents',
                'category' => 'nlp',
                'tags' => ['nlp', 'summarization', 'text']
            ],
            [
                'skill_id' => 'skill_5',
                'name' => 'Image Processor',
                'description' => 'Processes and manipulates images',
                'category' => 'media',
                'tags' => ['image', 'processing', 'manipulation']
            ],
            [
                'skill_id' => 'skill_6',
                'name' => 'Database Query',
                'description' => 'Executes queries on databases',
                'category' => 'development',
                'tags' => ['database', 'sql', 'query']
            ],
            [
                'skill_id' => 'skill_7',
                'name' => 'File Converter',
                'description' => 'Converts files between different formats',
                'category' => 'utilities',
                'tags' => ['conversion', 'files', 'format']
            ],
            [
                'skill_id' => 'skill_8',
                'name' => 'Security Scanner',
                'description' => 'Scans for security vulnerabilities',
                'category' => 'security',
                'tags' => ['security', 'scanning', 'vulnerability']
            ]
        ];
    }

    /**
     * Get popular skills when user has no behavior
     */
    private function getPopularSkills($limit = 10)
    {
        // Return top skills by popularity
        $allSkills = $this->getAllSkills();
        $recommendations = [];
        
        // For this mock, just return the first N skills with high relevance
        for ($i = 0; $i < min($limit, count($allSkills)); $i++) {
            $skill = $allSkills[$i];
            $recommendations[] = [
                'skill_id' => $skill['skill_id'],
                'skill_name' => $skill['name'],
                'description' => $skill['description'],
                'category' => $skill['category'],
                'relevance_score' => 0.9 - ($i * 0.05), // Slightly decreasing score
                'reason' => 'Popular in the community'
            ];
        }
        
        return $recommendations;
    }
}