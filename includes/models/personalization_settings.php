<?php
/**
 * PersonalizationSettings model - Configuration determining how the interface adapts based on user behavior
 */
require_once __DIR__ . '/base_model.php';

class PersonalizationSettings extends BaseModel
{
    public function __construct()
    {
        parent::__construct('personalization_settings.json');
    }

    /**
     * Get or create settings for a user
     */
    public function getOrCreate($userId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $setting) {
            if ($setting['user_id'] === $userId) {
                return $setting;
            }
        }
        
        // Create default settings if not found
        $defaultSettings = [
            'user_id' => $userId,
            'recommendation_preferences' => [
                'weight_collaborative' => 0.5,
                'weight_content_based' => 0.5,
                'min_interactions_for_collab' => 5
            ],
            'interface_customizations' => [],
            'privacy_settings' => [
                'allow_collaborative_filtering' => true,
                'allow_data_sharing' => false
            ],
            'last_updated' => time()
        ];
        
        $data['data'][] = $defaultSettings;
        $this->saveData($data);
        
        return $defaultSettings;
    }

    /**
     * Update settings for a user
     */
    public function update($userId, $settings)
    {
        $data = $this->loadData();
        $updated = false;
        
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['user_id'] === $userId) {
                $data['data'][$i] = array_merge($data['data'][$i], $settings);
                $data['data'][$i]['last_updated'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // If user doesn't exist, create new settings
            $newSettings = [
                'user_id' => $userId,
                'recommendation_preferences' => [
                    'weight_collaborative' => 0.5,
                    'weight_content_based' => 0.5,
                    'min_interactions_for_collab' => 5
                ],
                'interface_customizations' => [],
                'privacy_settings' => [
                    'allow_collaborative_filtering' => true,
                    'allow_data_sharing' => false
                ],
                'last_updated' => time()
            ];
            
            $data['data'][] = array_merge($newSettings, $settings);
        }
        
        $this->saveData($data);
        return $updated || count($data['data']) > 0;
    }

    /**
     * Get settings for a user
     */
    public function getByUser($userId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $setting) {
            if ($setting['user_id'] === $userId) {
                return $setting;
            }
        }
        
        return null;
    }
}