<?php
/**
 * Hot Ranking Algorithm 测试
 */

require_once __DIR__ . '/../../includes/recommendation/hot_ranking.php';

echo "=== 热榜算法测试 ===\n\n";

// 测试1: 新技能，高投票
$score1 = calculate_hot_score(100, 10, date('c', strtotime('-1 hour')));
echo "测试1 - 新技能（100赞10踩，1小时前）: {$score1}\n";

// 测试2: 老技能，高投票
$score2 = calculate_hot_score(100, 10, date('c', strtotime('-48 hours')));
echo "测试2 - 老技能（100赞10踩，48小时前）: {$score2}\n";

// 测试3: 新技能，低投票
$score3 = calculate_hot_score(5, 0, date('c', strtotime('-30 minutes')));
echo "测试3 - 新技能（5赞0踩，30分钟前）: {$score3}\n";

// 测试4: 负分技能
$score4 = calculate_hot_score(10, 50, date('c', strtotime('-2 hours')));
echo "测试4 - 负分技能（10赞50踩，2小时前）: {$score4}\n";

// 测试5: 零投票
$score5 = calculate_hot_score(0, 0, date('c', strtotime('-1 hour')));
echo "测试5 - 零投票（0赞0踩，1小时前）: {$score5}\n";

echo "\n=== 验证排序（新技能应该排名更高）===\n";
$skills = [
    ['name' => '老技能', 'upvotes' => 100, 'downvotes' => 10, 'created_at' => date('c', strtotime('-48 hours'))],
    ['name' => '新技能', 'upvotes' => 100, 'downvotes' => 10, 'created_at' => date('c', strtotime('-1 hour'))],
    ['name' => '冷门技能', 'upvotes' => 5, 'downvotes' => 0, 'created_at' => date('c', strtotime('-30 minutes'))],
];

$skills = update_all_hot_scores($skills);

echo "排序结果：\n";
foreach ($skills as $i => $skill) {
    echo ($i + 1) . ". {$skill['name']} (hot_score: {$skill['hot_score']})\n";
}

echo "\n=== 争议度测试 ===\n";
echo "高争议（50赞50踩）: " . calculate_controversy(50, 50) . "\n";
echo "低争议（100赞10踩）: " . calculate_controversy(100, 10) . "\n";
echo "无争议（10赞0踩）: " . calculate_controversy(10, 0) . "\n";

echo "\n=== 好评率测试 ===\n";
echo "90%好评（90赞10踩）: " . get_upvote_ratio(90, 10) . "\n";
echo "50%好评（50赞50踩）: " . get_upvote_ratio(50, 50) . "\n";

echo "\n✅ 测试完成\n";
