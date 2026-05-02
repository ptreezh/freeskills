<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang'] ?? 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(t('page.validation_process.title')); ?> - FreeAgentSkills.com</title>
    <link rel="stylesheet" href="<?php echo url('assets/css/style.css'); ?>">
</head>
<body>
    <?php include __DIR__ . '/header.html.php'; ?>

    <div class="container validation-page">
        <h1><?php echo htmlspecialchars(t('page.validation_process.title')); ?></h1>
        <p class="intro"><?php echo htmlspecialchars(t('page.validation_process.intro')); ?></p>

        <!-- Why Trust Section -->
        <section class="validation-section">
            <h2>🛡️ <?php echo htmlspecialchars(t('page.validation_process.why_trust.title')); ?></h2>
            <p><?php echo htmlspecialchars(t('page.validation_process.why_trust.description')); ?></p>

            <div class="stats-showcase">
                <div class="showcase-item">
                    <div class="showcase-number"><?php echo $page_title['skills_count']; ?>+</div>
                    <div class="showcase-label">Verified Skills</div>
                </div>
                <div class="showcase-item">
                    <div class="showcase-number">100%</div>
                    <div class="showcase-label">Standard Compliant</div>
                </div>
                <div class="showcase-item">
                    <div class="showcase-number"><?php echo number_format($page_title['rejected_count']); ?></div>
                    <div class="showcase-label">Rejected Submissions</div>
                </div>
                <div class="showcase-item">
                    <div class="showcase-number">0</div>
                    <div class="showcase-label">Security Issues</div>
                </div>
            </div>
        </section>

        <!-- 6-Step Process Detail -->
        <section class="validation-section">
            <h2>📋 <?php echo htmlspecialchars(t('page.validation_process.process_detail.title')); ?></h2>

            <div class="process-detail-list">
                <div class="process-detail-item">
                    <div class="step-badge">Step 1</div>
                    <div class="process-detail-content">
                        <h3>📥 Repository Clone</h3>
                        <p>We securely clone the repository to our isolated validation environment. This ensures safe examination of source code without affecting the original repository.</p>
                        <div class="check-item">✅ Secure git clone with depth 1</div>
                        <div class="check-item">✅ Isolated validation environment</div>
                        <div class="check-item">✅ Automatic cleanup after validation</div>
                    </div>
                </div>

                <div class="process-detail-item">
                    <div class="step-badge">Step 2</div>
                    <div class="process-detail-content">
                        <h3>✅ agentskills.io Standard Compliance</h3>
                        <p>Every skill MUST comply with agentskills.io standards. We verify:</p>
                        <div class="check-item">✅ SKILL.md file exists</div>
                        <div class="check-item">✅ YAML frontmatter format is correct</div>
                        <div class="check-item">✅ Required fields (name, description) present</div>
                        <div class="check-item">✅ Description content is sufficient (≥50 characters)</div>
                        <div class="reject-item">❌ <strong>REJECT</strong> if SKILL.md is missing</div>
                    </div>
                </div>

                <div class="process-detail-item">
                    <div class="step-badge">Step 3</div>
                    <div class="process-detail-content">
                        <h3>🔒 Security Audit</h3>
                        <p>Deep code scanning to detect security vulnerabilities. Zero tolerance for critical issues:</p>
                        <div class="reject-item">❌ <strong>REJECT</strong> if any critical issue found:</div>
                        <div class="reject-item">❌ eval() - Code injection risk</div>
                        <div class="reject-item">❌ exec() - Command injection risk</div>
                        <div class="reject-item">❌ system() - Command injection risk</div>
                        <div class="reject-item">❌ shell_exec() - Command injection risk</div>
                        <div class="reject-item">❌ passthru() - Command injection risk</div>
                        <div class="warning-item">⚠️ <strong>WARNING</strong> (deduct points but don't reject):</div>
                        <div class="warning-item">⚠️ Unvalidated user input</div>
                        <div class="warning-item">⚠️ Unsafe file operations</div>
                        <div class="warning-item">⚠️ Sensitive files exposed</div>
                    </div>
                </div>

                <div class="process-detail-item">
                    <div class="step-badge">Step 4</div>
                    <div class="process-detail-content">
                        <h3>✔️ Functionality Verification</h3>
                        <p>Validate that the skill is complete and usable:</p>
                        <div class="check-item">✅ SKILL.md file is readable</div>
                        <div class="check-item">✅ Skill description is clear (≥30 characters)</div>
                        <div class="check-item">✅ Has usage instructions or examples</div>
                        <div class="check-item">✅ Can be used in Claude Code</div>
                        <div class="reject-item">❌ <strong>REJECT</strong> if functionality is unclear</div>
                    </div>
                </div>

                <div class="process-detail-item">
                    <div class="step-badge">Step 5</div>
                    <div class="process-detail-content">
                        <h3>📊 Quality Scoring</h3>
                        <p>Each skill is rated against strict criteria (0-100 scale):</p>
                        <div class="score-breakdown">
                            <div class="score-item">
                                <span class="score-label">Base Score</span>
                                <span class="score-value">+50</span>
                            </div>
                            <div class="score-item">
                                <span class="score-label">Security (no critical issues)</span>
                                <span class="score-value">+30</span>
                            </div>
                            <div class="score-item">
                                <span class="score-label">Functionality (passes checks)</span>
                                <span class="score-value">+10</span>
                            </div>
                            <div class="score-item">
                                <span class="score-label">README.md</span>
                                <span class="score-value">+3</span>
                            </div>
                            <div class="score-item">
                                <span class="score-label">Examples/Tests</span>
                                <span class="score-value">+2</span>
                            </div>
                            <div class="score-item negative">
                                <span class="score-label">Security Warnings</span>
                                <span class="score-value">-2 each</span>
                            </div>
                        </div>
                        <div class="pass-threshold">
                            <strong>Pass Threshold: ≥70 points</strong><br>
                            Skills scoring below 70 are rejected and must be improved before resubmission.
                        </div>
                    </div>
                </div>

                <div class="process-detail-item">
                    <div class="step-badge">Step 6</div>
                    <div class="process-detail-content">
                        <h3>🚀 Publication</h3>
                        <p>Only skills passing all 6 steps are published to the platform:</p>
                        <div class="check-item">✅ Added to skills.json database</div>
                        <div class="check-item">✅ Visible on homepage and browse page</div>
                        <div class="check-item">✅ Available for download and use</div>
                        <div class="check-item">✅ Users can rate, review, and bookmark</div>
                        <div class="info-item">ℹ️ Validation log is saved for full traceability</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Commitment Section -->
        <section class="validation-section commitment">
            <h2>💎 Our Commitment</h2>
            <div class="commitment-grid">
                <div class="commitment-card">
                    <div class="commitment-icon">🔒</div>
                    <h3>Security First</h3>
                    <p>We never compromise on security. Critical vulnerabilities = automatic rejection. No exceptions.</p>
                </div>
                <div class="commitment-card">
                    <div class="commitment-icon">✅</div>
                    <h3>Quality Over Quantity</h3>
                    <p>We've rejected <?php echo number_format($page_title['rejected_count']); ?> low-quality submissions to maintain high standards.</p>
                </div>
                <div class="commitment-card">
                    <div class="commitment-icon">🔍</div>
                    <h3>Full Transparency</h3>
                    <p>Every validation step is documented. Users can trust that every skill has been thoroughly checked.</p>
                </div>
                <div class="commitment-card">
                    <div class="commitment-icon">🚀</div>
                    <h3>Claude Code Ready</h3>
                    <p>100% of our skills are compatible with Claude Code and ready to use immediately.</p>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section class="validation-section">
            <h2>❓ Frequently Asked Questions</h2>
            <div class="faq-list">
                <div class="faq-item">
                    <h4>How long does validation take?</h4>
                    <p>Most validations complete within seconds to a few minutes. The process is fully automated for efficiency while maintaining strict standards.</p>
                </div>
                <div class="faq-item">
                    <h4>What if my skill is rejected?</h4>
                    <p>You'll receive detailed feedback about why it was rejected. Fix the issues and resubmit. Common reasons include: missing SKILL.md, security vulnerabilities, or insufficient documentation.</p>
                </div>
                <div class="faq-item">
                    <h4>Can I request manual review?</h4>
                    <p>Yes. If you believe your skill was incorrectly rejected, you can contact us for manual review. However, automated validation is strictly enforced for consistency.</p>
                </div>
                <div class="faq-item">
                    <h4>How often are skills re-validated?</h4>
                    <p>Published skills are continuously monitored. If security issues are discovered later, skills are immediately marked for review and potentially removed.</p>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="validation-cta">
            <h2>Ready to Submit Your Skill?</h2>
            <p>Join our community of high-quality, secure, and verified Agent Skills.</p>
            <div class="cta-buttons">
                <a href="<?php echo url('upload.php'); ?>" class="btn btn-primary btn-large">Upload Your Skill</a>
                <a href="<?php echo url('browse.php'); ?>" class="btn btn-secondary btn-large">Browse Verified Skills</a>
            </div>
        </section>
    </div>

    <?php include __DIR__ . '/footer.html.php'; ?>
</body>
</html>
