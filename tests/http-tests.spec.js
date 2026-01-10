const { test, expect } = require('@playwright/test');

test.describe('FreeAgentSkills - Basic HTTP Tests', () => {
  test.use({ timeout: 20000 });

  test('GET / returns 200', async ({ request }) => {
    const response = await request.get('/');
    expect(response.status()).toBe(200);
    console.log('Response status:', response.status());
  });

  test('GET / returns content', async ({ request }) => {
    const response = await request.get('/');
    const text = await response.text();
    console.log('Response length:', text.length);
    expect(text.length).toBeGreaterThan(0);
  });

  test('GET /test.php returns 200', async ({ request }) => {
    const response = await request.get('/test.php');
    expect(response.status()).toBe(200);
    console.log('Test page status:', response.status());
  });
});
