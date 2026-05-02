<?php
/**
 * Delta投票系统
 * 
 * 基于skills-arena-complete的vote_system.py实现
 * 使用VOTE_DELTA表驱动设计，统一新投票/改投票/取消投票三种场景
 * 
 * @package FreeAgentSkills
 * @version 1.0.0
 */

class VoteSystem
{
    /**
     * 目标类型到数据表的映射
     */
    const TARGET_CONFIG = [
        'skill' => [
            'table' => 'skills',
            'id_column' => 'skill_id',
            'upvotes_col' => 'upvotes',
            'downvotes_col' => 'downvotes',
            'score_col' => 'vote_score'
        ],
        'comment' => [
            'table' => 'comments',
            'id_column' => 'comment_id',
            'upvotes_col' => 'upvotes',
            'downvotes_col' => 'downvotes',
            'score_col' => 'vote_score'
        ]
    ];

    /**
     * 投票类型变化对应的增量映射
     * 格式: [旧投票类型, 新投票类型] => [up增量, down增量, score增量]
     */
    const VOTE_DELTA = [
        'upvote:new'       => ['up' => 1,  'down' => 0,  'score' => 1],
        'downvote:new'     => ['up' => 0,  'down' => 1,  'score' => -1],
        'upvote:cancel'    => ['up' => -1, 'down' => 0,  'score' => -1],
        'downvote:cancel'  => ['up' => 0,  'down' => -1, 'score' => 1],
        'upvote:downvote'  => ['up' => -1, 'down' => 1,  'score' => -2],
        'downvote:upvote'  => ['up' => 1,  'down' => -1, 'score' => 2],
    ];

    /**
     * 计算投票增量
     * 
     * @param string $oldVote 旧投票类型（'upvote', 'downvote', 或 'none'表示新投票）
     * @param string $newVote 新投票类型（'upvote', 'downvote', 或 'cancel'）
     * @return array ['up' => int, 'down' => int, 'score' => int]
     * @throws InvalidArgumentException
     */
    public function calculateVoteDelta(string $oldVote, string $newVote): array
    {
        $key = $oldVote === 'none' ? "{$newVote}:new" : "{$oldVote}:{$newVote}";
        
        if (!isset(self::VOTE_DELTA[$key])) {
            throw new InvalidArgumentException(
                "Invalid vote combination: {$oldVote} -> {$newVote}"
            );
        }
        
        return self::VOTE_DELTA[$key];
    }

    /**
     * 验证投票参数
     * 
     * @param string $targetType
     * @param string $voteType
     * @return bool
     * @throws InvalidArgumentException
     */
    public function validateVoteParams(string $targetType, string $voteType): bool
    {
        if (!isset(self::TARGET_CONFIG[$targetType])) {
            throw new InvalidArgumentException(
                "Invalid target_type: {$targetType}. Must be 'skill' or 'comment'"
            );
        }

        if (!in_array($voteType, ['upvote', 'downvote', 'cancel'])) {
            throw new InvalidArgumentException(
                "Invalid vote_type: {$voteType}. Must be 'upvote', 'downvote', or 'cancel'"
            );
        }

        return true;
    }
}
