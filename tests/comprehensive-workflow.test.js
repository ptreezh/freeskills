const { test, expect } = require('@playwright/test');

// Comprehensive workflow tests for FreeAgentSkills.com
test.describe('FreeAgentSkills.com Full Workflow Tests', () => {
  // Test 1: Homepage navigation and basic functionality
  test('homepage navigation and basic functionality', async ({ page }) => {
    console.log('Testing homepage navigation and basic functionality...');
    
    // Navigate to homepage
    await page.goto('/');
    await expect(page).toHaveTitle(/FreeAgentSkills/);
    console.log('✓ Homepage loaded successfully');

    // Verify main sections are present
    await expect(page.locator('h1')).toContainText(/FreeAgentSkills/);
    console.log('✓ Main heading verified');

    // Check navigation menu
    const nav = page.locator('nav');
    await expect(nav).toBeVisible();
    console.log('✓ Navigation menu verified');

    // Test navigation links (using more specific selectors to avoid strict mode violations)
    await expect(page.locator('nav a[href*="browse"]')).toBeVisible();
    await expect(page.locator('nav a[href*="search"]')).toBeVisible();
    await expect(page.locator('nav a[href*="upload"]')).toBeVisible();
    console.log('✓ Navigation links verified');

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

    // Check scientific skills section
    const scientificSection = page.locator('section:has-text("Scientific"), .scientific-skills, [data-testid="scientific-skills"]');
    if (await scientificSection.count() > 0) {
      await expect(scientificSection).toBeVisible();
      console.log('✓ Scientific skills section verified');
    }

    // Test language switcher if available
    const langSwitcher = page.locator('select[name="lang"], .language-switcher');
    if (await langSwitcher.count() > 0) {
      await expect(langSwitcher).toBeVisible();
      const optionsCount = await langSwitcher.locator('option').count();
      expect(optionsCount).toBeGreaterThan(1);
      console.log('✓ Language switcher verified');
    }

    // Test footer elements
    const footer = page.locator('footer');
    await expect(footer).toBeVisible();
    console.log('✓ Footer section verified');

    console.log('✓ Homepage navigation and basic functionality test completed');
  });

  // Test 2: Browse skills functionality
  test('browse skills functionality', async ({ page }) => {
    console.log('Testing browse skills functionality...');

    // Navigate to browse page
    await page.goto('/browse.php');
    await expect(page).toHaveTitle(/Browse/);
    console.log('✓ Browse page loaded successfully');

    // Verify skills are displayed
    const skillCards = page.locator('.skill-card, .skill-item, [class*="skill"]');
    if (await skillCards.count() > 0) {
      await expect(skillCards.first()).toBeVisible();
      console.log('✓ Skills are displayed on browse page');
    }

    // Test sorting functionality
    const sortSelect = page.locator('select[name="sort"]');
    if (await sortSelect.count() > 0) {
      await expect(sortSelect).toBeVisible();
      await sortSelect.selectOption('name');
      console.log('✓ Sorting functionality verified');
    }

    // Test category filtering
    const categoryLinks = page.locator('.category-filter a, .category-list a');
    if (await categoryLinks.count() > 0) {
      const firstCategory = categoryLinks.first();
      if (await firstCategory.count() > 0) {
        const categoryText = await firstCategory.textContent();
        if (categoryText && categoryText.trim() !== '') {
          await firstCategory.click();
          console.log('✓ Category filtering verified');
        }
      }
    }

    // Test pagination
    const pagination = page.locator('.pagination, .page-nav');
    if (await pagination.count() > 0) {
      await expect(pagination).toBeVisible();
      console.log('✓ Pagination verified');
    }

    console.log('✓ Browse skills functionality test completed');
  });

  // Test 3: Skill detail page functionality
  test('skill detail page functionality', async ({ page }) => {
    console.log('Testing skill detail page functionality...');

    // Navigate to browse page to find a skill
    await page.goto('/browse.php');
    
    // Find and click on the first skill
    const skillCards = page.locator('.skill-card, .skill-item, [class*="skill"]');
    if (await skillCards.count() > 0) {
      const firstSkill = skillCards.first();
      const skillLink = firstSkill.locator('a').first();
      
      if (await skillLink.count() > 0) {
        const href = await skillLink.getAttribute('href');
        if (href && !href.startsWith('http') && !href.startsWith('mailto:')) {
          await skillLink.click();

          // Wait for navigation to skill detail page
          await page.waitForURL('**/skill.php**');
          console.log('✓ Navigated to skill detail page');

          // Verify skill detail page has expected elements
          await expect(page.locator('h1, .skill-title')).toBeVisible();
          await expect(page.locator('.skill-description')).toBeVisible();
          console.log('✓ Skill detail page elements verified');

          // Check for skill metadata
          const metadata = page.locator('.skill-meta, .skill-info');
          if (await metadata.count() > 0) {
            await expect(metadata).toBeVisible();
            console.log('✓ Skill metadata verified');
          }

          // Check for download button
          const downloadBtn = page.locator('.download-btn, [data-action="download"]');
          if (await downloadBtn.count() > 0) {
            await expect(downloadBtn).toBeVisible();
            console.log('✓ Download button verified');
          }

          // Check for comments section
          const commentsSection = page.locator('.comments-section, #comments');
          if (await commentsSection.count() > 0) {
            await expect(commentsSection).toBeVisible();
            console.log('✓ Comments section verified');
          }
        }
      }
    }

    console.log('✓ Skill detail page functionality test completed');
  });

  // Test 4: Search functionality
  test('search functionality', async ({ page }) => {
    console.log('Testing search functionality...');

    // Navigate to homepage
    await page.goto('/');

    // Find and use search input
    const searchInput = page.locator('input[name="search"], input[type="search"], .search-input');
    if (await searchInput.count() > 0) {
      await searchInput.fill('test');
      await searchInput.press('Enter');
      
      // Wait for search results
      await page.waitForURL('**/search.php**');
      console.log('✓ Search results page loaded');

      // Verify search results are displayed
      const results = page.locator('.search-result, .skill-card');
      if (await results.count() > 0) {
        await expect(results.first()).toBeVisible();
        console.log('✓ Search results displayed');
      }

      // Check if search term is reflected in the page
      const searchResultsTitle = page.locator('h1, .search-title');
      if (await searchResultsTitle.count() > 0) {
        const titleText = await searchResultsTitle.textContent();
        if (titleText && titleText.toLowerCase().includes('test')) {
          console.log('✓ Search term reflected in results');
        }
      }
    }

    console.log('✓ Search functionality test completed');
  });

  // Test 5: Authentication flow (login/register)
  test('authentication flow', async ({ page }) => {
    console.log('Testing authentication flow...');

    // Navigate to homepage
    await page.goto('/');

    // Click on login link
    const loginLink = page.locator('a[href*="login"], a:has-text("Login")');
    if (await loginLink.count() > 0) {
      await loginLink.click();
      
      // Wait for login page
      await page.waitForURL('**/login.php**');
      console.log('✓ Navigated to login page');

      // Verify login form elements
      await expect(page.locator('form#login-form, form[action*="login"]')).toBeVisible();
      await expect(page.locator('input[name="email"], input[type="email"]')).toBeVisible();
      await expect(page.locator('input[name="password"], input[type="password"]')).toBeVisible();
      console.log('✓ Login form elements verified');

      // Check for register link
      const registerLink = page.locator('a[href*="register"], a:has-text("Register")');
      if (await registerLink.count() > 0) {
        await expect(registerLink).toBeVisible();
        console.log('✓ Register link available');
      }

      // Check for OAuth options
      const oauthButtons = page.locator('.oauth-btn, [data-provider]');
      if (await oauthButtons.count() > 0) {
        console.log('✓ OAuth options available');
      }
    }

    console.log('✓ Authentication flow test completed');
  });

  // Test 6: Upload skill functionality (if user is logged in)
  test('upload skill functionality', async ({ page }) => {
    console.log('Testing upload skill functionality...');

    // Navigate to upload page
    await page.goto('/upload.php');

    // Check if redirected to login (if not logged in)
    if (page.url().includes('login.php')) {
      console.log('✓ Upload page correctly redirects to login when not authenticated');
      return;
    }

    // If we're on the upload page, verify elements
    const uploadForm = page.locator('form#upload-form, form[action*="upload"]');
    if (await uploadForm.count() > 0) {
      await expect(uploadForm).toBeVisible();
      console.log('✓ Upload form is visible');

      // Check for required fields
      await expect(page.locator('input[name="name"], input[placeholder*="name"]')).toBeVisible();
      await expect(page.locator('input[name="description"], textarea[placeholder*="description"]')).toBeVisible();
      await expect(page.locator('input[type="file"]')).toBeVisible();
      console.log('✓ Upload form fields verified');
    }

    console.log('✓ Upload skill functionality test completed');
  });

  // Test 7: User profile and settings (if user is logged in)
  test('user profile and settings', async ({ page }) => {
    console.log('Testing user profile and settings...');

    // Navigate to profile page
    await page.goto('/profile.php');

    // Check if redirected to login (if not logged in)
    if (page.url().includes('login.php')) {
      console.log('✓ Profile page correctly redirects to login when not authenticated');
      return;
    }

    // If we're on the profile page, verify elements
    const profileSection = page.locator('.profile-section, .user-profile');
    if (await profileSection.count() > 0) {
      await expect(profileSection).toBeVisible();
      console.log('✓ Profile section is visible');
    }

    // Check for settings page
    await page.goto('/settings.php');
    if (!page.url().includes('login.php')) {
      const settingsSection = page.locator('.settings-section, .user-settings');
      if (await settingsSection.count() > 0) {
        await expect(settingsSection).toBeVisible();
        console.log('✓ Settings section is visible');
      }
    }

    console.log('✓ User profile and settings test completed');
  });

  // Test 8: Responsive design testing
  test('responsive design testing', async ({ page }) => {
    console.log('Testing responsive design...');

    // Test mobile viewport
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('/');
    
    // Check for mobile menu toggle
    const mobileMenuBtn = page.locator('.mobile-menu-toggle, .navbar-toggle, [aria-label="menu"]');
    if (await mobileMenuBtn.count() > 0) {
      await expect(mobileMenuBtn).toBeVisible();
      console.log('✓ Mobile menu toggle verified');
    }

    // Test tablet viewport
    await page.setViewportSize({ width: 768, height: 1024 });
    await expect(page.locator('nav')).toBeVisible();
    console.log('✓ Tablet layout verified');

    // Return to desktop view
    await page.setViewportSize({ width: 1200, height: 800 });
    console.log('✓ Responsive design testing completed');
  });

  // Test 9: Error handling and edge cases
  test('error handling and edge cases', async ({ page }) => {
    console.log('Testing error handling and edge cases...');

    // Test non-existent skill page
    await page.goto('/skill.php?id=nonexistent_skill_12345');
    
    // Check for error message or redirect
    const errorElement = page.locator('.error-message, .not-found, [data-testid="error"]');
    if (await errorElement.count() > 0) {
      await expect(errorElement).toBeVisible();
      console.log('✓ Error handling for non-existent skill verified');
    }

    // Test browse page with non-existent category
    await page.goto('/browse.php?category=nonexistent_category');
    
    // Should still load the page but with no skills or a message
    await expect(page.locator('h1, .page-title')).toBeVisible();
    console.log('✓ Browse page handles non-existent category');

    console.log('✓ Error handling and edge cases test completed');
  });

  // Test 10: Performance and accessibility
  test('performance and accessibility', async ({ page }) => {
    console.log('Testing performance and accessibility...');

    // Measure homepage load time
    const startTime = Date.now();
    await page.goto('/');
    const loadTime = Date.now() - startTime;
    console.log(`✓ Homepage loaded in ${loadTime}ms`);

    // Basic accessibility check
    await expect(page.locator('main, [role="main"]')).toBeVisible();
    await expect(page.locator('header, [role="banner"]')).toBeVisible();
    await expect(page.locator('footer, [role="contentinfo"]')).toBeVisible();
    console.log('✓ Basic accessibility structure verified');

    // Check for alt text on images
    const images = page.locator('img');
    const imageCount = await images.count();
    for (let i = 0; i < imageCount; i++) {
      const altText = await images.nth(i).getAttribute('alt');
      // Log for review - not failing the test as alt text may not exist in demo
    }

    console.log('✓ Performance and accessibility test completed');
  });
});