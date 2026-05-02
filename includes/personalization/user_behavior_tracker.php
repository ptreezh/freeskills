<?php
/**
 * UserBehaviorTracker service - Tracks user interactions for personalization
 */
require_once __DIR__ . '/../models/user_behavior.php';
require_once __DIR__ . '/../models/bookmark.php';

class UserBehaviorTracker
{
    private $userBehaviorModel;
    private $bookmarkModel;

    public function __construct()
    {
        $this->userBehaviorModel = new UserBehavior();
        $this->bookmarkModel = new Bookmark();
    }

    /**
     * Record a user action
     */
    public function recordAction($userId, $skillId, $actionType, $actionValue = null, $metadata = [])
    {
        return $this->userBehaviorModel->recordAction($userId, $skillId, $actionType, $actionValue, $metadata);
    }

    /**
     * Record a bookmark action
     */
    public function recordBookmark($userId, $skillId, $metadata = [])
    {
        return $this->bookmarkModel->create($userId, $skillId, $metadata);
    }

    /**
     * Record a like action
     */
    public function recordLike($userId, $skillId, $metadata = [])
    {
        return $this->userBehaviorModel->recordAction($userId, $skillId, 'like', 1, $metadata);
    }

    /**
     * Record a view action
     */
    public function recordView($userId, $skillId, $metadata = [])
    {
        return $this->userBehaviorModel->recordAction($userId, $skillId, 'view', null, $metadata);
    }

    /**
     * Record time spent on a skill
     */
    public function recordTimeSpent($userId, $skillId, $seconds, $metadata = [])
    {
        return $this->userBehaviorModel->recordAction($userId, $skillId, 'time_spent', $seconds, $metadata);
    }

    /**
     * Get user's behavior history
     */
    public function getUserBehavior($userId)
    {
        return $this->userBehaviorModel->getByUser($userId);
    }

    /**
     * Get user's bookmarks
     */
    public function getUserBookmarks($userId)
    {
        return $this->bookmarkModel->getByUser($userId);
    }
}