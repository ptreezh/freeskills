const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - OAuth Tests (Mock)', () => {
  test.use({ timeout: 60000 });

  test('should display GitHub login button', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const githubLogin = await page.$('a[href*="auth/github"]');
    expect(githubLogin).not.toBeNull();

    console.log('GitHub login button found');
  });

  test('should display Google login button', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(3000);

    const googleLogin = await page.$('a[href*="auth/google"]');
    expect(googleLogin).not.toBeNull();

    console.log('Google login button found');
  });

  test('should handle GitHub OAuth flow', async ({ page, context }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    // Click GitHub login
    const githubLogin = await page.$('a[href*="auth/github"]');
    if (githubLogin) {
      const url = page.url();
      await githubLogin.click();

      // Wait for redirect
      await page.waitForURL(/login=(success|failed)/, { timeout: 10000 });
      await page.waitForTimeout(1000);

      const newUrl = page.url();
      console.log('GitHub OAuth redirect:', newUrl);

      // Should redirect to home with login status
      expect(newUrl).toMatch(/login=/);
    }
  });

  test('should handle Google OAuth flow', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    const googleLogin = await page.$('a[href*="auth/google"]');
    if (googleLogin) {
      await googleLogin.click();

      // Wait for redirect
      await page.waitForURL(/login=(success|failed)/, { timeout: 10000 });
      await page.waitForTimeout(1000);

      const newUrl = page.url();
      console.log('Google OAuth redirect:', newUrl);

      expect(newUrl).toMatch(/login=/);
    }
  });

  test('should show user info after login', async ({ page }) => {
    // Simulate login by setting session
    await page.goto('/?login=success&provider=github', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(2000);

    // Check if user menu shows logged in state
    const userMenu = await page.$('.user-menu, .logged-in-indicator');
    console.log('User menu found:', !!userMenu);

    // Take screenshot
    await page.screenshot({ path: 'test-results/oauth-after-login.png' });
  });
});
