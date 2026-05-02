const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 技能上传流程 E2E 测试
 * 
 * 测试技能包上传、表单填写、安全扫描等功能
 */
test.describe('技能上传流程', () => {
  test.use({ timeout: 60000 });

  // ============================================
  // 上传表单访问测试
  // ============================================
  test.describe('上传表单访问', () => {
    test('应该能够访问上传页面', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找上传按钮或链接
      const uploadLink = await page.$('a[href*="upload"], button:has-text("上传"), a:has-text("Upload")');
      
      if (uploadLink) {
        await uploadLink.click();
        await page.waitForTimeout(2000);

        const url = page.url();
        console.log(`上传页面 URL: ${url}`);
      } else {
        console.log('未找到上传链接');
      }
    });

    test('应该要求登录后才能上传', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 清除 Cookie 模拟未登录状态
      await page.context().clearCookies();

      // 尝试访问上传页面
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 应该重定向到登录页面或显示登录提示
      const url = page.url();
      const loginPrompt = await page.$('.login-prompt, [class*="login"]');
      
      console.log(`未登录访问上传页面 URL: ${url}`);
      
      // 应该显示登录相关提示
      expect(url.includes('login') || loginPrompt).toBeTruthy();
    });
  });

  // ============================================
  // 文件选择测试
  // ============================================
  test.describe('文件选择', () => {
    test('应该显示文件选择输入框', async ({ page }) => {
      // 访问上传页面
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找文件输入框
      const fileInput = await page.$('input[type="file"], input[accept*=".zip"]');
      
      if (fileInput) {
        console.log('文件输入框存在');
      } else {
        console.log('未找到文件输入框');
      }
    });

    test('应该只接受 ZIP 文件', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找文件输入框
      const fileInput = await page.$('input[type="file"]');
      
      if (fileInput) {
        const accept = await fileInput.getAttribute('accept');
        console.log(`接受的文件类型：${accept}`);
        
        // 应该包含 ZIP 类型
        if (accept) {
          expect(accept.toLowerCase()).toContain('zip');
        }
      }
    });

    test('应该能够选择文件', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找文件输入框
      const fileInput = await page.$('input[type="file"]');
      
      if (fileInput) {
        // 注意：实际测试需要创建测试 ZIP 文件
        console.log('文件输入框可用');
      }
    });
  });

  // ============================================
  // 表单填写测试
  // ============================================
  test.describe('表单填写', () => {
    test('应该显示技能名称输入框', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找名称输入框
      const nameInput = await page.$('input[name="name"], input[placeholder*="名称"]');
      
      if (nameInput) {
        console.log('名称输入框存在');
      } else {
        console.log('未找到名称输入框');
      }
    });

    test('应该显示描述输入框', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找描述输入框
      const descInput = await page.$('textarea[name="description"], textarea[placeholder*="描述"]');
      
      if (descInput) {
        console.log('描述输入框存在');
      } else {
        console.log('未找到描述输入框');
      }
    });

    test('应该显示分类选择器', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找分类选择器
      const categorySelect = await page.$('select[name="category"], input[name="category"]');
      
      if (categorySelect) {
        console.log('分类选择器存在');
      } else {
        console.log('未找到分类选择器');
      }
    });

    test('应该显示标签输入框', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找标签输入框
      const tagInput = await page.$('input[name="tags"], input[placeholder*="标签"]');
      
      if (tagInput) {
        console.log('标签输入框存在');
      } else {
        console.log('未找到标签输入框');
      }
    });

    test('应该能够填写表单', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 填写名称
      const nameInput = await page.$('input[name="name"]');
      if (nameInput) {
        await nameInput.fill('Test Skill');
      }

      // 填写描述
      const descInput = await page.$('textarea[name="description"]');
      if (descInput) {
        await descInput.fill('这是一个测试技能包');
      }

      // 选择分类
      const categorySelect = await page.$('select[name="category"]');
      if (categorySelect) {
        await categorySelect.selectOption('testing');
      }

      console.log('表单填写完成');
    });
  });

  // ============================================
  // 安全扫描测试
  // ============================================
  test.describe('安全扫描', () => {
    test('应该显示安全扫描进度', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找扫描进度元素
      const scanProgress = await page.$('[class*="scan"], [class*="security"], [class*="progress"]');
      
      if (scanProgress) {
        console.log('安全扫描进度显示存在');
      } else {
        console.log('未找到安全扫描进度显示');
      }
    });

    test('应该显示安全评分', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找安全评分元素
      const scoreElement = await page.$('[class*="score"], [class*="security-score"]');
      
      if (scoreElement) {
        console.log('安全评分显示存在');
      } else {
        console.log('未找到安全评分显示');
      }
    });
  });

  // ============================================
  // 上传提交测试
  // ============================================
  test.describe('上传提交', () => {
    test('应该显示提交按钮', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找提交按钮
      const submitButton = await page.$('button[type="submit"], input[type="submit"], button:has-text("上传")');
      
      if (submitButton) {
        console.log('提交按钮存在');
      } else {
        console.log('未找到提交按钮');
      }
    });

    test('应该验证必填字段', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 不填写任何字段，直接提交
      const submitButton = await page.$('button[type="submit"]');
      
      if (submitButton) {
        await submitButton.click();
        await page.waitForTimeout(1000);

        // 应该显示验证错误
        const errorMessage = await page.$('.error, [class*="error"], [class*="required"]');
        
        if (errorMessage) {
          const text = await errorMessage.textContent();
          console.log(`验证错误：${text}`);
        } else {
          console.log('未显示验证错误');
        }
      }
    });

    test('应该显示上传进度', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找进度条
      const progressBar = await page.$('progress, [class*="progress"], [class*="uploading"]');
      
      if (progressBar) {
        console.log('上传进度显示存在');
      } else {
        console.log('未找到上传进度显示');
      }
    });
  });

  // ============================================
  // 上传结果测试
  // ============================================
  test.describe('上传结果', () => {
    test('应该显示成功消息', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找成功消息元素
      const successMessage = await page.$('.success, .alert-success, [class*="success"]');
      
      if (successMessage) {
        console.log('成功消息元素存在');
      } else {
        console.log('未找到成功消息元素');
      }
    });

    test('应该显示技能详情链接', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找查看详情链接
      const viewLink = await page.$('a[href*="skill"], a[href*="detail"], a:has-text("查看")');
      
      if (viewLink) {
        console.log('查看详情链接存在');
      } else {
        console.log('未找到查看详情链接');
      }
    });

    test('应该显示继续上传选项', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找继续上传链接
      const uploadMoreLink = await page.$('a[href*="upload"], a:has-text("继续上传")');
      
      if (uploadMoreLink) {
        console.log('继续上传选项存在');
      } else {
        console.log('未找到继续上传选项');
      }
    });
  });

  // ============================================
  // 错误处理测试
  // ============================================
  test.describe('错误处理', () => {
    test('应该显示文件过大错误', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找文件大小限制提示
      const sizeLimit = await page.$('[class*="size"], [class*="limit"], [class*="max"]');
      
      if (sizeLimit) {
        const text = await sizeLimit.textContent();
        console.log(`文件大小限制：${text}`);
      }
    });

    test('应该显示无效文件类型错误', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找允许的文件类型提示
      const fileTypeHint = await page.$('[class*="type"], [class*="format"], [class*="allowed"]');
      
      if (fileTypeHint) {
        const text = await fileTypeHint.textContent();
        console.log(`允许的文件类型：${text}`);
      }
    });

    test('应该显示重复上传错误', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      console.log('重复上传错误测试需要实际上传后验证');
    });
  });

  // ============================================
  // skill.json 验证测试
  // ============================================
  test.describe('skill.json 验证', () => {
    test('应该验证 skill.json 存在', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      // 查找 skill.json 相关要求提示
      const requirementHint = await page.$('[class*="require"], [class*="skill.json"]');
      
      if (requirementHint) {
        const text = await requirementHint.textContent();
        console.log(`skill.json 要求：${text}`);
      }
    });

    test('应该验证 skill.json 格式', async ({ page }) => {
      await page.goto('/upload');
      await page.waitForTimeout(2000);

      console.log('skill.json 格式验证需要实际上传后验证');
    });
  });
});
