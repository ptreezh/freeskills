<?php
/**
 * Bookmark model - Association between a user (anonymous or authenticated) and a skill
 */
require_once __DIR__ . '/base_model.php';

class Bookmark extends BaseModel
{
    public function __construct()
    {
        parent::__construct('user_behaviors.json');
    }

    /**
     * Create a new bookmark
     */
    public function create($userId, $skillId, $metadata = [])
    {
        $data = $this->loadData();
        
        $bookmark = [
            'id' => $this->generateId(),
            'user_id' => $userId,
            'skill_id' => $skillId,
            'action_type' => 'bookmark',
            'action_value' => 1, // Bookmarks have a value of 1
            'timestamp' => time(),
            'metadata' => $metadata
        ];
        
        $data['data'][] = $bookmark;
        
        $this->saveData($data);
        return $bookmark;
    }

    /**
     * Get bookmarks for a specific user
     */
    public function getByUser($userId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($userId) {
            return $item['user_id'] === $userId && $item['action_type'] === 'bookmark';
        });
    }

    /**
     * Get bookmarks for a specific skill
     */
    public function getBySkill($skillId)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($skillId) {
            return $item['skill_id'] === $skillId && $item['action_type'] === 'bookmark';
        });
    }

    /**
     * Delete a bookmark
     */
    public function delete($bookmarkId)
    {
        $data = $this->loadData();
        
        $filteredData = array_filter($data['data'], function($item) use ($bookmarkId) {
            return $item['id'] !== $bookmarkId;
        });
        
        $data['data'] = $filteredData;
        $this->saveData($data);
        
        return count($data['data']) < count($filteredData);
    }
}