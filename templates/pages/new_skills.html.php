<div class="new-skills-section">
    <div class="container">
        <h3><?php echo htmlspecialchars( t('home.new_skills.title') ); ?></h3>
        <p class="subtitle"><?php echo htmlspecialchars( t('home.new_skills.subtitle') ); ?></p>
        
        <?php if (new_skills): ?>
            <div class="skills-grid">
                <?php foreach ($new_skills as $skill): ?>
                    <div class="skill-card priority-card">
                        <div class="ranking-badges">
                            <span class="badge badge-new">🆕 NEW</span>
                            <div class="priority-timer">
                                <span class="icon">⏰</span>
                                <span class="days"><?php echo htmlspecialchars( skill.priority_days_left ); ?></span>
                                <span class="text"><?php echo htmlspecialchars( t('home.new_skills.days_left') ); ?></span>
                            </div>
                        </div>
                        
                        <h4><?php echo htmlspecialchars( skill.name ); ?></h4>
                        <p><?php echo htmlspecialchars( skill.description|slice(0, 100) ); ?>...</p>
                        
                        <div class="skill-meta">
                            <span class="rating">⭐ <?php echo htmlspecialchars( skill.rating|number_format(1) ); ?></span>
                            <span class="downloads">📥 <?php echo htmlspecialchars( skill.downloads ); ?> <?php echo htmlspecialchars( t('browse.download_count') ); ?></span>
                            <span class="author">👤 <?php echo htmlspecialchars( skill.author ); ?></span>
                        </div>
                        
                        <div class="ranking-score">
                            <span class="label"><?php echo htmlspecialchars( t('home.new_skills.ranking_score') ); ?>:</span>
                            <div class="bar">
                                <div class="bar-fill" style="width: <?php echo htmlspecialchars( skill.ranking_score ); ?>%"></div>
                            </div>
                            <span class="value"><?php echo htmlspecialchars( skill.ranking_score ); ?></span>
                        </div>
                        
                        <div class="skill-tags">
                            <?php foreach (array_slice($skill['tags'] ?? [], 0, 3) as $tag): ?>
                                <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="skill-actions">
                            <a href="<?php echo url('skill.php?id=' . ($skill['id'] ?? '')); ?>" class="btn btn-small"><?php echo htmlspecialchars(t('browse.view_details')); ?></a>
                            <?php if (!empty($skill['is_github_skill'])): ?>
                                <?php $githubUrl = $skill['github_url'] ?? $skill['url'] ?? $skill['repository'] ?? ''; ?>
                                <?php if (!empty($githubUrl)): ?>
                                    <a href="<?php echo htmlspecialchars($githubUrl); ?>" target="_blank" class="btn btn-small btn-download">View on GitHub</a>
                                <?php else: ?>
                                    <span class="btn btn-small btn-disabled">GitHub URL N/A</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="<?php echo url('api/download.php?id=' . ($skill['id'] ?? '')); ?>" class="btn btn-small btn-download"><?php echo htmlspecialchars(t('browse.download')); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-center"><?php echo htmlspecialchars( t('home.new_skills.no_new_skills') ); ?></p>
        <?php endif; ?>
    </div>
</div>

<style>
.priority-card {
    border: 2px solid #667eea;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    transform: scale(1.02);
}

.priority-card:hover {
    transform: scale(1.05);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}
</style>