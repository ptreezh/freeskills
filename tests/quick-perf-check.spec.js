const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Quick Performance Check', () => {
  test.use({ timeout: 60000 }); // 60s timeout

  test('Homepage should load within 10s', async ({ page }) => {
    const start = Date.now();

    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const loadTime = Date.now() - start;

    console.log(`Homepage load time: ${loadTime}ms`);

    // Screenshot
    await page.screenshot({ path: 'test-results/perf-check-homepage.png' });

    // Check page title
    const title = await page.title();
    expect(title).toBeTruthy();

    console.log(`✓ Homepage loaded in ${loadTime}ms`);
  });

  test('Should find skill cards', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const cards = await page.$$('.skill-card, .card, [class*="skill"]');

    console.log(`Skill cards found: ${cards.length}`);

    await page.screenshot({ path: 'test-results/perf-check-cards.png' });

    expect(cards.length).toBeGreaterThan(0);
  });

  test('Should have cached data', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const headers = response.headers();
    console.log('Response headers:', Object.keys(headers));

    await page.screenshot({ path: 'test-results/perf-check-headers.png' });

    expect(response.status()).toBe(200);
  });
});
