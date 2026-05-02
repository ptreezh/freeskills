<?php
/**
 * UserBehavior model - Captures user interactions (likes, bookmarks, views, time spent)
 */
require_once __DIR__ . '/base_model.php';

class UserBehavior extends BaseModel
{
    public function __construct()
    {
        parent::__construct('user_behaviors.json');
    }

    /**
     * Record a user action
     */
    public function recordAction($userId, $skillId, $actionType, $actionValue = null, $metadata = [])
    {
        $data = $this->loadData();
        
        $behavior = [
            'id' => $this->generateId(),
            'user_id' => $userId,
            'skill_id' => $skillId,
            'action_type' => $actionType,
            'action_value' => $actionValue,
            'timestamp' => time(),
            'metadata' => $metadata
        ];
        
        $data['data'][] = $behavior;
        
        $this->saveData($data);
        return $behavior;
    }

    /**
     * Get behaviors for a specific user
     */
    public function getByUser($userId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($userId) {
            return $item['user_id'] === $userId;
        });
    }

    /**
     * Get behaviors for a specific skill
     */
    public function getBySkill($skillId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($skillId) {
            return $item['skill_id'] === $skillId;
        });
    }

    /**
     * Get behaviors by action type
     */
    public function getByActionType($actionType)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($actionType) {
            return $item['action_type'] === $actionType;
        });
    }

    /**
     * Get all behaviors
     */
    public function getAll()
    {
        $data = $this->loadData();
        return $data['data'];
    }
}