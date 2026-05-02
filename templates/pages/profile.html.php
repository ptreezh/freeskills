<div class="container profile-page">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-cover"></div>
        <div class="profile-info">
            <div class="avatar-container">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="<?php echo htmlspecialchars($user['name']); ?>" class="profile-avatar">
                <?php else: ?>
                    <div class="profile-avatar default-avatar"><?php echo htmlspecialchars(strtoupper(substr($user['name'], 0, 1))); ?></div>
                <?php endif; ?>
                <?php if ($is_own_profile): ?>
                    <a href="<?php echo htmlspecialchars(url('settings.php')); ?>" class="btn btn-small btn-edit-profile"><?php echo htmlspecialchars(t('settings.title')); ?></a>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <h1><?php echo htmlspecialchars($user['name']); ?></h1>
                <p class="user-meta">
                    <span class="joined">📅 <?php echo htmlspecialchars(t('profile.joined')); ?>: <?php echo htmlspecialchars($user['created_at']); ?></span>
                    <span class="points">⭐ <?php echo htmlspecialchars(t('profile.points')); ?>: <?php echo htmlspecialchars($points); ?></span>
                </p>
                <?php if (!empty($user['bio'])): ?>
                    <p class="user-bio"><?php echo htmlspecialchars($user['bio']); ?></p>
                <?php endif; ?>
                <?php if (!empty($user['tags'])): ?>
                    <div class="user-tags">
                        <?php foreach ($user['tags'] as $tag): ?>
                            <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($user['social'])): ?>
                    <div class="social-links">
                        <?php if (!empty($user['social']['website'])): ?>
                            <a href="<?php echo htmlspecialchars($user['social']['website']); ?>" target="_blank" rel="noopener noreferrer" class="social-link" title="Website">
                                <span>🌐</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($user['social']['github'])): ?>
                            <a href="<?php echo htmlspecialchars($user['social']['github']); ?>" target="_blank" rel="noopener noreferrer" class="social-link" title="GitHub">
                                <span>💻</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($user['social']['twitter'])): ?>
                            <a href="<?php echo htmlspecialchars($user['social']['twitter']); ?>" target="_blank" rel="noopener noreferrer" class="social-link" title="Twitter">
                                <span>🐦</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($user['social']['linkedin'])): ?>
                            <a href="<?php echo htmlspecialchars($user['social']['linkedin']); ?>" target="_blank" rel="noopener noreferrer" class="social-link" title="LinkedIn">
                                <span>💼</span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-content">
                <div class="stat-value"><?php echo htmlspecialchars(count($skills)); ?></div>
                <div class="stat-label"><?php echo htmlspecialchars(t('profile.skills_uploaded')); ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📥</div>
            <div class="stat-content">
                <div class="stat-value"><?php echo htmlspecialchars($total_downloads); ?></div>
                <div class="stat-label"><?php echo htmlspecialchars(t('profile.total_downloads')); ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">❤️</div>
            <div class="stat-content">
                <div class="stat-value"><?php echo htmlspecialchars($total_likes); ?></div>
                <div class="stat-label"><?php echo htmlspecialchars(t('profile.total_likes')); ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <div class="stat-content">
                <div class="stat-value"><?php echo htmlspecialchars(number_format($average_rating, 1)); ?></div>
                <div class="stat-label"><?php echo htmlspecialchars(t('browse.rating')); ?></div>
            </div>
        </div>
    </div>
    
    <!-- User Skills -->
    <section class="user-skills-section">
        <h2><?php echo htmlspecialchars(t('profile.skills.title')); ?></h2>
        <?php if (empty($skills)): ?>
            <div class="empty-state">
                <p><?php echo htmlspecialchars(t('profile.skills.no_skills')); ?></p>
            </div>
        <?php else: ?>
            <div class="skills-grid">
                <?php foreach ($skills as $skill): ?>
                    <div class="skill-card">
                        <h4><?php echo htmlspecialchars($skill['name']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($skill['description'] ?? '', 0, 100)); ?>...</p>
                        <div class="skill-meta">
                            <span class="rating">⭐ <?php echo number_format($skill['rating'] ?? 0, 1); ?></span>
                            <span class="downloads">📥 <?php echo number_format($skill['downloads'] ?? 0); ?> <?php echo htmlspecialchars(t('browse.download_count')); ?></span>
                        </div>
                        <div class="skill-tags">
                            <?php foreach (array_slice($skill['tags'] ?? [], 0, 3) as $tag): ?>
                                <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="skill-actions">
                            <a href="<?php echo url('skill.php?id=' . ($skill['id'] ?? '')); ?>" class="btn btn-small"><?php echo htmlspecialchars(t('browse.view_details')); ?></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Badges Section -->
    <section class="badges-section">
        <h2><?php echo htmlspecialchars(t('profile.badges.title')); ?></h2>
        <div class="badges-grid">
            <?php if (count($skills) > 0): ?>
                <div class="badge-item">
                    <div class="badge-icon">🚀</div>
                    <div class="badge-info">
                        <div class="badge-name"><?php echo htmlspecialchars(t('profile.badges.early_adopter')); ?></div>
                        <div class="badge-desc">已上传技能</div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($points > 500): ?>
                <div class="badge-item">
                    <div class="badge-icon">🏆</div>
                    <div class="badge-info">
                        <div class="badge-name"><?php echo htmlspecialchars(t('profile.badges.top_contributor')); ?></div>
                        <div class="badge-desc">积分超过500</div>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($user['verified'])): ?>
                <div class="badge-item">
                    <div class="badge-icon">✅</div>
                    <div class="badge-info">
                        <div class="badge-name"><?php echo htmlspecialchars(t('profile.badges.verified_developer')); ?></div>
                        <div class="badge-desc">认证开发者</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>