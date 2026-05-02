<style>
.skill-detail-page {
    max-width: 1400px;
    margin: 0 auto;
    padding: 40px 20px;
}

/* Hero Header Section */
.skill-hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 20px;
    padding: 50px;
    color: white;
    margin-bottom: 40px;
    box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
}

.skill-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 500px;
    height: 500px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
}

.skill-hero-header {
    position: relative;
    z-index: 1;
}

.skill-hero h1 {
    font-size: 2.8em;
    font-weight: 800;
    margin: 0 0 25px 0;
    line-height: 1.2;
}

.skill-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 25px;
}

.skill-badge {
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(10px);
    padding: 8px 18px;
    border-radius: 30px;
    font-size: 0.95em;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.skill-badge.success {
    background: rgba(72, 187, 120, 0.9);
}

.skill-badge.warning {
    background: rgba(236, 201, 75, 0.9);
}

.skill-badge.info {
    background: rgba(66, 153, 225, 0.9);
}

.skill-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.meta-item {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.meta-item .label {
    font-size: 0.9em;
    opacity: 0.9;
    margin-bottom: 8px;
    font-weight: 500;
}

.meta-item .value {
    font-size: 1.4em;
    font-weight: 700;
}

/* Content Grid */
.skill-content-grid {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 30px;
}

.main-content {
    background: white;
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.content-section {
    margin-bottom: 40px;
    padding-bottom: 40px;
    border-bottom: 2px solid #e2e8f0;
}

.content-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.content-section h2 {
    font-size: 1.8em;
    font-weight: 700;
    margin: 0 0 20px 0;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 12px;
}

.content-section p {
    font-size: 1.05em;
    line-height: 1.8;
    color: #4a5568;
    margin: 15px 0;
}

/* Tags */
.tags-container {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 15px;
}

.skill-tag {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 10px 20px;
    border-radius: 25px;
    font-size: 0.95em;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
}

.skill-tag:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

/* GitHub Button */
.github-button {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: #24292e;
    color: white;
    padding: 16px 32px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.05em;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.github-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
    background: #1a1e22;
}

/* Sidebar */
.sidebar {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.sidebar-card {
    background: white;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.sidebar-card h2,
.sidebar-card h3 {
    font-size: 1.4em;
    font-weight: 700;
    margin: 0 0 20px 0;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Interaction Buttons */
.interaction-buttons {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 30px;
}

/* Upvote Button */
.upvote-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 16px 24px;
    border: 2px solid #48bb78;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    border-radius: 12px;
    font-size: 1.1em;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(72, 187, 120, 0.3);
    margin-bottom: 15px;
}

.upvote-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(72, 187, 120, 0.4);
    background: linear-gradient(135deg, #38a169 0%, #2f855a 100%);
}

.upvote-btn:active {
    transform: translateY(0);
}

.upvote-btn.voted {
    background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
    border-color: #2d3748;
}

.upvote-count {
    font-weight: 700;
}

.interaction-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 16px 24px;
    border: 2px solid #e2e8f0;
    background: white;
    border-radius: 12px;
    font-size: 1.05em;
    font-weight: 600;
    color: #4a5568;
    cursor: pointer;
    transition: all 0.3s ease;
    text-align: center;
}

.interaction-btn:hover {
    border-color: #667eea;
    background: #f7fafc;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
}

.interaction-btn:active {
    transform: translateY(0);
}

.interaction-btn.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-color: #667eea;
    color: white;
}

.interaction-btn .icon {
    font-size: 1.3em;
}

/* Rating Widget */
.rating-widget {
    text-align: center;
    padding: 25px;
    background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
    border-radius: 12px;
    margin-bottom: 20px;
}

.rating-stars {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin: 20px 0;
}

.rating-star {
    font-size: 2.5em;
    cursor: pointer;
    color: #cbd5e0;
    transition: all 0.2s ease;
}

.rating-star:hover,
.rating-star.active {
    color: #ecc94b;
    transform: scale(1.1);
}

.rating-summary {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin-top: 15px;
}

.rating-value {
    font-size: 2.2em;
    font-weight: 800;
    color: #2d3748;
}

.rating-count {
    color: #718096;
    font-size: 0.95em;
}

/* Download Section */
.download-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    color: white;
    padding: 18px 32px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 700;
    font-size: 1.1em;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(72, 187, 120, 0.3);
    margin-bottom: 15px;
}

.download-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.4);
}

.download-info {
    font-size: 0.9em;
    color: #718096;
    line-height: 1.6;
}

/* Comments Section */
.comment-form {
    background: #f7fafc;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 30px;
}

.comment-form textarea {
    width: 100%;
    padding: 16px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 1em;
    font-family: inherit;
    resize: vertical;
    min-height: 120px;
    margin-bottom: 15px;
    transition: border-color 0.3s ease;
}

.comment-form textarea:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.comment-form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.char-count {
    color: #718096;
    font-size: 0.9em;
}

.btn-submit-comment {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px 28px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-submit-comment:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.comments-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.comment-item {
    background: #f7fafc;
    padding: 25px;
    border-radius: 12px;
    border-left: 4px solid #667eea;
}

.comment-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.comment-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.3em;
    flex-shrink: 0;
}

.comment-author-name {
    font-weight: 700;
    font-size: 1.05em;
    color: #2d3748;
}

.comment-date {
    font-size: 0.9em;
    color: #718096;
}

.comment-content {
    line-height: 1.7;
    color: #4a5568;
    margin-bottom: 15px;
}

.comment-footer {
    display: flex;
    gap: 15px;
}

.comment-like-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    color: #4a5568;
    font-size: 0.95em;
}

.comment-like-btn:hover {
    border-color: #667eea;
    background: #f7fafc;
}

.no-comments {
    text-align: center;
    padding: 50px 20px;
    color: #718096;
    font-size: 1.05em;
}

/* Responsive */
@media (max-width: 1024px) {
    .skill-content-grid {
        grid-template-columns: 1fr;
    }

    .sidebar {
        order: 2;
    }

    .skill-meta-grid {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    }
}

@media (max-width: 768px) {
    .skill-hero {
        padding: 30px;
    }

    .skill-hero h1 {
        font-size: 2em;
    }

    .main-content {
        padding: 25px;
    }
}
</style>

<div class="skill-detail-page">
    <!-- Hero Section -->
    <div class="skill-hero">
        <div class="skill-hero-header">
            <h1><?php echo htmlspecialchars($skill['name']); ?></h1>

            <div class="skill-badges">
                <?php if (!empty($skill['is_github_skill'])): ?>
                    <span class="skill-badge">
                        <span>⭐</span>
                        <span><?php echo number_format($skill['stars'] ?? 0); ?> Stars</span>
                    </span>
                    <span class="skill-badge">
                        <span>🔄</span>
                        <span><?php echo number_format($skill['forks'] ?? 0); ?> Forks</span>
                    </span>
                    <span class="skill-badge">
                        <span>💻</span>
                        <span><?php echo htmlspecialchars($skill['language'] ?? 'N/A'); ?></span>
                    </span>
                    <span class="skill-badge">
                        <span>👤</span>
                        <span><?php echo htmlspecialchars($skill['author'] ?? ''); ?></span>
                    </span>
                <?php else: ?>
                    <span class="skill-badge">
                        <span>👤</span>
                        <span><?php echo htmlspecialchars($skill['author'] ?? ''); ?></span>
                    </span>
                    <span class="skill-badge">
                        <span>📦</span>
                        <span>v<?php echo htmlspecialchars($skill['version'] ?? 'N/A'); ?></span>
                    </span>
                    <span class="skill-badge">
                        <span>📅</span>
                        <span><?php echo htmlspecialchars($skill['upload_date'] ?? ''); ?></span>
                    </span>
                <?php endif; ?>

                <?php if (!empty($skill['is_github_skill'])): ?>
                    <?php if (!empty($skill['validation_status']) && $skill['validation_status'] === 'agentskills_io_compliant'): ?>
                        <span class="skill-badge success">✅ AgentSkills.io Compliant</span>
                    <?php else: ?>
                        <span class="skill-badge warning">⚠️ Not Compliant</span>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if (!empty($skill['standard_compliant'])): ?>
                        <span class="skill-badge success">✅ 标准兼容</span>
                    <?php else: ?>
                        <span class="skill-badge warning">⚠️ 待审核</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($skill['is_github_skill'])): ?>
                <div class="skill-meta-grid">
                    <div class="meta-item">
                        <div class="label">Open Issues</div>
                        <div class="value"><?php echo number_format($skill['open_issues'] ?? 0); ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="label">Watchers</div>
                        <div class="value"><?php echo number_format($skill['watchers'] ?? 0); ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="label">Size</div>
                        <div class="value"><?php echo number_format($skill['size'] ?? 0); ?> KB</div>
                    </div>
                    <div class="meta-item">
                        <div class="label">Last Updated</div>
                        <div class="value" style="font-size: 1em;">
                            <?php
                            $updated = $skill['updated_at'] ?? time();
                            $timestamp = is_numeric($updated) ? $updated : strtotime($updated);
                            echo htmlspecialchars(date('Y-m-d', $timestamp ?: time()));
                            ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Content Grid -->
    <div class="skill-content-grid">
        <!-- Main Content -->
        <div class="main-content">
            <!-- Description Section -->
            <section class="content-section">
                <h2>📝 技能描述</h2>
                <p><?php echo nl2br(htmlspecialchars($skill['description'] ?? '暂无描述')); ?></p>
            </section>

            <!-- Tags Section -->
            <section class="content-section">
                <h2>🏷️ 分类标签</h2>
                <div class="tags-container">
                    <?php
                    $tags = $skill['tags'] ?? [];
                    $categories = $skill['category'] ? [$skill['category']] : [];
                    $allTags = array_merge($categories, $tags);
                    foreach (array_slice($allTags, 0, 15) as $tag): ?>
                        <span class="skill-tag"><?php echo htmlspecialchars($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- GitHub Link -->
            <?php if (!empty($skill['is_github_skill'])): ?>
                <section class="content-section">
                    <h2>🔗 GitHub 仓库</h2>
                    <a href="<?php echo htmlspecialchars($skill['github_url'] ?? ''); ?>"
                       target="_blank"
                       class="github-button">
                        <span style="font-size: 1.5em;">💻</span>
                        <span>View on GitHub</span>
                        <span>→</span>
                    </a>
                </section>
            <?php endif; ?>

            <!-- Comments Section -->
            <section class="content-section">
                <h2>💬 评论 (<?php echo number_format($comment_count); ?>)</h2>

                <?php if ($is_logged_in): ?>
                    <div class="comment-form">
                        <textarea id="commentContent"
                                  placeholder="写下您的评论..."
                                  maxlength="1000"></textarea>
                        <div class="comment-form-actions">
                            <span class="char-count"><span id="charCount">0</span>/1000</span>
                            <button id="submitComment"
                                    class="btn-submit-comment"
                                    data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>">
                                提交评论
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; background: #f7fafc; border-radius: 12px; margin-bottom: 30px;">
                        <p style="margin: 0 0 20px 0; color: #718096;">请先登录后发表评论</p>
                        <a href="<?php echo url('login.php'); ?>"
                           style="display: inline-block; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 600;">
                            立即登录
                        </a>
                    </div>
                <?php endif; ?>

                <div class="comments-list" id="commentsList">
                    <?php if (empty($comments)): ?>
                        <div class="no-comments">
                            <p>暂无评论，快来发表第一条评论吧！</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment-item" data-comment-id="<?php echo htmlspecialchars($comment['id'] ?? ''); ?>">
                                <div class="comment-header">
                                    <div class="comment-avatar">
                                        <?php echo strtoupper(substr($comment['user_name'] ?? '?', 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="comment-author-name"><?php echo htmlspecialchars($comment['user_name'] ?? ''); ?></div>
                                        <div class="comment-date"><?php echo htmlspecialchars(date('Y-m-d H:i:s', $comment['timestamp'] ?? time())); ?></div>
                                    </div>
                                </div>
                                <div class="comment-content"><?php echo nl2br(htmlspecialchars($comment['content'] ?? '')); ?></div>
                                <div class="comment-footer">
                                    <button class="comment-like-btn" data-comment-id="<?php echo htmlspecialchars($comment['id'] ?? ''); ?>">
                                        <span>👍</span>
                                        <span><?php echo number_format($comment['likes'] ?? 0); ?></span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Sidebar -->
        <aside class="sidebar">
            <!-- Interaction Panel -->
            <div class="sidebar-card">
                <h2>❤️ 互动</h2>

                <!-- Upvote Button -->
                <button class="upvote-btn"
                        data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>"
                        aria-label="Upvote"
                        onclick="handleUpvote(this)">
                    👍 Upvote (<span class="upvote-count"><?php echo number_format($skill['upvotes'] ?? 0); ?></span>)
                </button>

                <div class="interaction-buttons">
                    <button class="interaction-btn btn-bookmark" data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>">
                        <span class="icon">☆</span>
                        <span class="text">收藏</span>
                    </button>
                    <button class="interaction-btn btn-like" data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>">
                        <span class="icon">♡</span>
                        <span class="text">点赞</span>
                    </button>
                    <button class="interaction-btn btn-share" onclick="shareSkill()">
                        <span class="icon">📤</span>
                        <span class="text">分享</span>
                    </button>
                </div>

                <div class="rating-widget" data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>">
                    <h3 style="margin: 0 0 10px 0; font-size: 1.1em;">为这个技能评分</h3>
                    <div class="rating-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="rating-star" data-rating="<?php echo $i; ?>">★</span>
                        <?php endfor; ?>
                    </div>
                    <div class="rating-summary">
                        <div>
                            <span style="font-size: 1.5em;">⭐</span>
                            <span class="rating-value"><?php echo number_format($skill['rating'] ?? 0, 1); ?></span>
                        </div>
                        <span class="rating-count"><?php echo number_format($skill['rating_count'] ?? 0); ?> 人评分</span>
                    </div>
                </div>
            </div>

            <!-- Download Panel -->
            <div class="sidebar-card">
                <h2>📥 下载</h2>
                <?php if (empty($skill['is_github_skill'])): ?>
                    <a href="<?php echo url('api/download.php?id=' . ($skill['id'] ?? '')); ?>"
                       class="download-btn"
                       data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>"
                       onclick="trackDownload(this)">
                        <span>⬇️</span>
                        <span>下载技能</span>
                    </a>
                    <p class="download-info">
                        文件大小: <?php echo number_format($skill['file_size'] ?? 0); ?> KB<br>
                        格式: .zip 压缩包
                    </p>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars(($skill['github_url'] ?? '') . '/archive/refs/heads/main.zip'); ?>"
                       class="download-btn"
                       data-skill-id="<?php echo htmlspecialchars($skill['id'] ?? ''); ?>"
                       onclick="trackDownload(this)">
                        <span>⬇️</span>
                        <span>从 GitHub 下载</span>
                    </a>
                    <p class="download-info">
                        将从 GitHub 原始仓库下载<br>
                        文件格式: .zip
                    </p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<script>
// Character counter for comment
const commentContent = document.getElementById('commentContent');
const charCount = document.getElementById('charCount');

if (commentContent && charCount) {
    commentContent.addEventListener('input', function() {
        charCount.textContent = this.value.length;
    });
}

// Submit comment
const submitCommentBtn = document.getElementById('submitComment');
if (submitCommentBtn) {
    submitCommentBtn.addEventListener('click', function() {
        const content = commentContent.value.trim();
        const skillId = this.getAttribute('data-skill-id');

        if (!content) {
            alert('请输入评论内容');
            return;
        }

        fetch('<?php echo url('api/comment.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                skill_id: skillId,
                content: content
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('评论提交成功！');
                location.reload();
            } else {
                alert('评论提交失败: ' + (data.message || '未知错误'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('评论提交失败，请稍后重试');
        });
    });
}

// Rating stars
const ratingStars = document.querySelectorAll('.rating-star');
ratingStars.forEach(star => {
    star.addEventListener('click', function() {
        const rating = this.getAttribute('data-rating');
        const skillId = document.querySelector('.rating-widget').getAttribute('data-skill-id');

        // Update visual
        ratingStars.forEach(s => {
            const sRating = parseInt(s.getAttribute('data-rating'));
            if (sRating <= rating) {
                s.classList.add('active');
            } else {
                s.classList.remove('active');
            }
        });

        // Submit rating
        fetch('<?php echo url('api/rate.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                skill_id: skillId,
                rating: rating
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('评分成功！感谢您的反馈！');
            } else {
                alert('评分失败: ' + (data.message || '请先登录'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
});

// Bookmark button
const bookmarkBtn = document.querySelector('.btn-bookmark');
if (bookmarkBtn) {
    bookmarkBtn.addEventListener('click', function() {
        this.classList.toggle('active');
        const skillId = this.getAttribute('data-skill-id');

        fetch('<?php echo url('api/bookmark.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                skill_id: skillId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const text = this.querySelector('.text');
                text.textContent = this.classList.contains('active') ? '已收藏' : '收藏';
            } else {
                alert('操作失败: ' + (data.message || '请先登录'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
}

// Upvote button handler
function handleUpvote(button) {
    const skillId = button.getAttribute('data-skill-id');

    fetch('<?php echo url('api/upvote.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            skill_id: skillId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.classList.add('voted');
            const countEl = button.querySelector('.upvote-count');
            if (countEl && data.upvote_count !== undefined) {
                countEl.textContent = data.upvote_count.toLocaleString();
            }
        } else {
            alert('投票失败: ' + (data.message || '请先登录'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('投票失败，请稍后重试');
    });
}

// Like button
const likeBtn = document.querySelector('.btn-like');
if (likeBtn) {
    likeBtn.addEventListener('click', function() {
        this.classList.toggle('active');
        const skillId = this.getAttribute('data-skill-id');

        fetch('<?php echo url('api/like.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                skill_id: skillId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const icon = this.querySelector('.icon');
                icon.textContent = this.classList.contains('active') ? '♥' : '♡';
            } else {
                alert('操作失败: ' + (data.message || '请先登录'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
}

// Share function
function shareSkill() {
    if (navigator.share) {
        navigator.share({
            title: document.querySelector('.skill-hero h1').textContent,
            url: window.location.href
        });
    } else {
        // Copy to clipboard
        navigator.clipboard.writeText(window.location.href).then(() => {
            alert('链接已复制到剪贴板！');
        });
    }
}

// Track download
function trackDownload(element) {
    const skillId = element.getAttribute('data-skill-id');

    fetch('<?php echo url('api/track_download.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            skill_id: skillId
        })
    })
    .catch(error => {
        console.error('Error tracking download:', error);
    });
}

// Comment like buttons
document.querySelectorAll('.comment-like-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const commentId = this.getAttribute('data-comment-id');
        const countSpan = this.querySelector('span:last-child');
        let count = parseInt(countSpan.textContent);

        fetch('<?php echo url('api/comment_like.php'); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                comment_id: commentId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                countSpan.textContent = data.new_likes || count + 1;
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
});
</script>
