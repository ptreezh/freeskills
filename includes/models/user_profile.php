<?php
/**
 * UserProfile model - Persistent data structure storing authenticated user preferences, bookmarks, and personalization settings
 */
require_once __DIR__ . '/base_model.php';

class UserProfile extends BaseModel
{
    public function __construct()
    {
        parent::__construct('user_profiles.json');
    }

    /**
     * Get or create profile for a user
     */
    public function getOrCreate($userId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $profile) {
            if ($profile['user_id'] === $userId) {
                return $profile;
            }
        }
        
        // Create default profile if not found
        $defaultProfile = [
            'user_id' => $userId,
            'preferences' => [],
            'merged_from_anonymous' => null,
            'merge_timestamp' => null,
            'merge_consent' => false,
            'personalization_enabled' => true,
            'created_at' => time(),
            'last_updated' => time()
        ];
        
        $data['data'][] = $defaultProfile;
        $this->saveData($data);
        
        return $defaultProfile;
    }

    /**
     * Update profile for a user
     */
    public function update($userId, $updates)
    {
        $data = $this->loadData();
        $updated = false;
        
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['user_id'] === $userId) {
                $data['data'][$i] = array_merge($data['data'][$i], $updates);
                $data['data'][$i]['last_updated'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // If user doesn't exist, create new profile
            $newProfile = [
                'user_id' => $userId,
                'preferences' => [],
                'merged_from_anonymous' => null,
                'merge_timestamp' => null,
                'merge_consent' => false,
                'personalization_enabled' => true,
                'created_at' => time(),
                'last_updated' => time()
            ];
            
            $data['data'][] = array_merge($newProfile, $updates);
        }
        
        $this->saveData($data);
        return $updated || count($data['data']) > 0;
    }

    /**
     * Record that anonymous data was merged for this user
     */
    public function recordDataMerge($userId, $anonymousSessionId)
    {
        return $this->update($userId, [
            'merged_from_anonymous' => $anonymousSessionId,
            'merge_timestamp' => time(),
            'merge_consent' => true
        ]);
    }

    /**
     * Get profile for a user
     */
    public function getByUser($userId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $profile) {
            if ($profile['user_id'] === $userId) {
                return $profile;
            }
        }
        
        return null;
    }
}