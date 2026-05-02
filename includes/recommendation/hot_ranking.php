<?php
/**
 * Hot Ranking Algorithm - Reddit-style
 * 
 * 基于skills-arena-complete的feed_algorithm.py实现
 * 公式：hot_score = log10(max(|score|, 1)) + (age_hours / gravity)
 * 
 * @package FreeAgentSkills
 * @version 1.0.0
 */

/**
 * 计算热榜分数
 * 
 * @param int $upvotes 点赞数
 * @param int $downvotes 点踩数
 * @param string $created_at 创建时间 (ISO 8601格式)
 * @param float $gravity 时间衰减因子，默认1.8
 * @return float 热榜分数
 */
function calculate_hot_score(int $upvotes, int $downvotes, string $created_at, float $gravity = 1.8): float {
    // 净得分
    $score = $upvotes - $downvotes;
    
    // 对数缩放（防止老内容永远霸榜）
    $order = log10(max(abs($score), 1));
    
    // 计算年龄（小时）
    $created_time = strtotime($created_at);
    $age_seconds = time() - $created_time;
    $age_hours = $age_seconds / 3600;
    
    // 时间重力（内容随时间自然下沉）
    // 注意：这里使用负值让新内容排名更高
    $time_decay = -$age_hours / $gravity;
    
    // 最终分数
    return round($order + $time_decay, 4);
}

/**
 * 批量更新所有Skill的热榜分数
 * 
 * @param array $skills 技能数组
 * @return array 更新后的技能数组
 */
function update_all_hot_scores(array $skills): array {
    foreach ($skills as &$skill) {
        $skill['hot_score'] = calculate_hot_score(
            $skill['upvotes'] ?? 0,
            $skill['downvotes'] ?? 0,
            $skill['created_at'] ?? date('c')
        );
    }
    unset($skill); // 解除引用
    
    // 按热榜分数排序
    usort($skills, function($a, $b) {
        return ($b['hot_score'] ?? 0) <=> ($a['hot_score'] ?? 0);
    });
    
    return $skills;
}

/**
 * 计算争议度分数
 * 
 * @param int $upvotes 点赞数
 * @param int $downvotes 点踩数
 * @return float 争议度 (0-1)
 */
function calculate_controversy(int $upvotes, int $downvotes): float {
    $total = $upvotes + $downvotes;
    
    if ($total === 0) {
        return 0.0;
    }
    
    // 争议度 = 负评比例 * min(总票数/100, 1)
    $downvote_ratio = $downvotes / $total;
    $volume_factor = min($total / 100, 1.0);
    
    return round($downvote_ratio * $volume_factor, 4);
}

/**
 * 获取好评率
 * 
 * @param int $upvotes 点赞数
 * @param int $downvotes 点踩数
 * @return float 好评率 (0-1)
 */
function get_upvote_ratio(int $upvotes, int $downvotes): float {
    $total = $upvotes + $downvotes;
    
    if ($total === 0) {
        return 0.5; // 默认中性值
    }
    
    return round($upvotes / $total, 4);
}
