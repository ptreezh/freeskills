<?php
/**
 * 协同过滤推荐系统
 * 
 * 实现User-CF和Item-CF混合推荐算法
 * 让Skill发现变得智能和无感
 * 
 * @package FreeAgentSkills
 * @version 1.0.0
 */

class CollaborativeFiltering
{
    /** @var array 用户-物品矩阵 [user_id => [skill_id => rating]] */
    private $userItemMatrix = [];
    
    /** @var array 物品-用户矩阵 [skill_id => [user_id => rating]] */
    private $itemUserMatrix = [];
    
    /** @var array 用户相似度缓存 [user_id:user_id => similarity] */
    private $userSimilarityCache = [];
    
    /** @var array 物品相似度缓存 [skill_id:skill_id => similarity] */
    private $itemSimilarityCache = [];
    
    /** @var array 热门Skill计数 [skill_id => count] */
    private $popularSkills = [];

    /**
     * 哈希用户ID（隐私保护）
     * 
     * @param string $userId 用户ID
     * @return string SHA-256哈希
     */
    public static function hashUserId(string $userId): string
    {
        return hash('sha256', $userId . ':cf-salt-2026');
    }

    /**
     * 添加用户交互数据
     * 
     * @param string $userId 用户ID
     * @param string $skillId 技能ID
     * @param float $rating 评分 (0-5)
     */
    public function addInteraction(string $userId, string $skillId, float $rating): void
    {
        // 更新用户-物品矩阵
        if (!isset($this->userItemMatrix[$userId])) {
            $this->userItemMatrix[$userId] = [];
        }
        $this->userItemMatrix[$userId][$skillId] = $rating;
        
        // 更新物品-用户矩阵
        if (!isset($this->itemUserMatrix[$skillId])) {
            $this->itemUserMatrix[$skillId] = [];
        }
        $this->itemUserMatrix[$skillId][$userId] = $rating;
        
        // 更新热门计数
        $this->popularSkills[$skillId] = ($this->popularSkills[$skillId] ?? 0) + 1;
        
        // 清除相关缓存
        $this->clearUserSimilarityCache($userId);
        $this->clearItemSimilarityCache($skillId);
    }

    /**
     * 计算两个用户的相似度（余弦相似度）
     * 
     * @param string $userA 用户A
     * @param string $userB 用户B
     * @return float 相似度 (0-1)
     */
    public function getUserSimilarity(string $userA, string $userB): float
    {
        $cacheKey = "{$userA}:{$userB}";
        if (isset($this->userSimilarityCache[$cacheKey])) {
            return $this->userSimilarityCache[$cacheKey];
        }
        
        // 获取共同评价的物品
        $itemsA = $this->userItemMatrix[$userA] ?? [];
        $itemsB = $this->userItemMatrix[$userB] ?? [];
        $commonItems = array_intersect_key($itemsA, $itemsB);
        
        if (empty($commonItems)) {
            return 0.0;
        }
        
        // 计算余弦相似度
        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        
        foreach (array_keys($commonItems) as $itemId) {
            $ratingA = $itemsA[$itemId];
            $ratingB = $itemsB[$itemId];
            
            $dotProduct += $ratingA * $ratingB;
            $normA += $ratingA * $ratingA;
            $normB += $ratingB * $ratingB;
        }
        
        if ($normA < 1e-10 || $normB < 1e-10) {
            return 0.0;
        }
        
        $similarity = $dotProduct / (sqrt($normA) * sqrt($normB));
        $this->userSimilarityCache[$cacheKey] = $similarity;
        
        return $similarity;
    }

    /**
     * 计算两个物品的相似度（调整余弦相似度）
     * 
     * @param string $itemA 物品A
     * @param string $itemB 物品B
     * @return float 相似度 (0-1)
     */
    public function getItemSimilarity(string $itemA, string $itemB): float
    {
        $cacheKey = "{$itemA}:{$itemB}";
        if (isset($this->itemSimilarityCache[$cacheKey])) {
            return $this->itemSimilarityCache[$cacheKey];
        }
        
        // 获取共同评价的用户
        $usersA = $this->itemUserMatrix[$itemA] ?? [];
        $usersB = $this->itemUserMatrix[$itemB] ?? [];
        $commonUsers = array_intersect_key($usersA, $usersB);
        
        if (empty($commonUsers)) {
            return 0.0;
        }
        
        // 计算调整余弦相似度
        $numerator = 0.0;
        $denomA = 0.0;
        $denomB = 0.0;
        
        foreach (array_keys($commonUsers) as $userId) {
            // 计算用户平均评分
            $userRatings = $this->userItemMatrix[$userId] ?? [];
            $userAvg = array_sum($userRatings) / count($userRatings);
            
            $diffA = $usersA[$userId] - $userAvg;
            $diffB = $usersB[$userId] - $userAvg;
            
            $numerator += $diffA * $diffB;
            $denomA += $diffA * $diffA;
            $denomB += $diffB * $diffB;
        }
        
        if ($denomA < 1e-10 || $denomB < 1e-10) {
            return 0.0;
        }
        
        $similarity = $numerator / (sqrt($denomA) * sqrt($denomB));
        // 归一化到[0, 1]
        $similarity = ($similarity + 1) / 2;
        
        $this->itemSimilarityCache[$cacheKey] = $similarity;
        return $similarity;
    }

    /**
     * User-CF推荐
     * 
     * @param string $userId 用户ID
     * @param int $topN 推荐数量
     * @return array [{skill_id, score, reason}]
     */
    public function getUserCFRecommendations(string $userId, int $topN = 10): array
    {
        $userInteractions = $this->userItemMatrix[$userId] ?? [];
        
        if (empty($userInteractions)) {
            return $this->getPopularRecommendations($topN);
        }
        
        // 找到最相似的K个用户
        $similarUsers = [];
        foreach (array_keys($this->userItemMatrix) as $otherUserId) {
            if ($otherUserId === $userId) continue;
            
            $similarity = $this->getUserSimilarity($userId, $otherUserId);
            if ($similarity > 0.1) {
                $similarUsers[$otherUserId] = $similarity;
            }
        }
        
        if (empty($similarUsers)) {
            return $this->getPopularRecommendations($topN);
        }
        
        // 预测评分
        $predictions = [];
        foreach ($similarUsers as $otherUserId => $similarity) {
            foreach ($this->userItemMatrix[$otherUserId] as $skillId => $rating) {
                // 跳过用户已交互的物品
                if (isset($userInteractions[$skillId])) continue;
                
                if (!isset($predictions[$skillId])) {
                    $predictions[$skillId] = ['score' => 0, 'count' => 0];
                }
                
                $predictions[$skillId]['score'] += $similarity * $rating;
                $predictions[$skillId]['count']++;
            }
        }
        
        // 归一化并排序
        foreach ($predictions as $skillId => &$pred) {
            $pred['score'] /= $pred['count'];
        }
        unset($pred);
        
        uasort($predictions, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        $recommendations = [];
        $count = 0;
        foreach ($predictions as $skillId => $pred) {
            if ($count >= $topN) break;
            
            $recommendations[] = [
                'skill_id' => $skillId,
                'score' => $pred['score'],
                'reason' => 'Users similar to you liked this'
            ];
            $count++;
        }
        
        return $recommendations;
    }

    /**
     * Item-CF推荐
     * 
     * @param string $userId 用户ID
     * @param int $topN 推荐数量
     * @return array [{skill_id, score, reason}]
     */
    public function getItemCFRecommendations(string $userId, int $topN = 10): array
    {
        $userInteractions = $this->userItemMatrix[$userId] ?? [];
        
        if (empty($userInteractions)) {
            return $this->getPopularRecommendations($topN);
        }
        
        // 对每个交互过的物品，找到相似物品
        $itemScores = [];
        foreach ($userInteractions as $interactedSkill => $rating) {
            // 遍历所有其他物品
            foreach (array_keys($this->itemUserMatrix) as $skillId) {
                // 跳过用户已交互的物品
                if ($skillId === $interactedSkill) continue;
                if (isset($userInteractions[$skillId])) continue;
                
                $similarity = $this->getItemSimilarity($interactedSkill, $skillId);
                if ($similarity > 0.1) {
                    if (!isset($itemScores[$skillId])) {
                        $itemScores[$skillId] = 0;
                    }
                    $itemScores[$skillId] += $similarity * $rating;
                }
            }
        }
        
        // 排序
        arsort($itemScores);
        
        $recommendations = [];
        $count = 0;
        foreach ($itemScores as $skillId => $score) {
            if ($count >= $topN) break;
            
            $recommendations[] = [
                'skill_id' => $skillId,
                'score' => $score,
                'reason' => 'Similar to skills you liked'
            ];
            $count++;
        }
        
        return $recommendations;
    }

    /**
     * 混合推荐
     * 
     * @param string $userId 用户ID
     * @param int $topN 推荐数量
     * @return array [{skill_id, score, reason}]
     */
    public function getHybridRecommendations(string $userId, int $topN = 10): array
    {
        $userInteractions = $this->userItemMatrix[$userId] ?? [];
        
        // 冷启动：新用户返回热门推荐
        if (empty($userInteractions)) {
            return $this->getPopularRecommendations($topN);
        }
        
        // 获取User-CF和Item-CF推荐
        $userCFRecs = $this->getUserCFRecommendations($userId, $topN * 2);
        $itemCFRecs = $this->getItemCFRecommendations($userId, $topN * 2);
        
        // 混合分数
        $combinedScores = [];
        
        foreach ($userCFRecs as $rec) {
            $skillId = $rec['skill_id'];
            if (!isset($combinedScores[$skillId])) {
                $combinedScores[$skillId] = ['score' => 0, 'reasons' => []];
            }
            $combinedScores[$skillId]['score'] += $rec['score'] * 0.3;  // User-CF权重30%
            $combinedScores[$skillId]['reasons'][] = $rec['reason'];
        }
        
        foreach ($itemCFRecs as $rec) {
            $skillId = $rec['skill_id'];
            if (!isset($combinedScores[$skillId])) {
                $combinedScores[$skillId] = ['score' => 0, 'reasons' => []];
            }
            $combinedScores[$skillId]['score'] += $rec['score'] * 0.5;  // Item-CF权重50%
            $combinedScores[$skillId]['reasons'][] = $rec['reason'];
        }
        
        // 添加热门度分数
        foreach ($this->popularSkills as $skillId => $count) {
            if (!isset($combinedScores[$skillId])) {
                $combinedScores[$skillId] = ['score' => 0, 'reasons' => []];
            }
            $combinedScores[$skillId]['score'] += min($count / 10, 1) * 0.2;  // 热门度权重20%
            if (empty($combinedScores[$skillId]['reasons'])) {
                $combinedScores[$skillId]['reasons'][] = 'Popular skill';
            }
        }
        
        // 排序
        uasort($combinedScores, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // 构建结果
        $recommendations = [];
        $count = 0;
        foreach ($combinedScores as $skillId => $data) {
            if ($count >= $topN) break;
            
            // 跳过用户已交互的物品
            if (isset($userInteractions[$skillId])) continue;
            
            $recommendations[] = [
                'skill_id' => $skillId,
                'score' => $data['score'],
                'reason' => implode(', ', array_unique($data['reasons']))
            ];
            $count++;
        }
        
        return $recommendations;
    }

    /**
     * 热门推荐（冷启动用）
     * 
     * @param int $topN 推荐数量
     * @return array
     */
    private function getPopularRecommendations(int $topN): array
    {
        arsort($this->popularSkills);
        
        $recommendations = [];
        $count = 0;
        foreach ($this->popularSkills as $skillId => $popularity) {
            if ($count >= $topN) break;
            
            $recommendations[] = [
                'skill_id' => $skillId,
                'score' => min($popularity / 10, 1) * 0.5,
                'reason' => 'Popular among all users'
            ];
            $count++;
        }
        
        return $recommendations;
    }

    /**
     * 清除用户相似度缓存
     */
    private function clearUserSimilarityCache(string $userId): void
    {
        foreach (array_keys($this->userSimilarityCache) as $key) {
            if (strpos($key, $userId) !== false) {
                unset($this->userSimilarityCache[$key]);
            }
        }
    }

    /**
     * 清除物品相似度缓存
     */
    private function clearItemSimilarityCache(string $skillId): void
    {
        foreach (array_keys($this->itemSimilarityCache) as $key) {
            if (strpos($key, $skillId) !== false) {
                unset($this->itemSimilarityCache[$key]);
            }
        }
    }

    /**
     * 获取矩阵统计信息
     */
    public function getStats(): array
    {
        return [
            'users' => count($this->userItemMatrix),
            'items' => count($this->itemUserMatrix),
            'interactions' => array_sum(array_map('count', $this->userItemMatrix)),
            'user_similarity_cache' => count($this->userSimilarityCache),
            'item_similarity_cache' => count($this->itemSimilarityCache),
        ];
    }
}
