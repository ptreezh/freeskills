<?php
/**
 * 内容哈希去重系统
 * 
 * 基于skills-arena-complete的内容去重设计
 * 防止重复上传相同内容的Skill
 * 
 * @package FreeAgentSkills
 * @version 1.0.0
 */

class ContentHashDedup
{
    /** @var array 三级注册表 */
    private $registry = [];       // by skill_id
    private $byHash = [];         // by hash
    private $byName = [];         // by name
    private $byAuthor = [];       // by author

    /**
     * 计算Skill内容的SHA-256哈希
     * 
     * @param array $files 文件数组 [filename => content]
     * @return string SHA-256哈希（64字符）
     */
    public function calculateHash(array $files): string
    {
        $content = '';
        ksort($files); // 确保顺序一致
        
        foreach ($files as $name => $code) {
            $content .= "{$name}:{$code};";
        }
        
        return hash('sha256', $content);
    }

    /**
     * 注册新Skill
     * 
     * @param string $skillId 技能ID
     * @param string $hash SHA-256哈希
     * @param string $name 技能名称
     * @param string $author 作者ID
     */
    public function register(string $skillId, string $hash, string $name, string $author): void
    {
        $this->registry[$skillId] = compact('hash', 'name', 'author');
        $this->byHash[$hash] = $skillId;
        
        if (!isset($this->byName[$name])) {
            $this->byName[$name] = [];
        }
        $this->byName[$name][] = $skillId;
        
        if (!isset($this->byAuthor[$author])) {
            $this->byAuthor[$author] = [];
        }
        $this->byAuthor[$author][] = $skillId;
    }

    /**
     * 检查是否重复
     * 
     * @param string $hash SHA-256哈希
     * @return bool
     */
    public function isDuplicate(string $hash): bool
    {
        return isset($this->byHash[$hash]);
    }

    /**
     * 查找原版
     * 
     * @param string $hash SHA-256哈希
     * @return string|null
     */
    public function findOriginal(string $hash): ?string
    {
        return $this->byHash[$hash] ?? null;
    }

    /**
     * 按名称查找
     * 
     * @param string $name 技能名称
     * @return array
     */
    public function findByName(string $name): array
    {
        return $this->byName[$name] ?? [];
    }

    /**
     * 按作者查找
     * 
     * @param string $author 作者ID
     * @return array
     */
    public function findByAuthor(string $author): array
    {
        return $this->byAuthor[$author] ?? [];
    }

    /**
     * 按哈希查找
     * 
     * @param string $hash SHA-256哈希
     * @return string|null
     */
    public function findByHash(string $hash): ?string
    {
        return $this->byHash[$hash] ?? null;
    }

    /**
     * 处理重复上传
     * 
     * @param string $newSkillId 新技能ID
     * @param string $hash SHA-256哈希
     * @param string $newAuthor 新作者ID
     * @return array
     */
    public function handleDuplicate(string $newSkillId, string $hash, string $newAuthor): array
    {
        $originalId = $this->findOriginal($hash);
        
        return [
            'is_duplicate' => true,
            'original_id' => $originalId,
            'auto_upvote' => true,
            'message' => "Duplicate of {$originalId}, auto-upvoted"
        ];
    }

    /**
     * 获取Skill信息
     * 
     * @param string $skillId 技能ID
     * @return array|null
     */
    public function getSkill(string $skillId): ?array
    {
        return $this->registry[$skillId] ?? null;
    }
}
