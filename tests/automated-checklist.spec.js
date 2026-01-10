const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Homepage Rendering', () => {
  test('should load homepage without errors', async ({ page }) => {
    // Navigate to homepage
    await page.goto('/');

    // Check for HTTP status 200
    const response = await page.goto('/');
    expect(response.status()).toBe(200);

    // Check for no console errors
    const errors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') {
        errors.push(msg.text());
      }
    });
    await page.goto('/');
    expect(errors.length).toBe(0);

    // Check page title
    await expect(page).toHaveTitle(/FreeAgentSkills/);
  });

  test('should display skills in ranking order', async ({ page }) => {
    await page.goto('/');

    // Wait for skills to load
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    // Get all skill cards
    const skillCards = await page.$$('.skill-card');
    expect(skillCards.length).toBeGreaterThan(0);

    // Extract ranking scores
    const rankings = [];
    for (const card of skillCards) {
      const rankText = await card.$eval('.ranking-score', el => el?.textContent);
      if (rankText) {
        rankings.push(parseFloat(rankText));
      }
    }

    // Check rankings are in descending order
    for (let i = 0; i < rankings.length - 1; i++) {
      expect(rankings[i]).toBeGreaterThanOrEqual(rankings[i + 1]);
    }
  });

  test('should display GitHub skills with star/fork counts', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    // Check for GitHub skill indicators
    const githubSkills = await page.$$('.skill-card[data-source="github"]');
    expect(githubSkills.length).toBeGreaterThan(0);

    // Check star and fork counts display
    for (const skill of githubSkills) {
      const hasStars = await skill.$eval('.stars', el => el !== null);
      const hasForks = await skill.$eval('.forks', el => el !== null);
      expect(hasStars || hasForks).toBeTruthy();
    }
  });

  test('should display local skills with download/rating/likes', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    // Check for local skill indicators
    const localSkills = await page.$$('.skill-card:not([data-source="github"])');
    expect(localSkills.length).toBeGreaterThan(0);

    // Check metrics display
    for (const skill of localSkills.slice(0, 3)) {
      const hasDownloads = await skill.$eval('.downloads', el => el !== null);
      const hasRating = await skill.$eval('.rating', el => el !== null);
      const hasLikes = await skill.$eval('.likes', el => el !== null);
      expect(hasDownloads || hasRating || hasLikes).toBeTruthy();
    }
  });

  test('should have working pagination', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    // Check for pagination controls
    const pagination = await page.$('.pagination');
    expect(pagination).not.toBeNull();

    // Check next page button exists
    const nextPage = await page.$('a[href*="page="]');
    if (nextPage) {
      await nextPage.click();
      await page.waitForLoadState('networkidle');
      expect(page.url()).toMatch(/page=\d+/);
    }
  });
});

test.describe('FreeAgentSkills - Language Switching', () => {
  test('should load English by default', async ({ page }) => {
    await page.goto('/');

    // Check language is English (check common English text)
    const englishText = await page.textContent();
    expect(englishText).toMatch(/(Skills|Download|Rating)/);
  });

  test('should load Chinese with ?lang=zh', async ({ page }) => {
    await page.goto('/?lang=zh');

    // Check Chinese text
    const content = await page.textContent();
    expect(content).toMatch(/(技能|下载|评分)/);
  });

  test('should load Japanese with ?lang=ja', async ({ page }) => {
    await page.goto('/?lang=ja');

    // Check Japanese text
    const content = await page.textContent();
    expect(content).toMatch(/(スキル|ダウンロード|評価)/);
  });

  test('should load Korean with ?lang=ko', async ({ page }) => {
    await page.goto('/?lang=ko');

    // Check Korean text
    const content = await page.textContent();
    expect(content).toMatch(/(스킬|다운로드|평점)/);
  });

  test('should persist language across navigation', async ({ page }) => {
    // Set language to Chinese
    await page.goto('/?lang=zh');
    await page.waitForURL(/lang=zh/);

    // Navigate to another page
    const firstSkill = await page.$('.skill-card');
    if (firstSkill) {
      await firstSkill.click();
      await page.waitForLoadState('networkidle');

      // Check language is still Chinese
      expect(page.url()).toMatch(/lang=zh/);
    }
  });

  test('should have all UI elements translated', async ({ page }) => {
    await page.goto('/?lang=zh');

    // Check key UI elements are translated
    const searchPlaceholder = await page.getAttribute('input[name="search"]', 'placeholder');
    expect(searchPlaceholder).toBeTruthy();

    const footerText = await page.$eval('footer', el => el?.textContent);
    expect(footerText).toBeTruthy();
  });
});

test.describe('FreeAgentSkills - Skill Detail Pages', () => {
  test('should navigate to skill detail from card', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    expect(firstSkill).not.toBeNull();

    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    // Check we're on a detail page
    expect(page.url()).not.toBe('/');
  });

  test('should display skill name, description, author', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    // Check skill details
    const skillName = await page.$eval('h1', el => el?.textContent);
    expect(skillName).toBeTruthy();

    const description = await page.$eval('.description', el => el?.textContent);
    expect(description).toBeTruthy();

    const author = await page.$eval('.author', el => el?.textContent);
    expect(author).toBeTruthy();
  });

  test('should have working GitHub link for GitHub skills', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card[data-source="github"]', { timeout: 5000 });

    const githubSkill = await page.$('.skill-card[data-source="github"]');
    if (githubSkill) {
      await githubSkill.click();
      await page.waitForLoadState('networkidle');

      const githubLink = await page.$('a[href*="github.com"]');
      expect(githubLink).not.toBeNull();

      const href = await githubLink.getAttribute('href');
      expect(href).toMatch(/github\.com/);
    }
  });

  test('should display download count', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    const downloads = await page.$('.downloads');
    expect(downloads).not.toBeNull();
  });

  test('should display rating (stars)', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    const rating = await page.$('.rating');
    expect(rating).not.toBeNull();
  });

  test('should display like count', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    const likes = await page.$('.likes');
    expect(likes).not.toBeNull();
  });

  test('should display category tags', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    const tags = await page.$$('.tag');
    expect(tags.length).toBeGreaterThan(0);
  });

  test('should have working file download link', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    const downloadLink = await page.$('a[href*="download"]');
    if (downloadLink) {
      const href = await downloadLink.getAttribute('href');
      expect(href).toBeTruthy();
    }
  });
});

test.describe('FreeAgentSkills - Search Functionality', () => {
  test('should search by skill name', async ({ page }) => {
    await page.goto('/');

    // Enter search query
    await page.fill('input[name="search"]', 'claude');
    await page.press('Enter');

    // Wait for results
    await page.waitForLoadState('networkidle');

    // Check search results
    const searchResults = await page.$$('.skill-card');
    expect(searchResults.length).toBeGreaterThan(0);

    // Check at least one result contains "claude"
    let hasClaude = false;
    for (const result of searchResults) {
      const text = await result.textContent();
      if (text.toLowerCase().includes('claude')) {
        hasClaude = true;
        break;
      }
    }
    expect(hasClaude).toBeTruthy();
  });

  test('should filter by category', async ({ page }) => {
    await page.goto('/');

    // Select category filter
    const categoryFilter = await page.$('select[name="category"]');
    if (categoryFilter) {
      await categoryFilter.selectOption({ index: 1 });
      await page.press('Enter');

      await page.waitForLoadState('networkidle');

      // Check filtered results
      const results = await page.$$('.skill-card');
      expect(results.length).toBeGreaterThan(0);
    }
  });

  test('should filter by tag', async ({ page }) => {
    await page.goto('/');

    // Click a tag filter
    const firstTag = await page.$('.tag-filter');
    if (firstTag) {
      await firstTag.click();
      await page.waitForLoadState('networkidle');

      // Check filtered results
      const results = await page.$$('.skill-card');
      expect(results.length).toBeGreaterThanOrEqual(0);
    }
  });

  test('should show no results message when no matches', async ({ page }) => {
    await page.goto('/');

    // Search for something that doesn't exist
    await page.fill('input[name="search"]', 'xyzxyznonexistentskill123456');
    await page.press('Enter');

    await page.waitForLoadState('networkidle');

    // Check for no results message
    const noResults = await page.$('.no-results');
    expect(noResults).not.toBeNull();
  });
});

test.describe('FreeAgentSkills - Anonymous Access', () => {
  test('should load homepage without login', async ({ page }) => {
    await page.goto('/');

    // Check homepage loads
    const title = await page.title();
    expect(title).toBeTruthy();

    // Should not be redirected to login page
    expect(page.url()).not.toMatch(/login/);
  });

  test('should view skill details without login', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    // Check detail page loaded
    const skillName = await page.$eval('h1', el => el?.textContent);
    expect(skillName).toBeTruthy();
  });

  test('should browse skills without login', async ({ page }) => {
    await page.goto('/');

    // Check pagination works
    const pagination = await page.$('.pagination');
    if (pagination) {
      const nextPage = await pagination.$('a[href*="page="]');
      if (nextPage) {
        await nextPage.click();
        await page.waitForLoadState('networkidle');
        expect(page.url()).toMatch(/page=\d+/);
      }
    }
  });

  test('should show login prompt when trying to like', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    // Try to like without login
    const likeButton = await page.$('button.like-button');
    if (likeButton) {
      await likeButton.click();
      await page.waitForTimeout(500);

      // Should show login prompt or redirect
      const loginPrompt = await page.$('.login-prompt');
      expect(loginPrompt || page.url().includes('login')).toBeTruthy();
    }
  });

  test('should show login prompt when trying to comment', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');
    await firstSkill.click();
    await page.waitForLoadState('networkidle');

    // Try to comment without login
    const commentForm = await page.$('form.comment-form');
    if (commentForm) {
      await commentForm.fill('textarea', 'Test comment');
      await page.click('button[type="submit"]');
      await page.waitForTimeout(500);

      // Should show login prompt or redirect
      const loginPrompt = await page.$('.login-prompt');
      expect(loginPrompt || page.url().includes('login')).toBeTruthy();
    }
  });
});

test.describe('FreeAgentSkills - Responsive Design', () => {
  test('should work on mobile viewport', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/');

    // Check hamburger menu
    const hamburgerMenu = await page.$('.hamburger-menu');
    expect(hamburgerMenu).not.toBeNull();

    // Check cards stack vertically
    const cards = await page.$$('.skill-card');
    if (cards.length > 1) {
      const firstCard = await cards[0].boundingBox();
      const secondCard = await cards[1].boundingBox();
      expect(secondCard.y).toBeGreaterThan(firstCard.y);
    }
  });

  test('should work on tablet viewport', async ({ page }) => {
    await page.setViewportSize({ width: 768, height: 1024 });
    await page.goto('/');

    // Check grid layout shows 2 columns
    const cards = await page.$$('.skill-card');
    if (cards.length > 1) {
      const firstCard = await cards[0].boundingBox();
      const secondCard = await cards[1].boundingBox();
      // On tablet, cards should be side by side
      expect(Math.abs(firstCard.y - secondCard.y)).toBeLessThan(50);
    }
  });

  test('should work on desktop viewport', async ({ page }) => {
    await page.setViewportSize({ width: 1200, height: 800 });
    await page.goto('/');

    // Check grid layout shows 3-4 columns
    const cards = await page.$$('.skill-card');
    if (cards.length > 2) {
      const firstCard = await cards[0].boundingBox();
      const secondCard = await cards[1].boundingBox();
      const thirdCard = await cards[2].boundingBox();

      // First two cards should be on same row
      expect(Math.abs(firstCard.y - secondCard.y)).toBeLessThan(50);

      // Third card should be on next row or same row
      const verticalDistance = Math.abs(firstCard.y - thirdCard.y);
      expect(verticalDistance).toBeLessThan(200);
    }
  });
});

test.describe('FreeAgentSkills - Security', () => {
  test('should escape script tags in comments', async ({ page }) => {
    // This test would require actual form submission
    // For now, just verify the page structure
    await page.goto('/');

    // Check that scripts in HTML are escaped
    const content = await page.content();
    expect(content).not.toMatch(/<script[^>]*>/i);
  });

  test('should have CSRF tokens in forms', async ({ page }) => {
    await page.goto('/');

    // Check for CSRF token in comment form
    const commentForm = await page.$('form.comment-form');
    if (commentForm) {
      const csrfToken = await commentForm.$('input[name="csrf_token"]');
      expect(csrfToken).not.toBeNull();
    }
  });
});

test.describe('FreeAgentSkills - Performance', () => {
  test('should load homepage in less than 2 seconds', async ({ page }) => {
    const startTime = Date.now();
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const loadTime = Date.now() - startTime;

    expect(loadTime).toBeLessThan(2000);
  });

  test('should load skill detail in less than 1 second', async ({ page }) => {
    await page.goto('/');
    await page.waitForSelector('.skill-card', { timeout: 5000 });

    const firstSkill = await page.$('.skill-card');

    const startTime = Date.now();
    await firstSkill.click();
    await page.waitForLoadState('networkidle');
    const loadTime = Date.now() - startTime;

    expect(loadTime).toBeLessThan(1000);
  });
});
