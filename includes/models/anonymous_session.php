<?php
/**
 * AnonymousSession model - Temporary data structure storing user preferences before authentication
 */
require_once __DIR__ . '/base_model.php';

class AnonymousSession extends BaseModel
{
    public function __construct()
    {
        parent::__construct('anonymous_sessions.json');
    }

    /**
     * Create a new anonymous session
     */
    public function create($sessionId = null)
    {
        $data = $this->loadData();
        
        if (!$sessionId) {
            $sessionId = $this->generateId();
        }
        
        $session = [
            'session_id' => $sessionId,
            'preferences' => [],
            'behavior_data' => [],
            'created_at' => time(),
            'last_activity' => time(),
            'can_merge' => true
        ];
        
        $data['data'][] = $session;
        
        $this->saveData($data);
        return $session;
    }

    /**
     * Get an anonymous session by ID
     */
    public function getById($sessionId)
    {
        $data = $this->loadData();
        
        foreach ($data['data'] as $session) {
            if ($session['session_id'] === $sessionId) {
                return $session;
            }
        }
        
        return null;
    }

    /**
     * Update an anonymous session
     */
    public function update($sessionId, $updates)
    {
        $data = $this->loadData();
        $updated = false;
        
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['session_id'] === $sessionId) {
                $data['data'][$i] = array_merge($data['data'][$i], $updates);
                $data['data'][$i]['last_activity'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // If session doesn't exist, create it
            $newSession = [
                'session_id' => $sessionId,
                'preferences' => [],
                'behavior_data' => [],
                'created_at' => time(),
                'last_activity' => time(),
                'can_merge' => true
            ];
            
            $data['data'][] = array_merge($newSession, $updates);
        }
        
        $this->saveData($data);
        return $updated || count($data['data']) > 0;
    }

    /**
     * Add behavior data to a session
     */
    public function addBehavior($sessionId, $behavior)
    {
        $data = $this->loadData();
        $updated = false;
        
        for ($i = 0; $i < count($data['data']); $i++) {
            if ($data['data'][$i]['session_id'] === $sessionId) {
                $data['data'][$i]['behavior_data'][] = $behavior;
                $data['data'][$i]['last_activity'] = time();
                $updated = true;
                break;
            }
        }
        
        if (!$updated) {
            // If session doesn't exist, create it with behavior
            $session = [
                'session_id' => $sessionId,
                'preferences' => [],
                'behavior_data' => [$behavior],
                'created_at' => time(),
                'last_activity' => time(),
                'can_merge' => true
            ];
            
            $data['data'][] = $session;
        }
        
        $this->saveData($data);
        return $updated || count($data['data']) > 0;
    }
}