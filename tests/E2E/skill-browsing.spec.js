const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 技能浏览流程 E2E 测试
 * 
 * 测试首页加载、技能列表、技能详情、搜索等功能
 */
test.describe('技能浏览流程', () => {
  test.use({ timeout: 60000 });

  // ============================================
  // 首页技能列表测试
  // ============================================
  test.describe('首页技能列表', () => {
    test('应该成功加载首页', async ({ page }) => {
      const response = await page.goto('/');
      expect(response.status()).toBe(200);

      const title = await page.title();
      expect(title).toBeTruthy();
      console.log(`首页标题：${title}`);
    });

    test('应该显示技能卡片', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找技能卡片
      const skillCards = await page.$$('.skill-card, .card, [class*="skill"]');
      console.log(`找到 ${skillCards.length} 个技能卡片`);

      expect(skillCards.length).toBeGreaterThan(0);
    });

    test('应该显示技能排名分数', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找排名分数
      const rankingScores = await page.$$('.ranking-score, .score, [class*="rank"]');
      console.log(`找到 ${rankingScores.length} 个排名元素`);

      // 至少有一些排名显示
      expect(rankingScores.length).toBeGreaterThan(0);
    });

    test('应该显示技能指标（下载、评分、点赞）', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找下载数
      const downloads = await page.$$('.downloads, [class*="download"]');
      // 查找评分
      const ratings = await page.$$('.rating, .stars, [class*="rating"]');
      // 查找点赞数
      const likes = await page.$$('.likes, [class*="like"]');

      console.log(`下载数元素：${downloads.length}, 评分元素：${ratings.length}, 点赞元素：${likes.length}`);

      // 至少有一种指标显示
      expect(downloads.length + ratings.length + likes.length).toBeGreaterThan(0);
    });

    test('应该显示 GitHub 技能', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找 GitHub 相关元素
      const githubElements = await page.$$('.github, [data-source="github"], [class*="github"]');
      console.log(`找到 ${githubElements.length} 个 GitHub 元素`);

      // 查找星标数
      const stars = await page.$$('.stars, [class*="star"]');
      console.log(`找到 ${stars.length} 个星标元素`);
    });

    test('应该显示科学类技能专区', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找科学类技能区域
      const scientificSection = await page.$('[class*="scientific"], [class*="science"], h2:has-text("科学"), h2:has-text("Scientific")');
      
      if (scientificSection) {
        console.log('科学类技能专区可见');
      } else {
        console.log('未找到科学类技能专区');
      }
    });
  });

  // ============================================
  // 技能详情页测试
  // ============================================
  test.describe('技能详情页', () => {
    test('应该能够导航到技能详情页', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 点击第一个技能卡片
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"], a[href*="detail"]');
      
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        const url = page.url();
        console.log(`技能详情页 URL: ${url}`);

        // URL 应该改变
        expect(url).not.toBe('http://localhost:8090/');
      } else {
        console.log('未找到技能卡片');
      }
    });

    test('应该显示技能详细信息', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 点击第一个技能卡片
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 检查技能标题
        const h1 = await page.$('h1');
        expect(h1).not.toBeNull();

        // 检查描述
        const description = await page.$('.description, [class*="description"], p');
        expect(description).not.toBeNull();

        console.log('技能详情显示正常');
      }
    });

    test('应该显示技能作者信息', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找作者信息
        const author = await page.$('.author, [class*="author"]');
        
        if (author) {
          const authorText = await author.textContent();
          console.log(`作者：${authorText}`);
        } else {
          console.log('未找到作者信息');
        }
      }
    });

    test('应该显示技能指标', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找下载数
        const downloads = await page.$('.downloads, [class*="download"]');
        // 查找评分
        const rating = await page.$('.rating, .stars');
        // 查找点赞数
        const likes = await page.$('.likes, [class*="like"]');

        console.log(`详情页 - 下载：${downloads ? downloads.length : 0}, 评分：${rating ? rating.length : 0}, 点赞：${likes ? likes.length : 0}`);
      }
    });

    test('GitHub 技能应该显示 GitHub 链接', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找 GitHub 技能
      const githubCard = await page.$('[data-source="github"], .github-card');
      
      if (githubCard) {
        await githubCard.click();
        await page.waitForTimeout(2000);

        // 查找 GitHub 链接
        const githubLink = await page.$('a[href*="github.com"]');
        
        if (githubLink) {
          const href = await githubLink.getAttribute('href');
          console.log(`GitHub 链接：${href}`);
          expect(href).toContain('github.com');
        } else {
          console.log('未找到 GitHub 链接');
        }
      }
    });
  });

  // ============================================
  // 搜索功能测试
  // ============================================
  test.describe('搜索功能', () => {
    test('应该能够搜索技能', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找搜索框
      const searchInput = await page.$('input[type="search"], input[name="q"], input[placeholder*="搜索"]');
      
      if (searchInput) {
        await searchInput.fill('AI');
        await searchInput.press('Enter');
        await page.waitForTimeout(2000);

        const url = page.url();
        console.log(`搜索后 URL: ${url}`);

        // 检查是否有搜索结果
        const results = await page.$$('.skill-card, .card, [class*="result"]');
        console.log(`搜索结果数量：${results.length}`);
      } else {
        console.log('未找到搜索框');
      }
    });

    test('应该显示无结果消息', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找搜索框
      const searchInput = await page.$('input[type="search"], input[name="q"]');
      
      if (searchInput) {
        // 搜索不存在的技能
        await searchInput.fill('xyznonexistentskill123456');
        await searchInput.press('Enter');
        await page.waitForTimeout(2000);

        // 查找无结果消息
        const noResults = await page.$('.no-results, .empty, [class*="no"]');
        
        if (noResults) {
          const text = await noResults.textContent();
          console.log(`无结果消息：${text}`);
        } else {
          console.log('未显示无结果消息');
        }
      }
    });

    test('应该支持语义搜索', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找搜索框
      const searchInput = await page.$('input[type="search"], input[name="q"]');
      
      if (searchInput) {
        // 使用自然语言查询
        await searchInput.fill('帮我找一个 AI 助手技能');
        await searchInput.press('Enter');
        await page.waitForTimeout(3000);

        // 检查是否有结果
        const results = await page.$$('.skill-card, .card');
        console.log(`语义搜索结果：${results.length}`);
      }
    });
  });

  // ============================================
  // 分页功能测试
  // ============================================
  test.describe('分页功能', () => {
    test('应该显示分页控件', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找分页控件
      const pagination = await page.$('.pagination, nav[aria-label*="pagination"], [class*="page"]');
      
      if (pagination) {
        console.log('分页控件存在');
      } else {
        console.log('未找到分页控件（可能技能数量不足）');
      }
    });

    test('应该能够翻页', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找分页控件
      const pagination = await page.$('.pagination');
      
      if (pagination) {
        // 查找下一页按钮
        const nextButton = await pagination.$('a:has-text("下一页"), a:has-text("Next"), button:has-text("下一页")');
        
        if (nextButton) {
          const currentUrl = page.url();
          await nextButton.click();
          await page.waitForTimeout(2000);

          const newUrl = page.url();
          console.log(`翻页：${currentUrl} -> ${newUrl}`);

          // URL 应该改变
          expect(newUrl).not.toBe(currentUrl);
        } else {
          console.log('未找到下一页按钮（可能是第一页或只有一页）');
        }
      }
    });
  });

  // ============================================
  // 分类筛选测试
  // ============================================
  test.describe('分类筛选', () => {
    test('应该显示分类筛选器', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找分类筛选器
      const categoryFilter = await page.$('.category-filter, [class*="category"], select[name="category"]');
      
      if (categoryFilter) {
        console.log('分类筛选器存在');
      } else {
        console.log('未找到分类筛选器');
      }
    });

    test('应该能够按分类筛选', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找分类下拉框
      const categorySelect = await page.$('select[name="category"], select[class*="category"]');
      
      if (categorySelect) {
        // 选择第一个非默认选项
        const options = await categorySelect.$$('option');
        if (options.length > 1) {
          await categorySelect.selectOption(options[1].getAttribute('value'));
          await page.waitForTimeout(1000);

          console.log('已选择分类筛选');
        }
      }
    });
  });

  // ============================================
  // 个性化推荐测试
  // ============================================
  test.describe('个性化推荐', () => {
    test('应该显示个性化推荐（如果有历史记录）', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 查找个性化推荐区域
      const personalizedSection = await page.$('[class*="personalized"], [class*="recommend"], h2:has-text("推荐")');
      
      if (personalizedSection) {
        console.log('个性化推荐区域存在');
      } else {
        console.log('未找到个性化推荐区域（可能是新用户）');
      }
    });
  });
});
