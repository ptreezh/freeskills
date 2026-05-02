<?php
/**
 * P0集成E2E测试
 * 测试所有P0模块集成后的完整流程
 */

require_once __DIR__ . '/../../includes/recommendation/hot_ranking.php';
require_once __DIR__ . '/../../includes/vote_system.php';
require_once __DIR__ . '/../../includes/evaluation_anti_spam.php';
require_once __DIR__ . '/../../includes/content_hash_dedup.php';

echo "=== P0集成E2E测试 ===\n\n";

$passed = 0;
$failed = 0;

// ========== 测试1: 热榜排序完整流程 ==========
echo "--- 测试1: 热榜排序 ---\n";

$skills = [
    ['id' => 'skill_1', 'name' => '新技能', 'upvotes' => 50, 'downvotes' => 5, 'created_at' => date('c', strtotime('-1 hour'))],
    ['id' => 'skill_2', 'name' => '老技能', 'upvotes' => 100, 'downvotes' => 10, 'created_at' => date('c', strtotime('-72 hours'))],
    ['id' => 'skill_3', 'name' => '热门新技能', 'upvotes' => 200, 'downvotes' => 20, 'created_at' => date('c', strtotime('-2 hours'))],
];

foreach ($skills as &$skill) {
    $skill['hot_score'] = calculate_hot_score($skill['upvotes'], $skill['downvotes'], $skill['created_at']);
}
unset($skill);

usort($skills, function($a, $b) {
    return $b['hot_score'] <=> $a['hot_score'];
});

echo "排序结果:\n";
foreach ($skills as $i => $skill) {
    echo ($i + 1) . ". {$skill['name']} (hot_score: {$skill['hot_score']})\n";
}

// 验证：热门新技能应排第一
if ($skills[0]['name'] === '热门新技能') {
    echo "✅ 热榜排序正确\n";
    $passed++;
} else {
    echo "❌ 热榜排序错误\n";
    $failed++;
}

// ========== 测试2: Delta投票完整流程 ==========
echo "\n--- 测试2: Delta投票 ---\n";

$voteSystem = new VoteSystem();

// 测试VOTE_DELTA
$delta = $voteSystem->calculateVoteDelta('none', 'upvote');
if ($delta['score'] === 1) {
    echo "✅ 新upvote正确\n";
    $passed++;
} else {
    echo "❌ 新upvote错误\n";
    $failed++;
}

$delta = $voteSystem->calculateVoteDelta('upvote', 'downvote');
if ($delta['score'] === -2) {
    echo "✅ 改投票正确\n";
    $passed++;
} else {
    echo "❌ 改投票错误\n";
    $failed++;
}

// ========== 测试3: 5层防刷完整流程 ==========
echo "\n--- 测试3: 5层防刷 ---\n";

$antiSpam = new EvaluationAntiSpam();

// 第1层：使用门槛
if (!$antiSpam->canEvaluate('user_1', 'skill_1', 3)) {
    echo "✅ 第1层：使用门槛正确\n";
    $passed++;
} else {
    echo "❌ 第1层：使用门槛错误\n";
    $failed++;
}

// 第2层：权重计算
$weight = $antiSpam->getWeight(50);
if ($weight === 2.0) {
    echo "✅ 第2层：权重计算正确\n";
    $passed++;
} else {
    echo "❌ 第2层：权重计算错误\n";
    $failed++;
}

// 第4层：唯一性
$antiSpam->evaluate('user_2', 'skill_1', 80);
if (!$antiSpam->canEvaluate('user_2', 'skill_1')) {
    echo "✅ 第4层：唯一性正确\n";
    $passed++;
} else {
    echo "❌ 第4层：唯一性错误\n";
    $failed++;
}

// ========== 测试4: 内容去重完整流程 ==========
echo "\n--- 测试4: 内容去重 ---\n";

$dedup = new ContentHashDedup();

$hash1 = $dedup->calculateHash(['code.php' => '<?php echo "hello";']);
$hash2 = $dedup->calculateHash(['code.php' => '<?php echo "hello";']);
$hash3 = $dedup->calculateHash(['code.php' => '<?php echo "world";']);

if ($hash1 === $hash2 && $hash1 !== $hash3) {
    echo "✅ 哈希计算正确\n";
    $passed++;
} else {
    echo "❌ 哈希计算错误\n";
    $failed++;
}

$dedup->register('skill_orig', $hash1, 'Original', 'author_1');
if ($dedup->isDuplicate($hash1)) {
    echo "✅ 重复检测正确\n";
    $passed++;
} else {
    echo "❌ 重复检测错误\n";
    $failed++;
}

// ========== 总结 ==========
echo "\n=== E2E测试结果 ===\n";
echo "通过: {$passed}\n";
echo "失败: {$failed}\n";
echo "总计: " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\n✅ 所有E2E测试通过！P0集成完成\n";
} else {
    echo "\n❌ 有E2E测试失败\n";
}
