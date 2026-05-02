<?php
/**
 * User Evaluation Service for FreeAgentSkills.com
 * 
 * This service manages community feedback and validation for skills.
 */

class UserEvaluationService 
{
    private $evaluationsFile;
    
    public function __construct() 
    {
        $this->evaluationsFile = __DIR__ . '/../data/user_evaluations.json';
        
        // Ensure the evaluations file exists
        $this->ensureEvaluationsFileExists();
    }
    
    /**
     * Ensure the evaluations file exists with proper structure
     */
    private function ensureEvaluationsFileExists() 
    {
        if (!file_exists($this->evaluationsFile)) {
            $defaultData = [
                'user_evaluations' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->evaluationsFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * Submit a user evaluation for a skill
     */
    public function submitEvaluation($skillId, $userId, $rating, $reviewText = '', $usageReports = []) 
    {
        // Validate inputs
        if (!is_numeric($rating) || $rating < 1 || $rating > 5) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'INVALID_RATING',
                    'message' => 'Rating must be between 1 and 5'
                ]
            ];
        }
        
        if (empty($skillId) || empty($userId)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'MISSING_REQUIRED_FIELDS',
                    'message' => 'skillId and userId are required'
                ]
            ];
        }
        
        // Create the evaluation record
        $evaluation = [
            'id' => uniqid('eval_'),
            'skill_id' => $skillId,
            'user_id' => $userId,
            'rating' => (int)$rating,
            'review_text' => $reviewText,
            'usage_reports' => $usageReports,
            'reported_issues' => [],
            'evaluation_date' => date('c'),
            'helpful_count' => 0,
            'status' => 'active' // Active, flagged, removed
        ];
        
        // Load existing evaluations
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        
        // Check if user has already evaluated this skill
        foreach ($evaluationsData['user_evaluations'] as $existingEval) {
            if ($existingEval['user_id'] === $userId && $existingEval['skill_id'] === $skillId) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'DUPLICATE_EVALUATION',
                        'message' => 'User has already evaluated this skill'
                    ]
                ];
            }
        }
        
        // Add the new evaluation
        $evaluationsData['user_evaluations'][] = $evaluation;
        $evaluationsData['metadata']['last_updated'] = date('c');
        $evaluationsData['metadata']['total_count'] = count($evaluationsData['user_evaluations']);
        
        // Save the updated evaluations
        file_put_contents($this->evaluationsFile, json_encode($evaluationsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Update the skill's rating in the main skills file
        $this->updateSkillRating($skillId);
        
        return [
            'success' => true,
            'evaluation' => $evaluation,
            'message' => 'Evaluation submitted successfully'
        ];
    }
    
    /**
     * Get all evaluations for a specific skill
     */
    public function getSkillEvaluations($skillId, $limit = 10, $offset = 0) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        $allEvaluations = $evaluationsData['user_evaluations'];
        
        // Filter evaluations for the specific skill
        $skillEvaluations = array_filter($allEvaluations, function($eval) use ($skillId) {
            return $eval['skill_id'] === $skillId && $eval['status'] === 'active';
        });
        
        // Sort by evaluation date (newest first)
        usort($skillEvaluations, function($a, $b) {
            return strtotime($b['evaluation_date']) - strtotime($a['evaluation_date']);
        });
        
        // Apply pagination
        $paginatedEvaluations = array_slice($skillEvaluations, $offset, $limit);
        
        return [
            'success' => true,
            'evaluations' => $paginatedEvaluations,
            'total_count' => count($skillEvaluations),
            'returned_count' => count($paginatedEvaluations)
        ];
    }
    
    /**
     * Get average rating for a skill
     */
    public function getSkillRating($skillId) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        $skillEvaluations = array_filter($evaluationsData['user_evaluations'], function($eval) use ($skillId) {
            return $eval['skill_id'] === $skillId && $eval['status'] === 'active';
        });
        
        if (empty($skillEvaluations)) {
            return [
                'success' => true,
                'average_rating' => 0,
                'total_reviews' => 0
            ];
        }
        
        $totalRating = array_sum(array_column($skillEvaluations, 'rating'));
        $avgRating = $totalRating / count($skillEvaluations);
        
        return [
            'success' => true,
            'average_rating' => round($avgRating, 2),
            'total_reviews' => count($skillEvaluations)
        ];
    }
    
    /**
     * Update skill rating in the main skills file
     */
    private function updateSkillRating($skillId) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return false;
        }
        
        $skillsData = json_decode(file_get_contents($skillsFile), true);
        
        // Find the skill to update
        $skillIndex = null;
        foreach ($skillsData['skills'] as $index => $skill) {
            if ($skill['id'] === $skillId) {
                $skillIndex = $index;
                break;
            }
        }
        
        if ($skillIndex === null) {
            return false; // Skill not found
        }
        
        // Calculate new rating
        $ratingData = $this->getSkillRating($skillId);
        $newRating = $ratingData['average_rating'];
        
        // Update the skill's rating
        $skillsData['skills'][$skillIndex]['rating'] = $newRating;
        $skillsData['skills'][$skillIndex]['reviews_count'] = $ratingData['total_reviews'];
        $skillsData['skills'][$skillIndex]['updated_at'] = date('c');
        
        // Save the updated skills data
        file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return true;
    }
    
    /**
     * Flag an evaluation as inappropriate
     */
    public function flagEvaluation($evaluationId, $userId, $reason) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        
        $evaluationIndex = null;
        foreach ($evaluationsData['user_evaluations'] as $index => $eval) {
            if ($eval['id'] === $evaluationId) {
                $evaluationIndex = $index;
                break;
            }
        }
        
        if ($evaluationIndex === null) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'EVALUATION_NOT_FOUND',
                    'message' => 'Evaluation not found'
                ]
            ];
        }
        
        // Add the flag to the evaluation
        if (!isset($evaluationsData['user_evaluations'][$evaluationIndex]['flags'])) {
            $evaluationsData['user_evaluations'][$evaluationIndex]['flags'] = [];
        }
        
        $flag = [
            'user_id' => $userId,
            'reason' => $reason,
            'flagged_at' => date('c')
        ];
        
        $evaluationsData['user_evaluations'][$evaluationIndex]['flags'][] = $flag;
        
        // If the evaluation has received multiple flags, consider marking it as flagged
        if (count($evaluationsData['user_evaluations'][$evaluationIndex]['flags']) >= 3) {
            $evaluationsData['user_evaluations'][$evaluationIndex]['status'] = 'flagged';
        }
        
        $evaluationsData['metadata']['last_updated'] = date('c');
        
        // Save the updated evaluations
        file_put_contents($this->evaluationsFile, json_encode($evaluationsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Evaluation flagged successfully'
        ];
    }
    
    /**
     * Mark an evaluation as helpful
     */
    public function markEvaluationHelpful($evaluationId, $userId) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        
        $evaluationIndex = null;
        foreach ($evaluationsData['user_evaluations'] as $index => $eval) {
            if ($eval['id'] === $evaluationId) {
                $evaluationIndex = $index;
                break;
            }
        }
        
        if ($evaluationIndex === null) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'EVALUATION_NOT_FOUND',
                    'message' => 'Evaluation not found'
                ]
            ];
        }
        
        // Increment helpful count
        $evaluationsData['user_evaluations'][$evaluationIndex]['helpful_count']++;
        
        // Record that this user found it helpful (to prevent duplicate votes)
        if (!isset($evaluationsData['user_evaluations'][$evaluationIndex]['helpful_votes'])) {
            $evaluationsData['user_evaluations'][$evaluationIndex]['helpful_votes'] = [];
        }
        
        $evaluationsData['user_evaluations'][$evaluationIndex]['helpful_votes'][] = [
            'user_id' => $userId,
            'voted_at' => date('c')
        ];
        
        $evaluationsData['metadata']['last_updated'] = date('c');
        
        // Save the updated evaluations
        file_put_contents($this->evaluationsFile, json_encode($evaluationsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Evaluation marked as helpful'
        ];
    }
    
    /**
     * Get community validation score for a skill
     */
    public function getCommunityValidationScore($skillId) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        $skillEvaluations = array_filter($evaluationsData['user_evaluations'], function($eval) use ($skillId) {
            return $eval['skill_id'] === $skillId && $eval['status'] === 'active';
        });
        
        if (empty($skillEvaluations)) {
            return [
                'success' => true,
                'validation_score' => 0,
                'total_evaluations' => 0,
                'breakdown' => [
                    'positive' => 0,
                    'neutral' => 0,
                    'negative' => 0
                ]
            ];
        }
        
        $totalEvaluations = count($skillEvaluations);
        $positiveCount = 0;
        $neutralCount = 0;
        $negativeCount = 0;
        $totalRating = 0;
        
        foreach ($skillEvaluations as $eval) {
            $rating = $eval['rating'];
            $totalRating += $rating;
            
            if ($rating >= 4) {
                $positiveCount++;
            } elseif ($rating === 3) {
                $neutralCount++;
            } else {
                $negativeCount++;
            }
        }
        
        // Calculate weighted validation score (0-100 scale)
        $avgRating = $totalRating / $totalEvaluations;
        $validationScore = ($avgRating / 5) * 100; // Convert 5-star to 100-point scale
        
        // Adjust based on number of evaluations (more evaluations = higher confidence)
        $confidenceMultiplier = min(1.0, log10($totalEvaluations + 1) / 2); // Max confidence at 100+ reviews
        $validationScore *= $confidenceMultiplier;
        
        return [
            'success' => true,
            'validation_score' => round($validationScore, 2),
            'total_evaluations' => $totalEvaluations,
            'breakdown' => [
                'positive' => $positiveCount,
                'neutral' => $neutralCount,
                'negative' => $negativeCount
            ],
            'average_rating' => round($avgRating, 2)
        ];
    }
    
    /**
     * Get top-rated skills based on community validation
     */
    public function getTopRatedSkills($limit = 10) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        $allEvaluations = $evaluationsData['user_evaluations'];
        
        // Group evaluations by skill ID
        $skillEvaluations = [];
        foreach ($allEvaluations as $eval) {
            if ($eval['status'] === 'active') {
                $skillId = $eval['skill_id'];
                if (!isset($skillEvaluations[$skillId])) {
                    $skillEvaluations[$skillId] = [];
                }
                $skillEvaluations[$skillId][] = $eval;
            }
        }
        
        // Calculate average rating for each skill
        $skillRatings = [];
        foreach ($skillEvaluations as $skillId => $evals) {
            $totalRating = array_sum(array_column($evals, 'rating'));
            $avgRating = $totalRating / count($evals);
            $skillRatings[$skillId] = [
                'skill_id' => $skillId,
                'average_rating' => $avgRating,
                'total_reviews' => count($evals),
                'positive_reviews' => count(array_filter($evals, function($eval) { return $eval['rating'] >= 4; })),
                'negative_reviews' => count(array_filter($evals, function($eval) { return $eval['rating'] <= 2; }))
            ];
        }
        
        // Sort by average rating (descending) and then by review count (descending)
        usort($skillRatings, function($a, $b) {
            if ($a['average_rating'] === $b['average_rating']) {
                return $b['total_reviews'] <=> $a['total_reviews']; // Sort by review count if ratings are equal
            }
            return $b['average_rating'] <=> $a['average_rating']; // Sort by rating descending
        });
        
        // Return top skills
        $topSkills = array_slice($skillRatings, 0, $limit);
        
        return [
            'success' => true,
            'top_rated_skills' => $topSkills,
            'limit' => $limit
        ];
    }
    
    /**
     * Get trending skills based on recent evaluations
     */
    public function getTrendingSkills($limit = 10, $days = 7) 
    {
        $evaluationsData = json_decode(file_get_contents($this->evaluationsFile), true);
        $allEvaluations = $evaluationsData['user_evaluations'];
        
        // Filter for recent evaluations
        $recentDate = new DateTime("-{$days} days");
        $recentEvaluations = array_filter($allEvaluations, function($eval) use ($recentDate) {
            $evalDate = new DateTime($eval['evaluation_date']);
            return $evalDate >= $recentDate && $eval['status'] === 'active';
        });
        
        // Group by skill ID and calculate metrics
        $skillMetrics = [];
        foreach ($recentEvaluations as $eval) {
            $skillId = $eval['skill_id'];
            if (!isset($skillMetrics[$skillId])) {
                $skillMetrics[$skillId] = [
                    'skill_id' => $skillId,
                    'recent_reviews' => 0,
                    'recent_positive_reviews' => 0,
                    'recent_negative_reviews' => 0,
                    'recent_avg_rating' => 0,
                    'recent_total_rating' => 0
                ];
            }
            
            $skillMetrics[$skillId]['recent_reviews']++;
            $skillMetrics[$skillId]['recent_total_rating'] += $eval['rating'];
            
            if ($eval['rating'] >= 4) {
                $skillMetrics[$skillId]['recent_positive_reviews']++;
            } elseif ($eval['rating'] <= 2) {
                $skillMetrics[$skillId]['recent_negative_reviews']++;
            }
        }
        
        // Calculate averages
        foreach ($skillMetrics as &$metrics) {
            if ($metrics['recent_reviews'] > 0) {
                $metrics['recent_avg_rating'] = $metrics['recent_total_rating'] / $metrics['recent_reviews'];
            }
        }
        
        // Sort by recent activity and positive sentiment
        usort($skillMetrics, function($a, $b) {
            // Primary sort: by recent average rating
            if ($a['recent_avg_rating'] !== $b['recent_avg_rating']) {
                return $b['recent_avg_rating'] <=> $a['recent_avg_rating'];
            }
            // Secondary sort: by number of recent reviews
            return $b['recent_reviews'] <=> $a['recent_reviews'];
        });
        
        // Return top trending skills
        $trendingSkills = array_slice($skillMetrics, 0, $limit);
        
        return [
            'success' => true,
            'trending_skills' => $trendingSkills,
            'limit' => $limit,
            'days' => $days
        ];
    }
}

// Example usage:
/*
$evaluationService = new UserEvaluationService();

// Submit an evaluation
$result = $evaluationService->submitEvaluation('skill_123', 'user_456', 4, 'Great skill, works as expected!', []);
print_r($result);

// Get skill evaluations
$evaluations = $evaluationService->getSkillEvaluations('skill_123');
print_r($evaluations);

// Get community validation score
$validationScore = $evaluationService->getCommunityValidationScore('skill_123');
print_r($validationScore);

// Get top-rated skills
$topSkills = $evaluationService->getTopRatedSkills(5);
print_r($topSkills);

// Get trending skills
$trendingSkills = $evaluationService->getTrendingSkills(5, 7);
print_r($trendingSkills);
*/
?>