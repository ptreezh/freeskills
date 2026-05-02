<?php
// FreeAgentSkills.com - Comment System

class Comment {
    private $commentsFile;
    private $commentsDir;
    
    public function __construct() {
        $this->commentsDir = __DIR__ . '/../data/comments/';
        $this->commentsFile = $this->commentsDir . 'index.json';
        $this->ensureDataFiles();
    }
    
    /**
     * Ensure data files exist
     */
    private function ensureDataFiles() {
        if (!is_dir($this->commentsDir)) {
            mkdir($this->commentsDir, 0755, true);
        }
        if (!file_exists($this->commentsFile)) {
            file_put_contents($this->commentsFile, json_encode([], JSON_PRETTY_PRINT));
        }
    }
    
    /**
     * Add a comment to a skill
     */
    public function addComment($skillId, $userId, $userName, $userAvatar, $content) {
        $comments = $this->loadComments();
        
        // Validate input
        if (empty($skillId) || empty($userId) || empty($content)) {
            return ['success' => false, 'message' => 'Missing required fields'];
        }
        
        if (strlen($content) > 1000) {
            return ['success' => false, 'message' => 'Comment too long (max 1000 characters)'];
        }
        
        if (strlen($content) < 5) {
            return ['success' => false, 'message' => 'Comment too short (min 5 characters)'];
        }
        
        // Create comment
        $comment = [
            'id' => $this->generateCommentId(),
            'skill_id' => $skillId,
            'user_id' => $userId,
            'user_name' => $userName,
            'user_avatar' => $userAvatar,
            'content' => $this->sanitizeContent($content),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null,
            'likes' => 0,
            'liked_by' => []
        ];
        
        // Initialize skill comments array if not exists
        if (!isset($comments[$skillId])) {
            $comments[$skillId] = [];
        }
        
        // Add comment
        $comments[$skillId][] = $comment;
        $this->saveComments($comments);
        
        return ['success' => true, 'message' => 'Comment added successfully', 'comment' => $comment];
    }
    
    /**
     * Get comments for a skill
     */
    public function getComments($skillId, $limit = 20, $offset = 0) {
        $comments = $this->loadComments();
        
        if (!isset($comments[$skillId])) {
            return ['success' => true, 'comments' => [], 'total' => 0];
        }
        
        $skillComments = $comments[$skillId];
        
        // Sort by created_at descending
        usort($skillComments, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        // Get total count
        $total = count($skillComments);
        
        // Apply pagination
        $paginatedComments = array_slice($skillComments, $offset, $limit);
        
        return ['success' => true, 'comments' => $paginatedComments, 'total' => $total];
    }
    
    /**
     * Update a comment
     */
    public function updateComment($commentId, $userId, $content) {
        $comments = $this->loadComments();
        
        foreach ($comments as &$skillComments) {
            foreach ($skillComments as &$comment) {
                if ($comment['id'] === $commentId) {
                    // Check if user is the author
                    if ($comment['user_id'] !== $userId) {
                        return ['success' => false, 'message' => 'You can only edit your own comments'];
                    }
                    
                    // Validate input
                    if (empty($content)) {
                        return ['success' => false, 'message' => 'Content cannot be empty'];
                    }
                    
                    if (strlen($content) > 1000) {
                        return ['success' => false, 'message' => 'Comment too long (max 1000 characters)'];
                    }
                    
                    if (strlen($content) < 5) {
                        return ['success' => false, 'message' => 'Comment too short (min 5 characters)'];
                    }
                    
                    // Update comment
                    $comment['content'] = $this->sanitizeContent($content);
                    $comment['updated_at'] = date('Y-m-d H:i:s');
                    
                    $this->saveComments($comments);
                    
                    return ['success' => true, 'message' => 'Comment updated successfully', 'comment' => $comment];
                }
            }
        }
        
        return ['success' => false, 'message' => 'Comment not found'];
    }
    
    /**
     * Delete a comment
     */
    public function deleteComment($commentId, $userId, $isAdmin = false) {
        $comments = $this->loadComments();
        
        $found = false;
        
        foreach ($comments as $skillId => &$skillComments) {
            foreach ($skillComments as $index => $comment) {
                if ($comment['id'] === $commentId) {
                    // Check if user is the author or admin
                    if ($comment['user_id'] !== $userId && !$isAdmin) {
                        return ['success' => false, 'message' => 'You can only delete your own comments'];
                    }
                    
                    // Delete comment
                    array_splice($skillComments, $index, 1);
                    $found = true;
                    break;
                }
            }
            
            // Remove skill entry if no comments left
            if (empty($skillComments)) {
                unset($comments[$skillId]);
            }
        }
        
        if (!$found) {
            return ['success' => false, 'message' => 'Comment not found'];
        }
        
        $this->saveComments($comments);
        
        return ['success' => true, 'message' => 'Comment deleted successfully'];
    }
    
    /**
     * Like a comment
     */
    public function likeComment($commentId, $userId) {
        $comments = $this->loadComments();
        
        foreach ($comments as &$skillComments) {
            foreach ($skillComments as &$comment) {
                if ($comment['id'] === $commentId) {
                    // Check if already liked
                    if (in_array($userId, $comment['liked_by'])) {
                        // Unlike
                        $comment['likes']--;
                        $comment['liked_by'] = array_diff($comment['liked_by'], [$userId]);
                        $liked = false;
                    } else {
                        // Like
                        $comment['likes']++;
                        $comment['liked_by'][] = $userId;
                        $liked = true;
                    }
                    
                    $this->saveComments($comments);
                    
                    return ['success' => true, 'likes' => $comment['likes'], 'liked' => $liked];
                }
            }
        }
        
        return ['success' => false, 'message' => 'Comment not found'];
    }
    
    /**
     * Get comment count for a skill
     */
    public function getCommentCount($skillId) {
        $comments = $this->loadComments();
        
        if (!isset($comments[$skillId])) {
            return 0;
        }
        
        return count($comments[$skillId]);
    }
    
    /**
     * Load comments
     */
    private function loadComments() {
        return json_decode(file_get_contents($this->commentsFile), true) ?? [];
    }
    
    /**
     * Save comments
     */
    private function saveComments($comments) {
        file_put_contents($this->commentsFile, json_encode($comments, JSON_PRETTY_PRINT));
    }
    
    /**
     * Generate comment ID
     */
    private function generateCommentId() {
        return 'comment_' . time() . '_' . bin2hex(random_bytes(4));
    }
    
    /**
     * Sanitize content
     */
    private function sanitizeContent($content) {
        // Remove HTML tags
        $content = strip_tags($content);
        // Trim whitespace
        $content = trim($content);
        return $content;
    }
}
?>