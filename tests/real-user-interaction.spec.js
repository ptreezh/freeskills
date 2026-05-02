const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - User Interaction Tests (Real Browser)', () => {
  test.use({ timeout: 60000 }); // 60s timeout per test

  test('should load homepage successfully', async ({ page }) => {
    console.log('Test: Load Homepage');

    const start = Date.now();
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(5000);

    const loadTime = Date.now() - start;
    console.log(`Homepage loaded in ${loadTime}ms`);

    // Take screenshot
    await page.screenshot({ path: 'test-results/real-test-homepage.png', fullPage: true });

    expect(loadTime).toBeLessThan(10000); // Less than 10 seconds
  });

  test('should find skill cards', async ({ page }) => {
    console.log('Test: Find Skill Cards');

    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const cards = await page.$$('.skill-card, .card, [class*="skill"]');
    console.log(`Found ${cards.length} skill cards`);

    await page.screenshot({ path: 'test-results/real-test-cards.png', fullPage: true });

    expect(cards.length).toBeGreaterThan(0);
  });

  test('should search for skills', async ({ page }) => {
    console.log('Test: Search Skills');

    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const searchInput = await page.$('input[type="search"], input[name="search"], input[placeholder*="search" i]');

    if (searchInput) {
      await searchInput.fill('claude');
      await searchInput.press('Enter');
      await page.waitForTimeout(5000);

      const hasSearchResults = await page.$$('.skill-card, .card');
      console.log(`Found ${hasSearchResults.length} search results`);

      await page.screenshot({ path: 'test-results/real-test-search.png', fullPage: true });

      expect(hasSearchResults.length).toBeGreaterThan(0);
    } else {
      console.log('No search input found');
    }
  });

  test('should switch language to Chinese', async ({ page }) => {
    console.log('Test: Switch Language to Chinese');

    await page.goto('/?lang=zh', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const content = await page.textContent();
    const hasChinese = /[\u4e00-\u9fa5]/.test(content);

    console.log(`Page contains Chinese: ${hasChinese}`);

    await page.screenshot({ path: 'test-results/real-test-chinese.png', fullPage: true });

    expect(hasChinese).toBeTruthy();
  });

  test('should switch language to Japanese', async ({ page }) => {
    console.log('Test: Switch Language to Japanese');

    await page.goto('/?lang=ja', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const content = await page.textContent();
    const hasJapanese = /[\u3040-\u309F]/.test(content);

    console.log(`Page contains Japanese: ${hasJapanese}`);

    await page.screenshot({ path: 'test-results/real-test-japanese.png', fullPage: true });

    expect(hasJapanese).toBeTruthy();
  });

  test('should switch language to Korean', async ({ page }) => {
    console.log('Test: Switch Language to Korean');

    await page.goto('/?lang=ko', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const content = await page.textContent();
    const hasKorean = /[\uAC00-\uD7AF]/.test(content);

    console.log(`Page contains Korean: ${hasKorean}`);

    await page.screenshot({ path: 'test-results/real-test-korean.png', fullPage: true });

    expect(hasKorean).toBeTruthy();
  });

  test('should view skill detail page', async ({ page }) => {
    console.log('Test: View Skill Detail');

    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const firstCard = await page.$('.skill-card, .card, [class*="skill"]');

    if (firstCard) {
      await firstCard.click();
      await page.waitForTimeout(5000);

      const currentUrl = page.url();
      console.log(`Navigated to: ${currentUrl}`);

      // Check if on detail page
      const isDetailPage = await page.$('h1, .skill-name, .description');
      const detailExists = isDetailPage !== null;

      console.log(`On detail page: ${detailExists}`);

      await page.screenshot({ path: 'test-results/real-test-detail.png', fullPage: true });

      expect(detailExists).toBeTruthy();
    }
  });

  test('should test mobile responsive design', async ({ page }) => {
    console.log('Test: Mobile Responsive Design');

    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    await page.screenshot({ path: 'test-results/real-test-mobile.png', fullPage: true });

    const title = await page.title();
    console.log(`Mobile page title: ${title}`);

    expect(title).toBeTruthy();
  });

  test('should test desktop responsive design', async ({ page }) => {
    console.log('Test: Desktop Responsive Design');

    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    await page.screenshot({ path: 'test-results/real-test-desktop.png', fullPage: true });

    const title = await page.title();
    console.log(`Desktop page title: ${title}`);

    expect(title).toBeTruthy();
  });

  test('should test login buttons exist', async ({ page }) => {
    console.log('Test: Check Login Buttons');

    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const githubLogin = await page.$('a[href*="auth/github"]');
    const googleLogin = await page.$('a[href*="auth/google"]');

    console.log(`GitHub login: ${githubLogin !== null}`);
    console.log(`Google login: ${googleLogin !== null}`);

    // Take screenshot
    await page.screenshot({ path: 'test-results/real-test-login-buttons.png', fullPage: true });

    expect(githubLogin !== null || googleLogin !== null).toBeTruthy();
  });

  test('should check for console errors', async ({ page }) => {
    console.log('Test: Check Console Errors');

    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 30000 });
    await page.waitForTimeout(3000);

    const errors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') {
        errors.push(msg.text());
      }
    });

    // Wait and collect any errors
    await page.waitForTimeout(5000);

    console.log(`Console errors found: ${errors.length}`);

    if (errors.length > 0) {
      console.log('Errors:', errors);
    }

    await page.screenshot({ path: 'test-results/real-test-console.png', fullPage: true });
  });

  test.afterAll(async ({ page }) => {
    console.log('Test completed. Screenshots saved to test-results/');
  });
});
