<?php
/**
 * Agent Skills Quality Control & Security Validator
 * 严格的质量控制和安全性验证系统
 *
 * 每个新技能必须通过以下审核才能入库：
 * 1. agentskills.io 标准合规性检查
 * 2. 代码安全性核验
 * 3. 功能完整性验证
 * 4. 只有通过所有检查才能入库上架
 */

class SkillValidator {

    private $tempDir;
    private $validationErrors = [];
    private $validationWarnings = [];
    private $validationScore = 0;

    public function __construct() {
        $this->tempDir = __DIR__ . '/../temp/validation';
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
    }

    /**
     * 主验证入口 - 执行所有检查
     *
     * @param string $repoUrl GitHub repository URL
     * @return array 验证结果
     */
    public function validate($repoUrl) {
        echo "\n=== 开始严格质量审核 ===\n";
        echo "仓库: $repoUrl\n\n";

        // 重置验证状态
        $this->validationErrors = [];
        $this->validationWarnings = [];
        $this->validationScore = 0;

        // 提取仓库信息
        preg_match('/github\.com\/([\w-]+\/[\w-]+)/', $repoUrl, $matches);
        $repoSlug = $matches[1] ?? null;

        if (!$repoSlug) {
            $this->addError('INVALID_URL', '无效的 GitHub URL');
            return $this->getResult(false);
        }

        // 步骤 1: 克隆仓库
        echo "[1/6] 克隆仓库...\n";
        $clonePath = $this->cloneRepository($repoSlug);
        if (!$clonePath) {
            $this->addError('CLONE_FAILED', '无法克隆仓库');
            return $this->getResult(false);
        }
        echo "✅ 克隆成功\n\n";

        // 步骤 2: agentskills.io 标准合规性检查
        echo "[2/6] agentskills.io 标准合规性检查...\n";
        $skillMdFiles = $this->findSkillMdFiles($clonePath);

        if (count($skillMdFiles) === 0) {
            $this->addError('NO_SKILL_MD', '未找到 SKILL.md 文件，不符合 agentskills.io 标准');
            $this->cleanup($clonePath);
            return $this->getResult(false);
        }

        echo "✅ 找到 " . count($skillMdFiles) . " 个 SKILL.md 文件\n";

        $complianceResults = [];
        foreach ($skillMdFiles as $skillMdFile) {
            $result = $this->checkAgentSkillsCompliance($skillMdFile, $clonePath);
            $complianceResults[] = $result;
        }

        // 检查是否所有技能都合规
        $allCompliant = true;
        foreach ($complianceResults as $result) {
            if (!$result['compliant']) {
                $allCompliant = false;
                $this->addError('COMPLIANCE_FAILED', $result['skill_name'] . ': ' . $result['error']);
            }
        }

        if (!$allCompliant) {
            $this->cleanup($clonePath);
            return $this->getResult(false);
        }

        echo "✅ 所有技能符合 agentskills.io 标准\n\n";

        // 步骤 3: 代码安全性核验
        echo "[3/6] 代码安全性核验...\n";
        $securityResults = $this->performSecurityCheck($clonePath, $skillMdFiles);

        if (!$securityResults['passed']) {
            foreach ($securityResults['issues'] as $issue) {
                if ($issue['severity'] === 'critical') {
                    $this->addError('SECURITY_CRITICAL', $issue['description']);
                } else {
                    $this->addWarning('SECURITY_WARNING', $issue['description']);
                }
            }
        }

        if (count($this->validationErrors) > 0) {
            echo "❌ 发现严重安全问题，拒绝入库\n";
            $this->cleanup($clonePath);
            return $this->getResult(false);
        }

        echo "✅ 安全性检查通过\n";

        if (count($this->validationWarnings) > 0) {
            echo "⚠️  发现 " . count($this->validationWarnings) . " 个安全警告\n";
        }
        echo "\n";

        // 步骤 4: 功能完整性验证
        echo "[4/6] 功能完整性验证...\n";
        $functionalResults = $this->verifyFunctionality($clonePath, $complianceResults);

        if (!$functionalResults['passed']) {
            foreach ($functionalResults['issues'] as $issue) {
                $this->addError('FUNCTIONALITY', $issue);
            }
            $this->cleanup($clonePath);
            return $this->getResult(false);
        }

        echo "✅ 功能完整性验证通过\n\n";

        // 步骤 5: 元数据提取和验证
        echo "[5/6] 提取和验证技能元数据...\n";
        $skillsMetadata = [];
        foreach ($complianceResults as $result) {
            $metadata = $this->extractMetadata($result);
            if ($metadata) {
                $skillsMetadata[] = $metadata;
            }
        }

        echo "✅ 成功提取 " . count($skillsMetadata) . " 个技能的元数据\n\n";

        // 步骤 6: 计算质量分数
        echo "[6/6] 计算质量分数...\n";
        $this->calculateQualityScore($complianceResults, $securityResults, $functionalResults);
        echo "✅ 质量分数: " . $this->validationScore . "/100\n\n";

        // 清理
        $this->cleanup($clonePath);

        // 返回成功结果
        return $this->getResult(true, $skillsMetadata);
    }

    /**
     * 步骤 1: 克隆仓库
     */
    private function cloneRepository($repoSlug) {
        $clonePath = $this->tempDir . '/' . str_replace('/', '-', $repoSlug);

        // 清理已存在的克隆
        if (is_dir($clonePath)) {
            exec('rd /s /q "' . $clonePath . '" 2>nul');
        }

        // 克隆仓库
        $gitCommand = 'git clone --depth 1 https://github.com/' . $repoSlug . ' "' . $clonePath . '"';
        exec($gitCommand, $output, $returnCode);

        if ($returnCode !== 0) {
            return null;
        }

        return $clonePath;
    }

    /**
     * 查找所有 SKILL.md 文件
     */
    private function findSkillMdFiles($clonePath) {
        $skillMdFiles = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($clonePath, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getFilename() === 'SKILL.md') {
                $skillMdFiles[] = $file->getPathname();
            }
        }

        return $skillMdFiles;
    }

    /**
     * 步骤 2: agentskills.io 标准合规性检查
     */
    private function checkAgentSkillsCompliance($skillMdPath, $clonePath) {
        $content = file_get_contents($skillMdPath);
        $skillDir = dirname($skillMdPath);
        $skillName = basename($skillDir);

        $result = [
            'skill_name' => $skillName,
            'compliant' => true,
            'error' => null,
            'yaml_frontmatter' => false,
            'required_fields' => [],
            'missing_fields' => []
        ];

        // 检查 1: YAML frontmatter
        if (!preg_match('/^---(.*?)---/s', $content, $matches)) {
            $result['compliant'] = false;
            $result['error'] = '缺少 YAML frontmatter';
            return $result;
        }

        $result['yaml_frontmatter'] = true;

        // 检查 2: 必需字段
        $yamlContent = $matches[1];
        $requiredFields = ['name', 'description'];
        $presentFields = [];

        foreach ($requiredFields as $field) {
            if (preg_match('/' . $field . ':\s*(.+)/i', $yamlContent)) {
                $presentFields[] = $field;
            } else {
                $result['missing_fields'][] = $field;
            }
        }

        $result['required_fields'] = $presentFields;

        if (count($result['missing_fields']) > 0) {
            $result['compliant'] = false;
            $result['error'] = '缺少必需字段: ' . implode(', ', $result['missing_fields']);
            return $result;
        }

        // 检查 3: 至少有一些内容描述
        $contentWithoutYaml = preg_replace('/^---.*?---\s*/s', '', $content);
        if (strlen(trim($contentWithoutYaml)) < 50) {
            $result['compliant'] = false;
            $result['error'] = '技能描述内容太少（至少需要50字符）';
            return $result;
        }

        // 检查 4: 目录结构（可选但推荐）
        $hasReadme = file_exists($skillDir . '/README.md');
        $hasExamples = is_dir($skillDir . '/examples') || is_dir($skillDir . '/tests');

        $result['has_readme'] = $hasReadme;
        $result['has_examples'] = $hasExamples;

        return $result;
    }

    /**
     * 步骤 3: 代码安全性核验
     */
    private function performSecurityCheck($clonePath, $skillMdFiles) {
        $result = [
            'passed' => true,
            'issues' => []
        ];

        // 检查所有代码文件
        $codeFiles = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($clonePath, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $extension = strtolower($file->getExtension());
                if (in_array($extension, ['php', 'js', 'py', 'sh', 'bash'])) {
                    $codeFiles[] = $file->getPathname();
                }
            }
        }

        // 安全检查规则
        $patterns = [
            // Critical patterns
            [
                'pattern' => '/eval\s*\(/i',
                'description' => '发现 eval() 函数调用 - 可能存在代码注入风险',
                'severity' => 'critical',
                'file_extensions' => ['php', 'js']
            ],
            [
                'pattern' => '/exec\s*\(/i',
                'description' => '发现 exec() 函数调用 - 可能存在命令注入风险',
                'severity' => 'critical',
                'file_extensions' => ['php', 'py']
            ],
            [
                'pattern' => '/system\s*\(/i',
                'description' => '发现 system() 函数调用 - 可能存在命令注入风险',
                'severity' => 'critical',
                'file_extensions' => ['php', 'py']
            ],
            [
                'pattern' => '/shell_exec\s*\(/i',
                'description' => '发现 shell_exec() 函数调用 - 可能存在命令注入风险',
                'severity' => 'critical',
                'file_extensions' => ['php']
            ],
            [
                'pattern' => '/passthru\s*\(/i',
                'description' => '发现 passthru() 函数调用 - 可能存在命令注入风险',
                'severity' => 'critical',
                'file_extensions' => ['php']
            ],
            // Warning patterns
            [
                'pattern' => '/\$_(GET|POST|REQUEST)\[/i',
                'description' => '直接使用用户输入 - 应该进行验证和过滤',
                'severity' => 'warning',
                'file_extensions' => ['php']
            ],
            [
                'pattern' => '/curl_exec\s*\(/i',
                'description' => '发现 curl_exec() - 确保 URL 已验证',
                'severity' => 'warning',
                'file_extensions' => ['php']
            ],
            [
                'pattern' => '/file_get_contents\s*\(\s*\$/i',
                'description' => '发现 file_get_contents() - 可能存在路径遍历风险',
                'severity' => 'warning',
                'file_extensions' => ['php']
            ],
            [
                'pattern' => '/include\s*\(|require\s*\(/i',
                'description' => '发现 include/require - 可能存在文件包含风险',
                'severity' => 'warning',
                'file_extensions' => ['php']
            ]
        ];

        foreach ($codeFiles as $codeFile) {
            $content = file_get_contents($codeFile);
            $extension = strtolower(pathinfo($codeFile, PATHINFO_EXTENSION));

            foreach ($patterns as $patternRule) {
                if (!in_array($extension, $patternRule['file_extensions'])) {
                    continue;
                }

                if (preg_match($patternRule['pattern'], $content)) {
                    $result['issues'][] = [
                        'severity' => $patternRule['severity'],
                        'description' => $patternRule['description'],
                        'file' => str_replace($clonePath, '', $codeFile)
                    ];

                    if ($patternRule['severity'] === 'critical') {
                        $result['passed'] = false;
                    }
                }
            }
        }

        // 检查是否包含敏感文件
        $sensitiveFiles = ['.env', 'config.php', 'secrets.json', 'private.key', '.pem'];
        foreach ($sensitiveFiles as $sensitiveFile) {
            if (file_exists($clonePath . '/' . $sensitiveFile)) {
                $result['issues'][] = [
                    'severity' => 'warning',
                    'description' => "发现敏感文件: $sensitiveFile - 请确保不包含真实凭据",
                    'file' => $sensitiveFile
                ];
            }
        }

        return $result;
    }

    /**
     * 步骤 4: 功能完整性验证
     */
    private function verifyFunctionality($clonePath, $complianceResults) {
        $result = [
            'passed' => true,
            'issues' => []
        ];

        foreach ($complianceResults as $skillResult) {
            $skillDir = dirname($skillResult['skill_md_path'] ?? '');

            // 检查 SKILL.md 可读
            if (!is_readable($skillDir . '/SKILL.md')) {
                $result['issues'][] = $skillResult['skill_name'] . ': SKILL.md 文件不可读';
                $result['passed'] = false;
                continue;
            }

            // 检查技能描述是否清晰
            $skillMdContent = file_get_contents($skillDir . '/SKILL.md');
            $yamlRemoved = preg_replace('/^---.*?---\s*/s', '', $skillMdContent);

            if (strlen(trim($yamlRemoved)) < 30) {
                $result['issues'][] = $skillResult['skill_name'] . ': 技能描述太少，无法理解功能';
                $result['passed'] = false;
            }

            // 检查是否有使用示例（推荐）
            if (!file_exists($skillDir . '/README.md') && !file_exists($skillDir . '/examples.md')) {
                $result['issues'][] = $skillResult['skill_name'] . ': 缺少使用说明或示例（推荐添加）';
            }
        }

        return $result;
    }

    /**
     * 步骤 5: 提取元数据
     */
    private function extractMetadata($complianceResult) {
        // 这个方法将在实际使用时，从合规性检查结果中提取完整的元数据
        return [
            'name' => $complianceResult['skill_name'],
            'compliant' => $complianceResult['compliant'],
            'has_readme' => $complianceResult['has_readme'] ?? false,
            'has_examples' => $complianceResult['has_examples'] ?? false
        ];
    }

    /**
     * 步骤 6: 计算质量分数
     */
    private function calculateQualityScore($complianceResults, $securityResults, $functionalResults) {
        $score = 0;

        // 基础分：通过合规性检查
        $score += 50;

        // 安全性加分
        if ($securityResults['passed']) {
            $score += 30;
        }

        // 功能完整性加分
        if ($functionalResults['passed']) {
            $score += 10;
        }

        // 文档加分
        foreach ($complianceResults as $result) {
            if (isset($result['has_readme']) && $result['has_readme']) {
                $score += 3;
            }
            if (isset($result['has_examples']) && $result['has_examples']) {
                $score += 2;
            }
        }

        // 安全警告扣分
        foreach ($securityResults['issues'] as $issue) {
            if ($issue['severity'] === 'warning') {
                $score -= 2;
            }
        }

        // 确保分数在 0-100 之间
        $this->validationScore = max(0, min(100, $score));
    }

    /**
     * 添加错误
     */
    private function addError($code, $message) {
        $this->validationErrors[] = [
            'code' => $code,
            'message' => $message
        ];
    }

    /**
     * 添加警告
     */
    private function addWarning($code, $message) {
        $this->validationWarnings[] = [
            'code' => $code,
            'message' => $message
        ];
    }

    /**
     * 获取验证结果
     */
    private function getResult($success, $skillsMetadata = null) {
        return [
            'success' => $success,
            'errors' => $this->validationErrors,
            'warnings' => $this->validationWarnings,
            'quality_score' => $this->validationScore,
            'skills' => $skillsMetadata ?? [],
            'can_proceed' => $success && count($this->validationErrors) === 0
        ];
    }

    /**
     * 清理临时文件
     */
    private function cleanup($clonePath) {
        if (is_dir($clonePath)) {
            exec('rd /s /q "' . $clonePath . '" 2>nul');
        }
    }

    /**
     * 打印验证报告
     */
    public function printReport($validationResult) {
        echo "\n=== 验证报告 ===\n\n";

        echo "状态: " . ($validationResult['success'] ? '✅ 通过' : '❌ 失败') . "\n";
        echo "质量分数: " . $validationResult['quality_score'] . "/100\n";
        echo "可继续入库: " . ($validationResult['can_proceed'] ? '是' : '否') . "\n\n";

        if (count($validationResult['errors']) > 0) {
            echo "错误 (" . count($validationResult['errors']) . "):\n";
            foreach ($validationResult['errors'] as $error) {
                echo "  ❌ [{$error['code']}] {$error['message']}\n";
            }
            echo "\n";
        }

        if (count($validationResult['warnings']) > 0) {
            echo "警告 (" . count($validationResult['warnings']) . "):\n";
            foreach ($validationResult['warnings'] as $warning) {
                echo "  ⚠️  [{$warning['code']}] {$warning['message']}\n";
            }
            echo "\n";
        }

        if ($validationResult['can_proceed']) {
            echo "✅ 该技能已通过所有审核，可以入库上架！\n\n";
        } else {
            echo "❌ 该技能未通过审核，不能入库！\n\n";
        }
    }
}
?>
