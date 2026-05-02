<div class="page-header">
    <div class="container">
        <h1><?php echo htmlspecialchars(t('browse.title')); ?></h1>
    </div>
</div>

<div class="container">
    <!-- Filters Section -->
    <section class="browse-filters">
        <div class="filter-bar">
            <!-- Category Filter -->
            <div class="filter-group">
                <label for="categoryFilter"><?php echo htmlspecialchars(t('browse.filter.all_categories')); ?></label>
                <select id="categoryFilter" onchange="applyFilters()">
                    <option value=""><?php echo htmlspecialchars(t('browse.filter.all_categories')); ?></option>
                    <?php foreach ($categories as $cat => $count): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo ($current_category === $cat) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?> (<?php echo $count; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sort Filter -->
            <div class="filter-group">
                <label for="sortFilter"><?php echo htmlspecialchars(t('browse.filter.by_rating')); ?></label>
                <select id="sortFilter" onchange="applyFilters()">
                    <option value="rating" <?php echo ($current_sort === 'rating') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(t('browse.filter.by_rating')); ?>
                    </option>
                    <option value="downloads" <?php echo ($current_sort === 'downloads') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(t('browse.filter.by_downloads')); ?>
                    </option>
                    <option value="newest" <?php echo ($current_sort === 'newest') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(t('browse.filter.by_newest')); ?>
                    </option>
                    <option value="name" <?php echo ($current_sort === 'name') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(t('browse.filter.by_name')); ?>
                    </option>
                </select>
            </div>

            <!-- Search Box -->
            <div class="filter-group search-group">
                <input type="search"
                       id="search-input"
                       name="q"
                       class="search-input"
                       placeholder="<?php echo htmlspecialchars(t('browse.filter.search_placeholder')); ?>"
                       value="<?php echo htmlspecialchars($current_search); ?>"
                       onkeypress="if(event.key === 'Enter') applyFilters()"
                       aria-label="Search skills">
            </div>

            <button class="btn btn-primary" onclick="applyFilters()">
                🔍 <?php echo htmlspecialchars(t('search.title')); ?>
            </button>
        </div>
    </section>

    <!-- Results Count -->
    <div class="results-info">
        <?php if ($current_search): ?>
            <p><?php echo htmlspecialchars(t('browse.results_count')); ?>: <?php echo $total_count; ?></p>
        <?php else: ?>
            <p><?php echo $total_count; ?> <?php echo htmlspecialchars(t('home.featured_skills')); ?></p>
        <?php endif; ?>
    </div>

    <!-- Skills Grid -->
    <?php if (!empty($skills)): ?>
        <div class="skills-grid">
            <?php foreach ($skills as $skill): ?>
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
                            <?php echo htmlspecialchars(t('browse.view_details')); ?>
                        </a>
                        <?php if (!empty($skill['is_github_skill'])): ?>
                            <?php
                            $githubUrl = $skill['github_url'] ?? $skill['url'] ?? $skill['repository'] ?? '';
                            ?>
                            <?php if ($githubUrl): ?>
                                <a href="<?php echo htmlspecialchars($githubUrl); ?>"
                                   target="_blank"
                                   class="btn btn-small btn-download">
                                    View on GitHub
                                </a>
                            <?php else: ?>
                                <span class="btn btn-small btn-disabled">GitHub URL N/A</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?php echo url('api/download.php?id=' . ($skill['id'] ?? '')); ?>"
                               class="btn btn-small btn-download">
                                <?php echo htmlspecialchars(t('browse.download')); ?>
                            </a>
                        <?php endif; ?>

                        <!-- Bookmark Button -->
                        <?php
                        $skillId = $skill['id'] ?? $skill['skill_id'] ?? '';
                        $isBookmarked = false; // In a real implementation, check if user has bookmarked this skill
                        include 'components/bookmark_button.html.php';
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-results">
            <p><?php echo htmlspecialchars(t('browse.no_skills')); ?></p>
        </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($current_page > 1): ?>
                <a href="?page=<?php echo $current_page - 1; ?>&category=<?php echo urlencode($current_category); ?>&sort=<?php echo urlencode($current_sort); ?>&search=<?php echo urlencode($current_search); ?>"
                   class="btn btn-small">← <?php echo htmlspecialchars(t('browse.filter.by_newest')); ?></a>
            <?php endif; ?>

            <span class="page-info">
                <?php echo htmlspecialchars(t('browse.filter.by_newest')); ?> <?php echo $current_page; ?> / <?php echo $total_pages; ?>
            </span>

            <?php if ($current_page < $total_pages): ?>
                <a href="?page=<?php echo $current_page + 1; ?>&category=<?php echo urlencode($current_category); ?>&sort=<?php echo urlencode($current_sort); ?>&search=<?php echo urlencode($current_search); ?>"
                   class="btn btn-small"><?php echo htmlspecialchars(t('browse.filter.by_newest')); ?> →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function applyFilters() {
    const category = document.getElementById('categoryFilter').value;
    const sort = document.getElementById('sortFilter').value;
    const search = document.getElementById('search-input').value;

    let url = '?';
    if (category) url += 'category=' + encodeURIComponent(category) + '&';
    if (sort) url += 'sort=' + encodeURIComponent(sort) + '&';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';

    window.location.href = url;
}
</script>
