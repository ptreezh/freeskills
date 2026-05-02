<?php
/**
 * UserSimilarityMatrix model - Data structure storing similarity scores between users for collaborative filtering
 */
require_once __DIR__ . '/base_model.php';

class UserSimilarityMatrix extends BaseModel
{
    public function __construct()
    {
        parent::__construct('user_similarities/user_similarity_matrix.json');
    }

    /**
     * Get similarity between two users
     */
    public function getSimilarity($userId1, $userId2)
    {
        $data = $this->loadData();
        
        // Look for the similarity in both directions (user1-user2 and user2-user1)
        foreach ($data['data'] as $similarity) {
            if (($similarity['user_id_1'] === $userId1 && $similarity['user_id_2'] === $userId2) ||
                ($similarity['user_id_1'] === $userId2 && $similarity['user_id_2'] === $userId1)) {
                return $similarity;
            }
        }
        
        return null;
    }

    /**
     * Set similarity between two users
     */
    public function setSimilarity($userId1, $userId2, $similarityScore, $algorithmVersion = '1.0')
    {
        $data = $this->loadData();
        
        // Check if similarity already exists and update it
        $updated = false;
        for ($i = 0; $i < count($data['data']); $i++) {
            if (($data['data'][$i]['user_id_1'] === $userId1 && $data['data'][$i]['user_id_2'] === $userId2) ||
                ($data['data'][$i]['user_id_1'] === $userId2 && $data['data'][$i]['user_id_2'] === $userId1)) {
                $data['data'][$i]['similarity_score'] = $similarityScore;
                $data['data'][$i]['last_calculated'] = time();
                $data['data'][$i]['algorithm_version'] = $algorithmVersion;
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // Add new similarity record
            $similarity = [
                'user_id_1' => $userId1,
                'user_id_2' => $userId2,
                'similarity_score' => $similarityScore,
                'last_calculated' => time(),
                'algorithm_version' => $algorithmVersion
            ];
            
            $data['data'][] = $similarity;
        }
        
        $this->saveData($data);
        return true;
    }

    /**
     * Get similar users for a given user
     */
    public function getSimilarUsers($userId, $minSimilarity = 0.1, $limit = 10)
    {
        $data = $this->loadData();
        $similarUsers = [];
        
        foreach ($data['data'] as $similarity) {
            if ($similarity['similarity_score'] >= $minSimilarity) {
                if ($similarity['user_id_1'] === $userId) {
                    $similarUsers[] = [
                        'user_id' => $similarity['user_id_2'],
                        'similarity_score' => $similarity['similarity_score']
                    ];
                } elseif ($similarity['user_id_2'] === $userId) {
                    $similarUsers[] = [
                        'user_id' => $similarity['user_id_1'],
                        'similarity_score' => $similarity['similarity_score']
                    ];
                }
            }
        }
        
        // Sort by similarity score (descending)
        usort($similarUsers, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });
        
        // Limit results
        return array_slice($similarUsers, 0, $limit);
    }

    /**
     * Get all similarities for a user
     */
    public function getAllForUser($userId)
    {
        $data = $this->loadData();
        $userSimilarities = [];
        
        foreach ($data['data'] as $similarity) {
            if ($similarity['user_id_1'] === $userId || $similarity['user_id_2'] === $userId) {
                $otherUserId = ($similarity['user_id_1'] === $userId) ? $similarity['user_id_2'] : $similarity['user_id_1'];
                $userSimilarities[] = [
                    'other_user_id' => $otherUserId,
                    'similarity_score' => $similarity['similarity_score'],
                    'last_calculated' => $similarity['last_calculated']
                ];
            }
        }
        
        return $userSimilarities;
    }

    /**
     * Remove all similarities for a user
     */
    public function removeForUser($userId)
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) use ($userId) {
            return $item['user_id_1'] !== $userId && $item['user_id_2'] !== $userId;
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }
}