<?php
/**
 * UserSkillInteractionMatrix model - Sparse matrix representation of user-skill interactions for collaborative filtering calculations
 */
require_once __DIR__ . '/base_model.php';

class UserSkillInteractionMatrix extends BaseModel
{
    public function __construct()
    {
        parent::__construct('user_skill_interactions/user_skill_matrix.json');
    }

    /**
     * Add or update a user-skill interaction
     */
    public function addInteraction($userId, $skillId, $interactionType, $interactionValue = null, $weight = 1.0)
    {
        $data = $this->loadData();
        
        // Check if interaction already exists and update it
        $updated = false;
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['user_id'] === $userId && $data['data'][$i]['skill_id'] === $skillId) {
                $data['data'][$i]['interaction_type'] = $interactionType;
                $data['data'][$i]['interaction_value'] = $interactionValue;
                $data['data'][$i]['weight'] = $weight;
                $data['data'][$i]['timestamp'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // Add new interaction record
            $interaction = [
                'user_id' => $userId,
                'skill_id' => $skillId,
                'interaction_type' => $interactionType,
                'interaction_value' => $interactionValue,
                'timestamp' => time(),
                'weight' => $weight
            ];
            
            $data['data'][] = $interaction;
        }
        
        $this->saveData($data);
        return true;
    }

    /**
     * Get interactions for a user
     */
    public function getInteractionsForUser($userId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($userId) {
            return $item['user_id'] === $userId;
        });
    }

    /**
     * Get interactions for a skill
     */
    public function getInteractionsForSkill($skillId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($skillId) {
            return $item['skill_id'] === $skillId;
        });
    }

    /**
     * Get specific user-skill interaction
     */
    public function getInteraction($userId, $skillId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $interaction) {
            if ($interaction['user_id'] === $userId && $interaction['skill_id'] === $skillId) {
                return $interaction;
            }
        }
        
        return null;
    }

    /**
     * Get all interactions
     */
    public function getAllInteractions()
    {
        $data = $this->loadData();
        return $data['data'];
    }

    /**
     * Remove interaction for a user and skill
     */
    public function removeInteraction($userId, $skillId)
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) use ($userId, $skillId) {
            return !($item['user_id'] === $userId && $item['skill_id'] === $skillId);
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }

    /**
     * Get interactions by type
     */
    public function getInteractionsByType($interactionType)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($interactionType) {
            return $item['interaction_type'] === $interactionType;
        });
    }

    /**
     * Get interaction matrix for collaborative filtering
     * Returns a 2D array with users as rows and skills as columns
     */
    public function getInteractionMatrix()
    {
        $data = $this->loadData();
        $matrix = [];
        
        foreach ($data['data'] as $interaction) {
            $userId = $interaction['user_id'];
            $skillId = $interaction['skill_id'];
            $value = $interaction['interaction_value'] ?? $interaction['weight'];
            
            if (!isset($matrix[$userId])) {
                $matrix[$userId] = [];
            }
            
            $matrix[$userId][$skillId] = $value;
        }
        
        return $matrix;
    }
}