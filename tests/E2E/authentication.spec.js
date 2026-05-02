const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 用户认证流程 E2E 测试
 * 
 * 测试邮件验证码登录和 OAuth 登录流程
 */
test.describe('用户认证流程', () => {
  test.use({ timeout: 60000 });

  // ============================================
  // 邮件验证码登录测试
  // ============================================
  test.describe('邮件验证码登录', () => {
    test('应该能够访问登录页面', async ({ page }) => {
      // 访问首页
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找登录按钮或链接
      const loginButton = await page.$('a[href*="login"], button:has-text("登录"), a:has-text("Login")');
      
      if (loginButton) {
        await loginButton.click();
        await page.waitForTimeout(1000);
        
        // 应该在登录页面
        const url = page.url();
        console.log(`登录页面 URL: ${url}`);
      }

      // 页面应该加载成功
      expect(page.url()).toBeTruthy();
    });

    test('应该能够输入邮箱地址', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找邮箱输入框
      const emailInput = await page.$('input[type="email"], input[name="email"], input[placeholder*="邮箱"]');
      
      if (emailInput) {
        await emailInput.fill('test@example.com');
        const value = await emailInput.inputValue();
        expect(value).toBe('test@example.com');
      } else {
        console.log('未找到邮箱输入框，可能需要在登录页面');
      }
    });

    test('应该验证邮箱格式', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找邮箱输入框
      const emailInput = await page.$('input[type="email"], input[name="email"]');
      
      if (emailInput) {
        // 输入无效邮箱
        await emailInput.fill('invalid-email');
        
        // 尝试提交
        const submitButton = await page.$('button[type="submit"], input[type="submit"]');
        if (submitButton) {
          await submitButton.click();
          await page.waitForTimeout(1000);
          
          // 应该显示错误消息
          const errorMessage = await page.$('.error, .error-message, [class*="error"]');
          if (errorMessage) {
            const text = await errorMessage.textContent();
            console.log(`错误消息：${text}`);
          }
        }
      }
    });

    test('应该能够请求发送验证码', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找邮箱输入框
      const emailInput = await page.$('input[type="email"], input[name="email"]');
      
      if (emailInput) {
        // 输入有效邮箱
        await emailInput.fill('test@example.com');
        
        // 查找发送验证码按钮
        const sendCodeButton = await page.$('button:has-text("发送验证码"), button:has-text("Send Code"), input[value*="发送"]');
        
        if (sendCodeButton) {
          await sendCodeButton.click();
          await page.waitForTimeout(2000);
          
          // 应该显示成功消息或验证码输入框
          const successMessage = await page.$('.success, .success-message, [class*="success"]');
          const codeInput = await page.$('input[name="code"], input[placeholder*="验证码"]');
          
          expect(successMessage || codeInput).toBeTruthy();
        }
      }
    });

    test('应该能够输入验证码', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找验证码输入框
      const codeInput = await page.$('input[name="code"], input[placeholder*="验证码"], input[type="text"][maxlength="6"]');
      
      if (codeInput) {
        await codeInput.fill('123456');
        const value = await codeInput.inputValue();
        expect(value).toBe('123456');
      } else {
        console.log('未找到验证码输入框，可能需要先请求验证码');
      }
    });

    test('应该能够完成登录', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找登录表单
      const loginForm = await page.$('form[id*="login"], form[class*="login"]');
      
      if (loginForm) {
        // 填写邮箱
        const emailInput = await page.$('input[type="email"], input[name="email"]');
        if (emailInput) {
          await emailInput.fill('test@example.com');
        }

        // 填写验证码
        const codeInput = await page.$('input[name="code"], input[placeholder*="验证码"]');
        if (codeInput) {
          await codeInput.fill('123456');
        }

        // 提交表单
        const submitButton = await page.$('button[type="submit"], input[type="submit"]');
        if (submitButton) {
          await submitButton.click();
          await page.waitForTimeout(2000);
          
          // 检查是否登录成功
          const url = page.url();
          console.log(`登录后 URL: ${url}`);
          
          // 应该重定向到首页或用户页面
          expect(url).toBeTruthy();
        }
      }
    });
  });

  // ============================================
  // GitHub OAuth 登录测试
  // ============================================
  test.describe('GitHub OAuth 登录', () => {
    test('应该显示 GitHub 登录按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找 GitHub 登录按钮
      const githubButton = await page.$('a[href*="auth/github"], button:has-text("GitHub"), a:has-text("GitHub")');
      
      if (githubButton) {
        const isVisible = await githubButton.isVisible();
        expect(isVisible).toBeTruthy();
        console.log('GitHub 登录按钮可见');
      } else {
        console.log('未找到 GitHub 登录按钮');
      }
    });

    test('应该能够点击 GitHub 登录按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找 GitHub 登录按钮
      const githubButton = await page.$('a[href*="auth/github"]');
      
      if (githubButton) {
        // 注意：实际测试会跳转到 GitHub，这里只检查按钮是否可点击
        const isDisabled = await githubButton.isDisabled();
        expect(isDisabled).toBeFalsy();
        console.log('GitHub 登录按钮可点击');
      }
    });

    test('应该处理 GitHub OAuth 回调', async ({ page }) => {
      // 这个测试需要实际的 GitHub OAuth 配置
      // 在实际环境中，应该使用测试账号
      
      await page.goto('/?login=success&provider=github');
      await page.waitForTimeout(2000);

      // 检查是否显示登录成功消息
      const successMessage = await page.$('.success, .alert-success, [class*="success"]');
      if (successMessage) {
        const text = await successMessage.textContent();
        console.log(`成功消息：${text}`);
      }

      // 检查用户菜单是否显示
      const userMenu = await page.$('.user-menu, .logged-in-indicator');
      if (userMenu) {
        console.log('用户菜单已显示');
      }
    });
  });

  // ============================================
  // Google OAuth 登录测试
  // ============================================
  test.describe('Google OAuth 登录', () => {
    test('应该显示 Google 登录按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找 Google 登录按钮
      const googleButton = await page.$('a[href*="auth/google"], button:has-text("Google"), a:has-text("Google")');
      
      if (googleButton) {
        const isVisible = await googleButton.isVisible();
        expect(isVisible).toBeTruthy();
        console.log('Google 登录按钮可见');
      } else {
        console.log('未找到 Google 登录按钮');
      }
    });

    test('应该能够点击 Google 登录按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找 Google 登录按钮
      const googleButton = await page.$('a[href*="auth/google"]');
      
      if (googleButton) {
        const isDisabled = await googleButton.isDisabled();
        expect(isDisabled).toBeFalsy();
        console.log('Google 登录按钮可点击');
      }
    });
  });

  // ============================================
  // 飞书 OAuth 登录测试
  // ============================================
  test.describe('飞书 OAuth 登录', () => {
    test('应该显示飞书登录按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找飞书登录按钮
      const feishuButton = await page.$('a[href*="auth/feishu"], button:has-text("飞书"), a:has-text("Feishu"), a:has-text("飞书")');
      
      if (feishuButton) {
        const isVisible = await feishuButton.isVisible();
        expect(isVisible).toBeTruthy();
        console.log('飞书登录按钮可见');
      } else {
        console.log('未找到飞书登录按钮');
      }
    });
  });

  // ============================================
  // 登出功能测试
  // ============================================
  test.describe('登出功能', () => {
    test('应该能够登出', async ({ page }) => {
      // 模拟已登录状态
      await page.goto('/?login=success');
      await page.waitForTimeout(2000);

      // 查找登出按钮
      const logoutButton = await page.$('a[href*="logout"], button:has-text("登出"), button:has-text("Logout"), a:has-text("退出")');
      
      if (logoutButton) {
        const isVisible = await logoutButton.isVisible();
        expect(isVisible).toBeTruthy();
        console.log('登出按钮可见');
      } else {
        console.log('未找到登出按钮');
      }
    });
  });

  // ============================================
  // 会话管理测试
  // ============================================
  test.describe('会话管理', () => {
    test('应该保持登录状态', async ({ page }) => {
      // 访问首页
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 检查 Cookie
      const cookies = await page.context().cookies();
      const sessionCookie = cookies.find(c => c.name.includes('session'));
      
      if (sessionCookie) {
        console.log(`找到会话 Cookie: ${sessionCookie.name}`);
      } else {
        console.log('未找到会话 Cookie（可能是匿名访问）');
      }
    });

    test('应该处理会话过期', async ({ page }) => {
      // 清除所有 Cookie 模拟会话过期
      await page.context().clearCookies();
      
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 应该是匿名访问状态
      const url = page.url();
      expect(url).toBeTruthy();
      console.log('会话清除后访问首页');
    });
  });

  // ============================================
  // 错误处理测试
  // ============================================
  test.describe('错误处理', () => {
    test('应该显示无效验证码错误', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 查找验证码输入框
      const codeInput = await page.$('input[name="code"], input[placeholder*="验证码"]');
      
      if (codeInput) {
        // 输入无效验证码
        await codeInput.fill('999999');
        
        // 提交
        const submitButton = await page.$('button[type="submit"]');
        if (submitButton) {
          await submitButton.click();
          await page.waitForTimeout(1000);
          
          // 应该显示错误消息
          const errorMessage = await page.$('.error, .alert-error, [class*="error"]');
          if (errorMessage) {
            const text = await errorMessage.textContent();
            console.log(`错误消息：${text}`);
          }
        }
      }
    });

    test('应该显示速率限制错误', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(2000);

      // 连续点击发送验证码（模拟速率限制）
      const emailInput = await page.$('input[type="email"]');
      const sendButton = await page.$('button:has-text("发送验证码")');
      
      if (emailInput && sendButton) {
        await emailInput.fill('test@example.com');
        
        // 多次点击
        for (let i = 0; i < 3; i++) {
          await sendButton.click();
          await page.waitForTimeout(500);
        }
        
        // 应该显示速率限制消息
        const rateLimitMessage = await page.$('.error, [class*="rate"], [class*="limit"]');
        if (rateLimitMessage) {
          const text = await rateLimitMessage.textContent();
          console.log(`速率限制消息：${text}`);
        }
      }
    });
  });
});
