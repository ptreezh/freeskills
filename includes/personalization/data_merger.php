<?php
/**
 * DataMerger service - Handles merging anonymous and authenticated user data
 */
require_once __DIR__ . '/../models/user_profile.php';
require_once __DIR__ . '/../models/anonymous_session.php';
require_once __DIR__ . '/../models/user_behavior.php';
require_once __DIR__ . '/../models/bookmark.php';

class DataMerger
{
    private $userProfileModel;
    private $anonymousSessionModel;
    private $userBehaviorModel;
    private $bookmarkModel;

    public function __construct()
    {
        $this->userProfileModel = new UserProfile();
        $this->anonymousSessionModel = new AnonymousSession();
        $this->userBehaviorModel = new UserBehavior();
        $this->bookmarkModel = new Bookmark();
    }

    /**
     * Check if there's anonymous data available to merge for a user
     */
    public function hasAnonymousData($anonymousSessionId)
    {
        $session = $this->anonymousSessionModel->getById($anonymousSessionId);
        if (!$session) {
            return false;
        }

        // Check if the session has any behavior data
        return !empty($session['behavior_data']) || 
               !empty($this->getAnonymousBehaviors($anonymousSessionId)) ||
               !empty($this->getAnonymousBookmarks($anonymousSessionId));
    }

    /**
     * Get anonymous data summary for a session
     */
    public function getAnonymousDataSummary($anonymousSessionId)
    {
        $session = $this->anonymousSessionModel->getById($anonymousSessionId);
        if (!$session) {
            return null;
        }

        $behaviors = $this->getAnonymousBehaviors($anonymousSessionId);
        $bookmarks = $this->getAnonymousBookmarks($anonymousSessionId);

        return [
            'session_id' => $anonymousSessionId,
            'bookmarks_count' => count($bookmarks),
            'likes_count' => count(array_filter($behaviors, function($b) { 
                return $b['action_type'] === 'like'; 
            })),
            'viewed_skills_count' => count(array_filter($behaviors, function($b) { 
                return $b['action_type'] === 'view'; 
            })),
            'total_interactions' => count($behaviors) + count($bookmarks),
            'last_activity' => $session['last_activity'],
            'created_at' => $session['created_at']
        ];
    }

    /**
     * Get behaviors for an anonymous session
     */
    private function getAnonymousBehaviors($anonymousSessionId)
    {
        // In our implementation, behaviors are stored by user_id which is the session_id for anonymous users
        return $this->userBehaviorModel->getByUser($anonymousSessionId);
    }

    /**
     * Get bookmarks for an anonymous session
     */
    private function getAnonymousBookmarks($anonymousSessionId)
    {
        // In our implementation, bookmarks are stored by user_id which is the session_id for anonymous users
        return $this->bookmarkModel->getByUser($anonymousSessionId);
    }

    /**
     * Merge anonymous data with authenticated user profile
     */
    public function mergeData($authenticatedUserId, $anonymousSessionId, $consent = true)
    {
        if (!$consent) {
            return ['success' => false, 'error' => 'User did not consent to data merge'];
        }

        // Get anonymous data
        $anonymousBehaviors = $this->getAnonymousBehaviors($anonymousSessionId);
        $anonymousBookmarks = $this->getAnonymousBookmarks($anonymousSessionId);

        $mergedItems = [
            'behaviors' => 0,
            'bookmarks' => 0,
            'preferences' => 0
        ];

        // Merge behaviors
        foreach ($anonymousBehaviors as $behavior) {
            // Update the behavior to belong to the authenticated user
            $updatedBehavior = $behavior;
            $updatedBehavior['user_id'] = $authenticatedUserId;
            
            // Create new behavior record for authenticated user
            $this->userBehaviorModel->recordAction(
                $authenticatedUserId,
                $behavior['skill_id'],
                $behavior['action_type'],
                $behavior['action_value'] ?? null,
                $behavior['metadata'] ?? []
            );
            $mergedItems['behaviors']++;
        }

        // Merge bookmarks
        foreach ($anonymousBookmarks as $bookmark) {
            // Create new bookmark for authenticated user
            $this->bookmarkModel->create(
                $authenticatedUserId,
                $bookmark['skill_id'],
                $bookmark['metadata'] ?? []
            );
            $mergedItems['bookmarks']++;
        }

        // Update user profile to record the merge
        $this->userProfileModel->recordDataMerge($authenticatedUserId, $anonymousSessionId);

        // Optionally mark the anonymous session as merged (so it can't be merged again)
        $this->anonymousSessionModel->update($anonymousSessionId, ['can_merge' => false]);

        return [
            'success' => true,
            'message' => 'Data merged successfully',
            'merged_items' => $mergedItems
        ];
    }

    /**
     * Reject data merge (preserve anonymous data)
     */
    public function rejectMerge($anonymousSessionId)
    {
        // Just update the session to indicate merge was rejected
        // In a real implementation, you might want to track this differently
        $this->anonymousSessionModel->update($anonymousSessionId, ['can_merge' => false]);
        
        return [
            'success' => true,
            'message' => 'Merge rejected, anonymous data preserved'
        ];
    }
}