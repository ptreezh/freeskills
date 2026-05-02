<div class="page-header">
    <div class="container">
        <h1><?php echo t('search.title'); ?></h1>
    </div>
</div>

<div class="container">
    <!-- Search Box -->
    <section class="search-section">
        <form onsubmit="performSearch(event)" class="search-form" role="search">
            <input type="search"
                   id="search-input"
                   name="q"
                   class="search-input"
                   placeholder="<?php echo t('search.placeholder'); ?>"
                   value="<?php echo htmlspecialchars($query); ?>"
                   aria-label="Search skills"
                   autofocus>
            <button type="submit" class="btn btn-primary">
                🔍 <?php echo t('search.title'); ?>
            </button>
        </form>
    </section>

    <!-- Results Info -->
    <div class="results-info">
        <?php if ($query): ?>
            <p>找到 <?php echo $total_count; ?> 个结果 "<?php echo htmlspecialchars($query); ?>"</p>
        <?php endif; ?>
    </div>

    <!-- Search Results -->
    <?php if (!empty($results)): ?>
        <div class="skills-grid">
            <?php foreach ($results as $skill): ?>
                <div class="skill-card">
                    <h4><?php echo htmlspecialchars($skill['name']); ?></h4>
                    <p><?php echo htmlspecialchars(substr($skill['description'] ?? '', 0, 100)); ?>...</p>

                    <div class="skill-meta">
                        <?php if (!empty($skill['is_github_skill'])): ?>
                            <span class="stars">⭐ <?php echo number_format($skill['stars'] ?? 0); ?></span>
                            <span class="forks">🔄 <?php echo number_format($skill['forks'] ?? 0); ?></span>
                            <span class="language">💻 <?php echo htmlspecialchars($skill['language'] ?? 'N/A'); ?></span>
                            <span class="author">👤 <?php echo htmlspecialchars($skill['author'] ?? ''); ?></span>
                        <?php else: ?>
                            <span class="rating">⭐ <?php echo number_format($skill['rating'] ?? 0, 1); ?></span>
                            <span class="downloads">📥 <?php echo number_format($skill['downloads'] ?? 0); ?></span>
                            <span class="author">👤 <?php echo htmlspecialchars($skill['author'] ?? ''); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="skill-tags">
                        <?php $tags = $skill['tags'] ?? []; ?>
                        <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                            <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="skill-actions">
                        <a href="<?php echo url('skill.php?id=' . ($skill['id'] ?? '')); ?>"
                           class="btn btn-small">
                            <?php echo t('browse.view_details'); ?>
                        </a>
                        <?php if (!empty($skill['is_github_skill'])): ?>
                            <a href="<?php echo htmlspecialchars($skill['github_url'] ?? ''); ?>"
                               target="_blank"
                               class="btn btn-small btn-download">
                                View on GitHub
                            </a>
                        <?php else: ?>
                            <a href="<?php echo url('api/download.php?id=' . ($skill['id'] ?? '')); ?>"
                               class="btn btn-small btn-download">
                                <?php echo t('browse.download'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-results">
            <p><?php echo t('search.no_results'); ?>: "<?php echo htmlspecialchars($query); ?>"</p>
            <a href="<?php echo url('browse.php'); ?>" class="btn btn-primary">
                <?php echo t('home.browse_skills'); ?>
            </a>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($current_page > 1): ?>
                <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $current_page - 1; ?>"
                   class="btn btn-small">← <?php echo t('browse.filter.by_newest'); ?></a>
            <?php endif; ?>

            <span class="page-info">
                <?php echo t('browse.filter.by_newest'); ?> <?php echo $current_page; ?> / <?php echo $total_pages; ?>
            </span>

            <?php if ($current_page < $total_pages): ?>
                <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $current_page + 1; ?>"
                   class="btn btn-small"><?php echo t('browse.filter.by_newest'); ?> →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function performSearch(event) {
    event.preventDefault();
    const query = document.getElementById('search-input').value.trim();
    if (query) {
        window.location.href = '?q=' + encodeURIComponent(query);
    }
}
</script>
