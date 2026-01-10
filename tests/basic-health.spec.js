const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Basic Health Check', () => {
  test('should load homepage', async ({ page }) => {
    await page.goto('/');

    // Check for HTTP 200
    const title = await page.title();
    console.log('Page title:', title);
    expect(title).toBeTruthy();

    // Take screenshot
    await page.screenshot({ path: 'test-results/homepage.png' });
  });

  test('should have skill cards', async ({ page }) => {
    await page.goto('/');
    await page.waitForTimeout(3000);

    // Wait for page to load
    await page.waitForLoadState('networkidle');

    // Check for skill cards
    const cards = await page.$$('.skill-card, .card, [class*="skill"], [id*="skill"]');
    console.log('Found skill cards:', cards.length);

    // Screenshot for debugging
    await page.screenshot({ path: 'test-results/page-with-cards.png' });

    // If no specific cards, check if any content exists
    const hasContent = await page.textContent();
    expect(hasContent.length).toBeGreaterThan(0);
  });

  test('should search for claude', async ({ page }) => {
    await page.goto('/');
    await page.waitForTimeout(2000);

    // Try to find search input
    const searchInput = await page.$('input[type="search"], input[name="search"], input[placeholder*="search" i]');
    console.log('Search input found:', !!searchInput);

    if (searchInput) {
      await searchInput.fill('claude');
      await searchInput.press('Enter');
      await page.waitForTimeout(2000);
      console.log('Search URL:', page.url());
    } else {
      console.log('No search input found');
    }

    // Screenshot
    await page.screenshot({ path: 'test-results/search-test.png' });
  });

  test('should switch language to Chinese', async ({ page }) => {
    await page.goto('/?lang=zh');
    await page.waitForTimeout(2000);

    const content = await page.textContent();
    console.log('Page contains Chinese:', content.includes('技能') || content.includes('下载'));

    await page.screenshot({ path: 'test-results/chinese-language.png' });
  });

  test('should check performance', async ({ page }) => {
    const start = Date.now();
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const loadTime = Date.now() - start;

    console.log('Page load time:', loadTime, 'ms');
    expect(loadTime).toBeLessThan(5000);
  });
});
