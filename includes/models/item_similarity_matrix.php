<?php
/**
 * ItemSimilarityMatrix model - Data structure storing similarity scores between skills for item-based collaborative filtering
 */
require_once __DIR__ . '/base_model.php';

class ItemSimilarityMatrix extends BaseModel
{
    public function __construct()
    {
        parent::__construct('item_similarities/item_similarity_matrix.json');
    }

    /**
     * Get similarity between two skills
     */
    public function getSimilarity($skillId1, $skillId2)
    {
        $data = $this->loadData();
        
        // Look for the similarity in both directions (skill1-skill2 and skill2-skill1)
        foreach ($data['data'] as $similarity) {
            if (($similarity['skill_id_1'] === $skillId1 && $similarity['skill_id_2'] === $skillId2) ||
                ($similarity['skill_id_1'] === $skillId2 && $similarity['skill_id_2'] === $skillId1)) {
                return $similarity;
            }
        }
        
        return null;
    }

    /**
     * Set similarity between two skills
     */
    public function setSimilarity($skillId1, $skillId2, $similarityScore, $algorithmVersion = '1.0')
    {
        $data = $this->loadData();
        
        // Check if similarity already exists and update it
        $updated = false;
        for ($i = 0; $i < count($data['data']); $i++) {
            if (($data['data'][$i]['skill_id_1'] === $skillId1 && $data['data'][$i]['skill_id_2'] === $skillId2) ||
                ($data['data'][$i]['skill_id_1'] === $skillId2 && $data['data'][$i]['skill_id_2'] === $skillId1)) {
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
                'skill_id_1' => $skillId1,
                'skill_id_2' => $skillId2,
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
     * Get similar skills for a given skill
     */
    public function getSimilarSkills($skillId, $minSimilarity = 0.1, $limit = 10)
    {
        $data = $this->loadData();
        $similarSkills = [];
        
        foreach ($data['data'] as $similarity) {
            if ($similarity['similarity_score'] >= $minSimilarity) {
                if ($similarity['skill_id_1'] === $skillId) {
                    $similarSkills[] = [
                        'skill_id' => $similarity['skill_id_2'],
                        'similarity_score' => $similarity['similarity_score']
                    ];
                } elseif ($similarity['skill_id_2'] === $skillId) {
                    $similarSkills[] = [
                        'skill_id' => $similarity['skill_id_1'],
                        'similarity_score' => $similarity['similarity_score']
                    ];
                }
            }
        }
        
        // Sort by similarity score (descending)
        usort($similarSkills, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });
        
        // Limit results
        return array_slice($similarSkills, 0, $limit);
    }

    /**
     * Get all similarities for a skill
     */
    public function getAllForSkill($skillId)
    {
        $data = $this->loadData();
        $skillSimilarities = [];
        
        foreach ($data['data'] as $similarity) {
            if ($similarity['skill_id_1'] === $skillId || $similarity['skill_id_2'] === $skillId) {
                $otherSkillId = ($similarity['skill_id_1'] === $skillId) ? $similarity['skill_id_2'] : $similarity['skill_id_1'];
                $skillSimilarities[] = [
                    'other_skill_id' => $otherSkillId,
                    'similarity_score' => $similarity['similarity_score'],
                    'last_calculated' => $similarity['last_calculated']
                ];
            }
        }
        
        return $skillSimilarities;
    }

    /**
     * Remove all similarities for a skill
     */
    public function removeForSkill($skillId)
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) use ($skillId) {
            return $item['skill_id_1'] !== $skillId && $item['skill_id_2'] !== $skillId;
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }
}