const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Simple Server Test', () => {
  test('should connect to server', async ({ page }) => {
    // Just try to connect with minimal expectations
    const response = await page.goto('/test.php', { waitUntil: 'domcontentloaded', timeout: 30000 });

    expect(response.status()).toBe(200);

    // Check page has content
    const title = await page.title();
    console.log('Page title:', title);

    // Take screenshot for debugging
    await page.screenshot({ path: 'test-results/simple-test.png', fullPage: true });
  });

  test('should load without errors', async ({ page, context }) => {
    // Capture console errors
    const errors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') {
        errors.push(msg.text());
      }
    });

    await page.goto('/test.php', { timeout: 30000 });

    expect(errors.length).toBe(0);
  });
});
