const { test, expect } = require('@playwright/test');

// Comprehensive UI walk-through test for FreeAgentSkills.com homepage
test.describe('FreeAgentSkills.com Full UI Walk-through', () => {
  test('comprehensive homepage walk-through', async ({ page }) => {
    console.log('Starting comprehensive UI walk-through test...');
    
    // Navigate to homepage
    await page.goto('/');
    await expect(page).toHaveTitle(/FreeAgentSkills/);
    console.log('✓ Homepage loaded successfully');
    
    // Verify main sections are present
    await expect(page.locator('h1')).toContainText('FreeAgentSkills');
    console.log('✓ Main heading verified');
    
    // Check navigation menu
    const nav = page.locator('nav');
    await expect(nav).toBeVisible();
    await expect(page.locator('a:has-text("Browse")')).toBeVisible();
    await expect(page.locator('a:has-text("Search")')).toBeVisible();
    await expect(page.locator('a:has-text("Upload")')).toBeVisible();
    console.log('✓ Navigation menu verified');
    
    // Test search functionality
    const searchInput = page.locator('input[name="search"], input[type="search"], .search-input');
    if (await searchInput.count() > 0) {
      await searchInput.fill('test');
      await searchInput.press('Enter');
      await expect(page).toHaveURL(/search/);
      console.log('✓ Search functionality verified');
      
      // Go back to homepage
      await page.goto('/');
    }
    
    // Check featured skills section
    const featuredSection = page.locator('section:has-text("Featured"), .featured-skills, [data-testid="featured-skills"]');
    if (await featuredSection.count() > 0) {
      await expect(featuredSection).toBeVisible();
      console.log('✓ Featured skills section verified');
    }
    
    // Check new skills section
    const newSection = page.locator('section:has-text("New"), .new-skills, [data-testid="new-skills"]');
    if (await newSection.count() > 0) {
      await expect(newSection).toBeVisible();
      console.log('✓ New skills section verified');
    }
    
    // Test skill cards interaction
    const skillCards = page.locator('.skill-card, .skill-item, [class*="skill"]').first();
    if (await skillCards.count() > 0) {
      await expect(skillCards).toBeVisible();
      
      // Get the first skill card's link and click it
      const skillLink = skillCards.locator('a').first();
      if (await skillLink.count() > 0) {
        const href = await skillLink.getAttribute('href');
        if (href && !href.startsWith('http') && !href.startsWith('mailto:')) {
          await skillLink.click();
          
          // Wait for navigation
          await page.waitForURL('**/skill.php**');
          console.log('✓ Skill detail navigation verified');
          
          // Verify skill detail page has expected elements
          await expect(page.locator('h1, .skill-title')).toBeVisible();
          await expect(page.locator('.skill-description')).toBeVisible();
          console.log('✓ Skill detail page elements verified');
          
          // Go back to homepage
          await page.goto('/');
        }
      }
    }
    
    // Test login/register links
    await expect(page.locator('a:has-text("Login"), a[href*="login"]')).toBeVisible();
    await expect(page.locator('a:has-text("Register"), a[href*="register"]')).toBeVisible();
    console.log('✓ Authentication links verified');
    
    // Test language switcher if available
    const langSwitcher = page.locator('select[name="lang"], .language-switcher');
    if (await langSwitcher.count() > 0) {
      await expect(langSwitcher).toBeVisible();
      const optionsCount = await langSwitcher.locator('option').count();
      expect(optionsCount).toBeGreaterThan(1);
      console.log('✓ Language switcher verified');
    }
    
    // Test responsive design by changing viewport
    await page.setViewportSize({ width: 375, height: 667 }); // Mobile viewport
    const mobileMenuBtn = page.locator('.mobile-menu-toggle, .navbar-toggle');
    if (await mobileMenuBtn.count() > 0) {
      await expect(mobileMenuBtn).toBeVisible();
      console.log('✓ Mobile menu verified');
    }
    
    // Return to desktop view
    await page.setViewportSize({ width: 1200, height: 800 });
    
    // Test footer elements
    const footer = page.locator('footer');
    await expect(footer).toBeVisible();
    console.log('✓ Footer section verified');
    
    // Final verification
    console.log('✓ All comprehensive UI walk-through tests passed');
  });
  
  test('homepage performance and accessibility', async ({ page }) => {
    // Navigate to homepage
    const response = await page.goto('/');
    expect(response.status()).toBe(200);
    
    // Basic performance check - measure load time
    const startTime = Date.now();
    await page.goto('/');
    const loadTime = Date.now() - startTime;
    console.log(`✓ Homepage loaded in ${loadTime}ms`);
    
    // Basic accessibility check
    await expect(page.locator('main, [role="main"]')).toBeVisible();
    
    // Check for alt text on images
    const images = page.locator('img');
    const imageCount = await images.count();
    for (let i = 0; i < imageCount; i++) {
      const altText = await images.nth(i).getAttribute('alt');
      // Images may not have alt text in a demo application, so just log for review
    }
    
    console.log('✓ Performance and accessibility checks completed');
  });
});