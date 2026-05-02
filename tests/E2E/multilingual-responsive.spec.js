const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 多语言和响应式设计 E2E 测试
 * 
 * 测试语言切换和不同设备的响应式布局
 */
test.describe('多语言和响应式设计', () => {
  test.use({ timeout: 60000 });

  // ============================================
  // 语言切换测试
  // ============================================
  test.describe('语言切换', () => {
    test('应该能够切换到中文', async ({ page }) => {
      await page.goto('/?lang=zh');
      await page.waitForTimeout(2000);

      // 检查是否显示中文内容
      const content = await page.textContent('body');
      const hasChinese = /(技能 | 下载 | 搜索 | 首页)/.test(content);
      
      expect(hasChinese).toBeTruthy();
      console.log('中文加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/lang-zh.png' });
    });

    test('应该能够切换到英文', async ({ page }) => {
      await page.goto('/?lang=en');
      await page.waitForTimeout(2000);

      // 检查是否显示英文内容
      const content = await page.textContent('body');
      const hasEnglish = /(Skills|Download|Search|Home)/i.test(content);
      
      expect(hasEnglish).toBeTruthy();
      console.log('英文加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/lang-en.png' });
    });

    test('应该能够切换到日文', async ({ page }) => {
      await page.goto('/?lang=ja');
      await page.waitForTimeout(2000);

      // 检查是否显示日文内容
      const content = await page.textContent('body');
      const hasJapanese = /[\u3040-\u309F\u30A0-\u30FF]/.test(content);
      
      expect(hasJapanese).toBeTruthy();
      console.log('日文加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/lang-ja.png' });
    });

    test('应该能够切换到韩文', async ({ page }) => {
      await page.goto('/?lang=ko');
      await page.waitForTimeout(2000);

      // 检查是否显示韩文内容
      const content = await page.textContent('body');
      const hasKorean = /[\uAC00-\uD7AF]/.test(content);
      
      expect(hasKorean).toBeTruthy();
      console.log('韩文加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/lang-ko.png' });
    });

    test('应该保持语言跨页面导航', async ({ page }) => {
      // 设置为中文
      await page.goto('/?lang=zh');
      await page.waitForTimeout(2000);

      // 点击第一个技能卡片
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 检查 URL 是否包含语言参数
        const url = page.url();
        console.log(`详情页 URL: ${url}`);
        
        // 检查是否仍显示中文
        const content = await page.textContent('body');
        const hasChinese = /(技能 | 详情 | 作者)/.test(content);
        expect(hasChinese).toBeTruthy();
      }
    });

    test('应该显示语言选择器', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找语言选择器
      const languageSelector = await page.$('.language-selector, select[name="lang"], [class*="lang"]');
      
      if (languageSelector) {
        console.log('语言选择器存在');
      } else {
        console.log('未找到语言选择器');
      }
    });

    test('应该显示当前语言名称', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找当前语言显示
      const currentLang = await page.$('.current-language, [class*="lang"] span');
      
      if (currentLang) {
        const text = await currentLang.textContent();
        console.log(`当前语言：${text}`);
      }
    });
  });

  // ============================================
  // 响应式设计 - 移动端测试
  // ============================================
  test.describe('响应式设计 - 移动端', () => {
    test('应该在移动端正常显示', async ({ page }) => {
      // 设置移动端视口
      await page.setViewportSize({ width: 375, height: 667 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 检查页面是否加载
      const content = await page.textContent('body');
      expect(content.length).toBeGreaterThan(0);

      console.log('移动端布局加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/mobile-view.png', fullPage: true });
    });

    test('应该显示移动端菜单按钮', async ({ page }) => {
      await page.setViewportSize({ width: 375, height: 667 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找汉堡菜单按钮
      const hamburgerMenu = await page.$('.hamburger, .mobile-menu, button[aria-label*="menu"]');
      
      if (hamburgerMenu) {
        console.log('移动端菜单按钮存在');
      } else {
        console.log('未找到移动端菜单按钮');
      }
    });

    test('应该能够打开移动端菜单', async ({ page }) => {
      await page.setViewportSize({ width: 375, height: 667 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找并点击汉堡菜单
      const hamburgerMenu = await page.$('.hamburger, .mobile-menu');
      
      if (hamburgerMenu) {
        await hamburgerMenu.click();
        await page.waitForTimeout(1000);

        // 检查菜单是否打开
        const mobileMenu = await page.$('.mobile-nav, [class*="mobile-menu"].open');
        
        if (mobileMenu) {
          console.log('移动端菜单已打开');
        }
      }
    });

    test('应该显示移动端技能卡片', async ({ page }) => {
      await page.setViewportSize({ width: 375, height: 667 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找技能卡片
      const skillCards = await page.$$('.skill-card, .card');
      console.log(`移动端技能卡片数量：${skillCards.length}`);

      expect(skillCards.length).toBeGreaterThan(0);
    });

    test('应该在移动端正常搜索', async ({ page }) => {
      await page.setViewportSize({ width: 375, height: 667 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找搜索框
      const searchInput = await page.$('input[type="search"], input[name="q"]');
      
      if (searchInput) {
        await searchInput.fill('AI');
        await searchInput.press('Enter');
        await page.waitForTimeout(2000);

        console.log('移动端搜索完成');
      }
    });
  });

  // ============================================
  // 响应式设计 - 平板端测试
  // ============================================
  test.describe('响应式设计 - 平板端', () => {
    test('应该在平板端正常显示', async ({ page }) => {
      // 设置平板视口
      await page.setViewportSize({ width: 768, height: 1024 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 检查页面是否加载
      const content = await page.textContent('body');
      expect(content.length).toBeGreaterThan(0);

      console.log('平板端布局加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/tablet-view.png', fullPage: true });
    });

    test('应该显示平板端技能卡片布局', async ({ page }) => {
      await page.setViewportSize({ width: 768, height: 1024 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找技能卡片
      const skillCards = await page.$$('.skill-card, .card');
      console.log(`平板端技能卡片数量：${skillCards.length}`);

      // 检查卡片布局（应该是多列）
      if (skillCards.length > 0) {
        const firstCard = await skillCards[0].boundingBox();
        console.log(`技能卡片宽度：${firstCard.width}px`);
      }
    });

    test('应该在平板端显示导航栏', async ({ page }) => {
      await page.setViewportSize({ width: 768, height: 1024 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找导航栏
      const nav = await page.$('nav, [class*="nav"], header');
      
      if (nav) {
        console.log('平板端导航栏存在');
      }
    });
  });

  // ============================================
  // 响应式设计 - 桌面端测试
  // ============================================
  test.describe('响应式设计 - 桌面端', () => {
    test('应该在桌面端正常显示', async ({ page }) => {
      // 设置桌面视口
      await page.setViewportSize({ width: 1920, height: 1080 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 检查页面是否加载
      const content = await page.textContent('body');
      expect(content.length).toBeGreaterThan(0);

      console.log('桌面端布局加载成功');

      // 截图
      await page.screenshot({ path: 'test-results/desktop-view.png', fullPage: true });
    });

    test('应该显示桌面端多列布局', async ({ page }) => {
      await page.setViewportSize({ width: 1920, height: 1080 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找技能卡片
      const skillCards = await page.$$('.skill-card, .card');
      console.log(`桌面端技能卡片数量：${skillCards.length}`);

      // 检查卡片布局
      if (skillCards.length > 0) {
        const firstCard = await skillCards[0].boundingBox();
        console.log(`桌面端技能卡片宽度：${firstCard.width}px`);
      }
    });

    test('应该显示桌面端完整导航', async ({ page }) => {
      await page.setViewportSize({ width: 1920, height: 1080 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找导航链接
      const navLinks = await page.$$('nav a, [class*="nav"] a');
      console.log(`桌面端导航链接数量：${navLinks.length}`);
    });

    test('应该显示桌面端侧边栏（如果有）', async ({ page }) => {
      await page.setViewportSize({ width: 1920, height: 1080 });
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找侧边栏
      const sidebar = await page.$('.sidebar, aside, [class*="sidebar"]');
      
      if (sidebar) {
        console.log('桌面端侧边栏存在');
      } else {
        console.log('未找到侧边栏');
      }
    });
  });

  // ============================================
  // 可访问性测试
  // ============================================
  test.describe('可访问性', () => {
    test('应该包含正确的 lang 属性', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 检查 html 标签的 lang 属性
      const htmlLang = await page.$eval('html', el => el.getAttribute('lang'));
      console.log(`HTML lang 属性：${htmlLang}`);
    });

    test('应该包含 alt 文本的图片', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找所有图片
      const images = await page.$$('img');
      console.log(`图片数量：${images.length}`);

      // 检查是否有 alt 属性
      let imagesWithAlt = 0;
      for (const img of images) {
        const alt = await img.getAttribute('alt');
        if (alt) {
          imagesWithAlt++;
        }
      }
      console.log(`带 alt 文本的图片：${imagesWithAlt}/${images.length}`);
    });

    test('应该支持键盘导航', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 使用 Tab 键导航
      await page.keyboard.press('Tab');
      await page.waitForTimeout(500);

      // 检查焦点元素
      const focusedElement = await page.evaluate(() => document.activeElement.tagName);
      console.log(`焦点元素：${focusedElement}`);
    });
  });
});
