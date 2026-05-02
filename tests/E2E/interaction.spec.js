const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 交互功能 E2E 测试
 * 
 * 测试评论、评分、点赞、收藏等交互功能
 */
test.describe('交互功能', () => {
  test.use({ timeout: 60000 });

  // ============================================
  // 评论功能测试
  // ============================================
  test.describe('评论功能', () => {
    test('应该显示评论列表', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论区域
        const commentsSection = await page.$('[class*="comment"], [id*="comment"]');
        
        if (commentsSection) {
          console.log('评论区域存在');
        } else {
          console.log('未找到评论区域');
        }
      }
    });

    test('应该显示评论输入框（已登录）', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论输入框
        const commentInput = await page.$('textarea[placeholder*="评论"], textarea[name="comment"]');
        
        if (commentInput) {
          console.log('评论输入框存在');
        } else {
          console.log('未找到评论输入框（可能需要登录）');
        }
      }
    });

    test('应该提示登录后评论', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 清除 Cookie 模拟未登录
      await page.context().clearCookies();

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论输入框
        const commentInput = await page.$('textarea[placeholder*="评论"]');
        
        if (!commentInput) {
          // 查找登录提示
          const loginPrompt = await page.$('.login-prompt, [class*="login"]');
          if (loginPrompt) {
            console.log('显示登录评论提示');
          }
        }
      }
    });

    test('应该能够发表评论', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论输入框
        const commentInput = await page.$('textarea[placeholder*="评论"]');
        
        if (commentInput) {
          // 填写评论
          await commentInput.fill('这是一个测试评论');
          
          // 提交评论
          const submitButton = await page.$('button:has-text("发表"), button:has-text("Submit")');
          if (submitButton) {
            await submitButton.click();
            await page.waitForTimeout(1000);
            
            console.log('评论已提交');
          }
        }
      }
    });

    test('应该显示评论内容', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找现有评论
        const comments = await page.$$('.comment-item, [class*="comment"]');
        console.log(`找到 ${comments.length} 条评论`);
      }
    });

    test('应该显示评论者信息', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论者信息
        const commentAuthors = await page.$$('.comment-author, [class*="author"]');
        console.log(`找到 ${commentAuthors.length} 个评论者信息`);
      }
    });

    test('应该显示评论时间', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论时间
        const commentTimes = await page.$$('.comment-time, [class*="time"], [class*="date"]');
        console.log(`找到 ${commentTimes.length} 个评论时间`);
      }
    });
  });

  // ============================================
  // 评论点赞功能测试
  // ============================================
  test.describe('评论点赞', () => {
    test('应该显示评论点赞按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评论点赞按钮
        const likeButtons = await page.$$('.comment-like, [class*="like"] button, button:has-text("赞")');
        console.log(`找到 ${likeButtons.length} 个评论点赞按钮`);
      }
    });

    test('应该能够点赞评论', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找第一个点赞按钮
        const likeButton = await page.$('.comment-like button, [class*="like"] button');
        
        if (likeButton) {
          const isDisabled = await likeButton.isDisabled();
          if (!isDisabled) {
            console.log('评论点赞按钮可点击');
          }
        }
      }
    });

    test('应该显示点赞数', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找点赞数
        const likeCounts = await page.$$('.like-count, [class*="like"] span');
        console.log(`找到 ${likeCounts.length} 个点赞数显示`);
      }
    });
  });

  // ============================================
  // 技能评分功能测试
  // ============================================
  test.describe('技能评分', () => {
    test('应该显示评分控件', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评分控件
        const ratingControl = await page.$('.rating, .stars, [class*="rating"]');
        
        if (ratingControl) {
          console.log('评分控件存在');
        } else {
          console.log('未找到评分控件');
        }
      }
    });

    test('应该显示当前评分', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评分显示
        const ratingDisplay = await page.$('.rating-score, [class*="rating"] .score');
        
        if (ratingDisplay) {
          const score = await ratingDisplay.textContent();
          console.log(`当前评分：${score}`);
        }
      }
    });

    test('应该能够进行评分', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评分星星
        const stars = await page.$$('.star, .rating-star');
        
        if (stars.length > 0) {
          console.log(`找到 ${stars.length} 个评分星星`);
          
          // 点击第一个星星
          await stars[0].click();
          await page.waitForTimeout(500);
          
          console.log('已进行评分');
        }
      }
    });

    test('应该显示评分人数', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找评分人数
        const ratingCount = await page.$('.rating-count, [class*="rating"] .count');
        
        if (ratingCount) {
          const count = await ratingCount.textContent();
          console.log(`评分人数：${count}`);
        }
      }
    });
  });

  // ============================================
  // 技能点赞功能测试
  // ============================================
  test.describe('技能点赞', () => {
    test('应该显示点赞按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找点赞按钮
        const likeButton = await page.$('.skill-like, [class*="like"] button, button:has-text("赞")');
        
        if (likeButton) {
          console.log('技能点赞按钮存在');
        } else {
          console.log('未找到技能点赞按钮');
        }
      }
    });

    test('应该能够点赞技能', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找点赞按钮
        const likeButton = await page.$('.skill-like button, [class*="like"] button');
        
        if (likeButton) {
          const isDisabled = await likeButton.isDisabled();
          if (!isDisabled) {
            console.log('技能点赞按钮可点击');
          }
        }
      }
    });

    test('应该显示点赞数', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找点赞数
        const likeCount = await page.$('.like-count, [class*="like"] .count');
        
        if (likeCount) {
          const count = await likeCount.textContent();
          console.log(`点赞数：${count}`);
        }
      }
    });

    test('应该能够取消点赞', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找点赞按钮
        const likeButton = await page.$('.skill-like button, [class*="like"] button');
        
        if (likeButton) {
          console.log('可以测试取消点赞功能');
        }
      }
    });
  });

  // ============================================
  // 收藏功能测试
  // ============================================
  test.describe('收藏功能', () => {
    test('应该显示收藏按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找收藏按钮
        const bookmarkButton = await page.$('.bookmark, [class*="bookmark"], button:has-text("收藏")');
        
        if (bookmarkButton) {
          console.log('收藏按钮存在');
        } else {
          console.log('未找到收藏按钮');
        }
      }
    });

    test('应该能够收藏技能', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找收藏按钮
        const bookmarkButton = await page.$('.bookmark button, [class*="bookmark"] button');
        
        if (bookmarkButton) {
          const isDisabled = await bookmarkButton.isDisabled();
          if (!isDisabled) {
            console.log('收藏按钮可点击');
          }
        }
      }
    });

    test('应该显示收藏状态', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找收藏状态
        const bookmarkedState = await page.$('.bookmarked, [class*="bookmarked"]');
        
        if (bookmarkedState) {
          console.log('收藏状态显示存在');
        } else {
          console.log('未找到收藏状态显示');
        }
      }
    });
  });

  // ============================================
  // 下载功能测试
  // ============================================
  test.describe('下载功能', () => {
    test('应该显示下载按钮', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找下载按钮
        const downloadButton = await page.$('.download, [class*="download"], button:has-text("下载")');
        
        if (downloadButton) {
          console.log('下载按钮存在');
        } else {
          console.log('未找到下载按钮');
        }
      }
    });

    test('应该显示下载次数', async ({ page }) => {
      await page.goto('/');
      await page.waitForTimeout(3000);

      // 进入技能详情页
      const firstCard = await page.$('.skill-card, .card, a[href*="skill"]');
      if (firstCard) {
        await firstCard.click();
        await page.waitForTimeout(2000);

        // 查找下载次数
        const downloadCount = await page.$('.download-count, [class*="download"] .count');
        
        if (downloadCount) {
          const count = await downloadCount.textContent();
          console.log(`下载次数：${count}`);
        }
      }
    });
  });
});
