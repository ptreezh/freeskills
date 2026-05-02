<?php
/**
 * SkillAttributes model - Data structure containing skill metadata, tags, and features used for content-based filtering
 */
require_once __DIR__ . '/base_model.php';

class SkillAttributes extends BaseModel
{
    public function __construct()
    {
        parent::__construct('skill_attributes.json');
    }

    /**
     * Get or create attributes for a skill
     */
    public function getOrCreate($skillId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $attributes) {
            if ($attributes['skill_id'] === $skillId) {
                return $attributes;
            }
        }
        
        // Create default attributes if not found
        $defaultAttributes = [
            'skill_id' => $skillId,
            'tags' => [],
            'category' => 'general',
            'description_vector' => [], // Will be populated by content analysis
            'features' => [],
            'popularity_score' => 0,
            'last_updated' => time()
        ];
        
        $data['data'][] = $defaultAttributes;
        $this->saveData($data);
        
        return $defaultAttributes;
    }

    /**
     * Update attributes for a skill
     */
    public function update($skillId, $attributes)
    {
        $data = $this->loadData();
        $updated = false;
        
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['skill_id'] === $skillId) {
                $data['data'][$i] = array_merge($data['data'][$i], $attributes);
                $data['data'][$i]['last_updated'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // If skill doesn't exist, create new attributes
            $newAttributes = [
                'skill_id' => $skillId,
                'tags' => [],
                'category' => 'general',
                'description_vector' => [],
                'features' => [],
                'popularity_score' => 0,
                'last_updated' => time()
            ];
            
            $data['data'][] = array_merge($newAttributes, $attributes);
        }
        
        $this->saveData($data);
        return $updated || count($data['data']) > 0;
    }

    /**
     * Get attributes for a skill
     */
    public function getBySkill($skillId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $attributes) {
            if ($attributes['skill_id'] === $skillId) {
                return $attributes;
            }
        }
        
        return null;
    }

    /**
     * Get multiple skills by category
     */
    public function getByCategory($category)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($category) {
            return $item['category'] === $category;
        });
    }

    /**
     * Get skills by tags
     */
    public function getByTags($tags)
    {
        $data = $this->loadData();
        return array_filter($data['data'], function($item) use ($tags) {
            // Check if any of the provided tags exist in the skill's tags
            foreach ($tags as $tag) {
                if (in_array($tag, $item['tags'])) {
                    return true;
                }
            }
            return false;
        });
    }
}