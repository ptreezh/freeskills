const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Direct Tests (No Global Setup)', () => {
  test.use({ timeout: 120000 });

  test.beforeEach(async ({ page }) => {
    // Wait for page to load
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(5000); // Additional wait for content
  });

  test('Homepage loads', async ({ page }) => {
    const title = await page.title();
    console.log('Page title:', title);
    expect(title).toBeTruthy();
    await page.screenshot({ path: 'test-results/live-test-homepage.png' });
  });

  test('Skills are displayed', async ({ page }) => {
    const cards = await page.$$('.skill-card, .card, a[href*="skill"]');
    console.log('Skill cards found:', cards.length);
    expect(cards.length).toBeGreaterThan(0);
  });

  test('English language loads', async ({ page }) => {
    await page.goto('/?lang=en', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(3000);

    const content = await page.textContent();
    const hasEnglish = /(Skills|Home|Download)/i.test(content);
    console.log('Has English text:', hasEnglish);
    expect(hasEnglish).toBeTruthy();
    await page.screenshot({ path: 'test-results/live-test-english.png' });
  });

  test('Chinese language loads', async ({ page }) => {
    await page.goto('/?lang=zh', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(3000);

    const content = await page.textContent();
    const hasChinese = /(技能|首页|下载)/.test(content);
    console.log('Has Chinese text:', hasChinese);
    expect(hasChinese).toBeTruthy();
    await page.screenshot({ path: 'test-results/live-test-chinese.png' });
  });

  test('Search functionality', async ({ page }) => {
    const searchInput = await page.$('input[type="search"], input[name="search"], input[placeholder*="search" i]');
    if (searchInput) {
      await searchInput.fill('claude');
      await searchInput.press('Enter');
      await page.waitForTimeout(5000);
      await page.screenshot({ path: 'test-results/live-test-search.png' });
      console.log('Search executed');
    }
  });

  test('Responsive mobile', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(3000);
    await page.screenshot({ path: 'test-results/live-test-mobile.png' });
    console.log('Mobile viewport tested');
  });

  test('Responsive desktop', async ({ page }) => {
    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto('/', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForTimeout(3000);
    await page.screenshot({ path: 'test-results/live-test-desktop.png' });
    console.log('Desktop viewport tested');
  });
});
