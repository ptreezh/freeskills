<?php
/**
 * 5层评价防刷系统
 * 
 * 基于skills-arena-complete的5层防护设计
 * 防止恶意刷评价，确保评价质量
 * 
 * @package FreeAgentSkills
 * @version 1.0.0
 */

class EvaluationAntiSpam
{
    /** @var array 评价记录 [userId:skillId => [score, time]] */
    private $evaluations = [];
    
    /** @var array 用户评价时间 [userId => [timestamp, ...]] */
    private $userEvalTimes = [];
    
    /** @var array 用户极端评分计数 [userId => count] */
    private $userExtremeScores = [];

    /**
     * 第1层+第4层：检查是否可以评价
     * 
     * @param string $userId 用户ID
     * @param string $skillId 技能ID
     * @param int|null $usageCount 使用次数
     * @return bool
     */
    public function canEvaluate(string $userId, string $skillId, ?int $usageCount = null): bool
    {
        // 第1层：使用门槛（最少5次）
        if ($usageCount !== null && $usageCount < 5) {
            return false;
        }
        
        // 第4层：唯一性（每个用户对每个Skill只能评价一次）
        $key = "{$userId}:{$skillId}";
        
        // 如果该用户已经评价过这个Skill，不能再次评价
        if (isset($this->evaluations[$key])) {
            return false;
        }
        
        // 可以评价新的Skill
        return true;
    }

    /**
     * 第2层：根据使用次数计算权重
     * 
     * @param int $usageCount 使用次数
     * @return float 权重倍数
     */
    public function getWeight(int $usageCount): float
    {
        if ($usageCount >= 100) return 3.0;
        if ($usageCount >= 50) return 2.0;
        if ($usageCount >= 20) return 1.5;
        return 1.0;
    }

    /**
     * 记录评价
     * 
     * @param string $userId 用户ID
     * @param string $skillId 技能ID
     * @param int $score 评分 (0-100)
     * @param int|null $time 时间戳
     */
    public function recordEvaluation(string $userId, string $skillId, int $score, ?int $time = null): void
    {
        $key = "{$userId}:{$skillId}";
        $this->evaluations[$key] = [
            'score' => $score,
            'time' => $time ?? time()
        ];
        
        $this->userEvalTimes[$userId][] = $time ?? time();
        
        // 第3层：跟踪极端评分
        if ($score > 90 || $score < 10) {
            $this->userExtremeScores[$userId] = ($this->userExtremeScores[$userId] ?? 0) + 1;
        }
    }

    /**
     * 第3层：检查是否有可疑行为（连续极端评分）
     * 
     * @param string $userId 用户ID
     * @return bool
     */
    public function isSuspicious(string $userId): bool
    {
        return ($this->userExtremeScores[$userId] ?? 0) >= 3;
    }

    /**
     * 执行评价（整合所有层）
     * 
     * @param string $userId 用户ID
     * @param string $skillId 技能ID
     * @param int $score 评分
     * @param int|null $time 时间戳
     * @return bool 是否成功
     */
    public function evaluate(string $userId, string $skillId, int $score, ?int $time = null): bool
    {
        $key = "{$userId}:{$skillId}";
        
        // 检查是否已评价
        if (isset($this->evaluations[$key])) {
            return false;
        }
        
        $this->recordEvaluation($userId, $skillId, $score, $time);
        return true;
    }

    /**
     * 第5层：获取用户权重（基于评价速度检测异常）
     * 
     * @param string $userId 用户ID
     * @return float 权重
     */
    public function getUserWeight(string $userId): float
    {
        $times = $this->userEvalTimes[$userId] ?? [];
        
        if (count($times) < 3) {
            return 1.0;
        }
        
        // 检查最近3次评价的时间间隔
        $recent = array_slice($times, -3);
        $timeSpan = max($recent) - min($recent);
        
        // 1分钟内3条评价→权重降至0.1x
        if ($timeSpan < 60) {
            return 0.1;
        }
        
        return 1.0;
    }

    /**
     * 获取评价记录
     * 
     * @param string $userId 用户ID
     * @param string $skillId 技能ID
     * @return array|null
     */
    public function getEvaluation(string $userId, string $skillId): ?array
    {
        $key = "{$userId}:{$skillId}";
        return $this->evaluations[$key] ?? null;
    }
}
