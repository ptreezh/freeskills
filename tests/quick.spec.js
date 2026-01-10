const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Quick Test', () => {
  test('server responds', async ({ request, context }) => {
    // Use request instead of page for faster test
    const response = await request.get('/');
    expect(response.status()).toBe(200);
  });

  test('homepage loads', async ({ page }) => {
    await page.goto('/', { timeout: 15000 });
    const title = await page.title();
    expect(title).toBeTruthy();
  });
});
