const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Performance Optimized Tests', () => {
  test.use({ timeout: 60000 }); // 60s timeout

  test.beforeAll(async ({ request }) => {
    // Warm cache by making a request
    await request.get('/');
  });

  test('should load homepage quickly (< 10s)', async ({ page }) => {
    const start = Date.now();

    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000); // Additional wait for content

    const loadTime = Date.now() - start;
    console.log('Homepage load time:', loadTime, 'ms');

    expect(loadTime).toBeLessThan(10000);

    // Check for skill cards
    const cards = await page.$$('.skill-card, .card');
    console.log('Skill cards found:', cards.length);
    expect(cards.length).toBeGreaterThan(0);
  });

  test('should switch language quickly', async ({ page }) => {
    const start = Date.now();

    await page.goto('/?lang=zh', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    const loadTime = Date.now() - start;
    console.log('Language switch time:', loadTime, 'ms');

    expect(loadTime).toBeLessThan(5000);

    const content = await page.textContent();
    const hasChinese = /[\u4e00-\u9fa5]/.test(content);
    expect(hasChinese).toBeTruthy();
  });

  test('should search quickly', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    const start = Date.now();

    const searchInput = await page.$('input[type="search"], input[name="search"]');
    if (searchInput) {
      await searchInput.fill('claude');
      await searchInput.press('Enter');
      await page.waitForTimeout(2000);

      const loadTime = Date.now() - start;
      console.log('Search time:', loadTime, 'ms');

      expect(loadTime).toBeLessThan(5000);
    }
  });

  test('should navigate to skill detail quickly', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    const firstCard = await page.$('.skill-card, .card');
    if (firstCard) {
      const start = Date.now();

      await firstCard.click();
      await page.waitForLoadState('networkidle');

      const loadTime = Date.now() - start;
      console.log('Detail page load time:', loadTime, 'ms');

      expect(loadTime).toBeLessThan(10000);
    }
  });

  test('should have cached data working', async ({ page }) => {
    // Make multiple requests to verify caching
    const times = [];

    for (let i = 0; i < 3; i++) {
      const start = Date.now();
      await page.goto('/', { waitUntil: 'domcontentloaded' });
      await page.waitForTimeout(1000);
      times.push(Date.now() - start);
    }

    console.log('Load times:', times, 'ms');
    console.log('Average:', Math.floor(times.reduce((a, b) => a + b, 0) / times.length), 'ms');

    // Second and third requests should be faster (from cache)
    expect(times[1]).toBeLessThan(times[0]);
    expect(times[2]).toBeLessThan(times[0]);
  });
});
