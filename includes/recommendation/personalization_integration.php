<?php
/**
 * 个性化功能集成脚本
 * 
 * 此脚本将我们开发的个性化功能模块完全集成到FreeAgentSkills.com主应用中
 */

// 引入主配置文件
require_once __DIR__ . '/../config.php';

// 引入个性化功能模块
require_once __DIR__ . '/personalization/user_behavior_tracker.php';
require_once __DIR__ . '/personalization/recommendation_engine.php';
require_once __DIR__ . '/personalization/anonymous_session_handler.php';
require_once __DIR__ . '/personalization/data_merger.php';
require_once __DIR__ . '/personalization/collaborative_filter.php';
require_once __DIR__ . '/personalization/content_based_filter.php';
require_once __DIR__ . '/personalization/similarity_calculator.php';
require_once __DIR__ . '/personalization/matrix_operations.php';
require_once __DIR__ . '/personalization/performance_optimizer.php';
require_once __DIR__ . '/personalization/privacy_protection.php';
require_once __DIR__ . '/personalization/bookmark_validation.php';
require_once __DIR__ . '/personalization/user_story_1_logger.php';

// 引入模型
require_once __DIR__ . '/models/base_model.php';
require_once __DIR__ . '/models/user_behavior.php';
require_once __DIR__ . '/models/personalization_settings.php';
require_once __DIR__ . '/models/skill_attributes.php';
require_once __DIR__ . '/models/user_similarity_matrix.php';
require_once __DIR__ . '/models/item_similarity_matrix.php';
require_once __DIR__ . '/models/user_skill_interaction_matrix.php';
require_once __DIR__ . '/models/recommendation_cache_model.php';
require_once __DIR__ . '/models/bookmark.php';
require_once __DIR__ . '/models/anonymous_session.php';
require_once __DIR__ . '/models/user_profile.php';

// 引入服务层
require_once __DIR__ . '/services/personalization_service.php';

class PersonalizationIntegration
{
    private $personalizationService;
    private $userBehaviorTracker;
    private $recommendationEngine;
    
    public function __construct()
    {
        $this->personalizationService = new PersonalizationService();
        $this->userBehaviorTracker = new UserBehaviorTracker();
        $this->recommendationEngine = new RecommendationEngine();
    }
    
    /**
     * 集成个性化功能到主页
     */
    public function integrateWithHomepage($userId = null)
    {
        if (!$userId) {
            // 生成一个临时的匿名用户ID
            $userId = $_COOKIE['session_id'] ?? uniqid('anon_', true);
            setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30天
        }
        
        // 获取个性化推荐
        $recommendations = $this->personalizationService->getRecommendations($userId, 6, 'hybrid');
        
        return [
            'personalized_skills' => $recommendations['recommendations'],
            'user_id' => $userId
        ];
    }
    
    /**
     * 集成书签功能到技能详情页
     */
    public function integrateBookmarkFunctionality($userId, $skillId)
    {
        // 检查用户是否已书签此技能
        $userBookmarks = $this->personalizationService->getUserBookmarks($userId);
        $isBookmarked = false;
        
        foreach ($userBookmarks as $bookmark) {
            if ($bookmark['skill_id'] === $skillId) {
                $isBookmarked = true;
                break;
            }
        }
        
        return $isBookmarked;
    }
    
    /**
     * 处理用户行为跟踪
     */
    public function trackUserBehavior($userId, $skillId, $actionType, $actionValue = null)
    {
        return $this->personalizationService->recordUserBehavior(
            $userId, 
            $skillId, 
            $actionType, 
            $actionValue
        );
    }
    
    /**
     * 检查是否有待合并的匿名数据
     */
    public function checkForAnonymousDataToMerge($anonymousSessionId)
    {
        $dataMerger = new DataMerger();
        return $dataMerger->hasAnonymousData($anonymousSessionId);
    }

    /**
     * 获取用户的个性化设置
     */
    public function getUserPersonalizationSettings($userId)
    {
        return $this->personalizationService->getPersonalizationSettings($userId);
    }

    /**
     * 更新用户的个性化设置
     */
    public function updateUserPersonalizationSettings($userId, $settings)
    {
        return $this->personalizationService->updatePersonalizationSettings($userId, $settings);
    }

    /**
     * 获取用户的书签
     */
    public function getUserBookmarks($userId)
    {
        return $this->userBehaviorTracker->getUserBookmarks($userId);
    }
}

// 创建全局实例供应用使用
$personalizationIntegration = new PersonalizationIntegration();

// 将个性化功能集成到现有API端点
// 这里我们会确保API端点能够正确使用新的个性化服务