<?php
/**
 * Optimized Session Manager with Caching
 */

class SessionManager {
    private $usersFile;
    private $sessionsFile;

    public function __construct() {
        $this->usersFile = __DIR__ . '/../data/users.json';
        $this->sessionsFile = __DIR__ . '/../data/sessions.json';
    }

    /**
     * Create user if not exists
     */
    public function createUser($userData) {
        $users = $this->loadData($this->usersFile);

        // Check if user already exists by OAuth ID
        foreach ($users as $user) {
            if (isset($user['oauth_provider']) &&
                isset($user['oauth_id']) &&
                $user['oauth_provider'] === $userData['oauth_provider'] &&
                $user['oauth_id'] === $userData['oauth_id']) {
                return $user['id'];
            }
        }

        // Create new user
        $newUser = [
            'id' => 'user_' . uniqid(),
            'email' => $userData['email'] ?? '',
            'name' => $userData['name'] ?? '',
            'avatar' => $userData['avatar'] ?? '',
            'username' => $userData['username'] ?? '',
            'oauth_provider' => $userData['oauth_provider'] ?? '',
            'oauth_id' => $userData['oauth_id'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $users[] = $newUser;
        $this->saveData($this->usersFile, $users);

        return $newUser['id'];
    }

    /**
     * Get user by ID
     */
    public function getUser($userId) {
        $users = $this->loadData($this->usersFile);

        foreach ($users as $user) {
            if ($user['id'] === $userId) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Update user
     */
    public function updateUser($userId, $updates) {
        $users = $this->loadData($this->usersFile);

        foreach ($users as &$user) {
            if ($user['id'] === $userId) {
                $user = array_merge($user, $updates);
                $user['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }

        $this->saveData($this->usersFile, $users);
    }

    /**
     * Load data from JSON file
     */
    private function loadData($file) {
        if (!file_exists($file)) {
            return [];
        }

        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    /**
     * Save data to JSON file
     */
    private function saveData($file, $data) {
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
?>
