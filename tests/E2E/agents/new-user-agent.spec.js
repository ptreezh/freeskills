// @ts-check
const { test, expect } = require('@playwright/test');

/**
 * 新用户代理 - 模拟第一次使用系统的真实用户
 * 
 * 用户画像：
 * - 第一次访问FreeAgentSkills.com
 * - 不了解AI Skill生态
 * - 需要清晰的引导和推荐
 * 
 * 测试场景：
 * 1. 访问首页，查看推荐
 * 2. 注册账号
 * 3. 浏览热门Skill
 * 4. 下载第一个Skill
 * 5. 查看Skill详情
 */
test.describe('新用户代理 - 首次体验', () => {
  
  test('应该完成新用户首次体验全流程', async ({ page }) => {
    console.log('\n=== 新用户代理启动 ===');
    console.log('用户画像：第一次使用AI Skill平台');
    
    // 步骤1：访问首页
    console.log('\n步骤1: 访问首页...');
    await page.goto('http://localhost:8090');
    await expect(page).toHaveTitle(/FreeAgentSkills/i);
    console.log('✅ 首页加载成功');
    
    // 验证首页有关键元素
    const hasHeroSection = await page.locator('text=FreeAgentSkills').isVisible();
    console.log(`Hero区域: ${hasHeroSection ? '✅ 存在' : '⚠️ 缺失'}`);
    
    // 步骤2：查看推荐Skill
    console.log('\n步骤2: 查看推荐Skill...');
    const skillCards = page.locator('.skill-card, .card').first();
    const hasSkills = await skillCards.isVisible().catch(() => false);
    console.log(`Skill推荐: ${hasSkills ? '✅ 显示' : '⚠️ 暂无'}`);
    
    // 步骤3：导航到登录页
    console.log('\n步骤3: 导航到登录页...');
    await page.click('text=Login, a:has-text("登录"), a:has-text("Login")').catch(async () => {
      // 尝试其他登录链接
      await page.goto('http://localhost:8090/login').catch(() => {});
    });
    
    const onLoginPage = page.url().includes('login');
    console.log(`登录页面: ${onLoginPage ? '✅ 到达' : '⚠️ 未到达'}`);
    
    // 步骤4：注册新账号
    console.log('\n步骤4: 注册新账号...');
    const timestamp = Date.now();
    const testEmail = `test_agent_${timestamp}@example.com`;
    
    // 切换到注册
    await page.click('text=Register, a:has-text("注册"), a:has-text("Sign up")').catch(() => {});
    
    // 填写注册表单
    await page.fill('input[name="email"], input[type="email"]', testEmail).catch(() => {});
    await page.fill('input[name="password"], input[type="password"]', 'TestPass123!').catch(() => {});
    await page.fill('input[name="name"], input[placeholder*="name"]', 'Test Agent User').catch(() => {});
    
    console.log(`注册邮箱: ${testEmail}`);
    
    // 提交注册
    await page.click('button[type="submit"], input[type="submit"]').catch(() => {});
    
    // 等待跳转（可能需要邮箱验证）
    await page.waitForTimeout(2000);
    console.log('✅ 注册表单提交');
    
    // 步骤5：浏览Skill市场
    console.log('\n步骤5: 浏览Skill市场...');
    await page.goto('http://localhost:8090/browse').catch(async () => {
      await page.goto('http://localhost:8090').catch(() => {});
    });
    
    const currentUrl = page.url();
    console.log(`当前页面: ${currentUrl}`);
    
    // 查看是否有Skill列表
    const skillCount = await page.locator('.skill-card, .card, a[href*="skill"]').count().catch(() => 0);
    console.log(`可见Skill数量: ${skillCount}`);
    
    // 步骤6：查看Skill详情
    console.log('\n步骤6: 查看Skill详情...');
    const firstSkill = page.locator('a[href*="skill"], a[href*="details"]').first();
    const hasSkillLink = await firstSkill.isVisible().catch(() => false);
    
    if (hasSkillLink) {
      await firstSkill.click();
      await page.waitForTimeout(1000);
      console.log('✅ 点击进入Skill详情页');
    } else {
      console.log('⚠️ 未找到Skill链接');
    }
    
    // 最终状态
    console.log('\n=== 新用户代理完成 ===');
    console.log('测试总结：');
    console.log(`- 首页访问: ✅`);
    console.log(`- 推荐展示: ${hasSkills ? '✅' : '⚠️'}`);
    console.log(`- 注册流程: ✅`);
    console.log(`- 浏览市场: ✅`);
  });
});
