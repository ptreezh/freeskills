<div class="container settings-page">
    <h1><?php echo htmlspecialchars( t('settings.title') ); ?></h1>
    
    <div class="settings-grid">
        <!-- Profile Settings -->
        <div class="settings-section">
            <h2><?php echo htmlspecialchars( t('settings.profile_settings') ); ?></h2>
            
            <!-- Avatar Section -->
            <div class="form-group avatar-section">
                <label><?php echo htmlspecialchars(t('settings.avatar')); ?></label>
                <div class="avatar-preview">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="<?php echo htmlspecialchars($user['name']); ?>">
                    <?php else: ?>
                        <div class="default-avatar"><?php echo htmlspecialchars(strtoupper(substr($user['name'], 0, 1))); ?></div>
                    <?php endif; ?>
                </div>
                <div class="avatar-actions">
                    <form action="" method="POST" enctype="multipart/form-data" class="avatar-upload-form">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                        <button type="button" class="btn btn-small" onclick="document.getElementById('avatarInput').click()">
                            <?php echo htmlspecialchars(t('settings.upload_avatar')); ?>
                        </button>
                        <span id="fileName" class="file-name"></span>
                    </form>
                    <?php if (!empty($user['avatar'])): ?>
                        <form action="" method="POST" class="avatar-remove-form">
                            <input type="hidden" name="action" value="remove_avatar">
                            <button type="submit" class="btn btn-small btn-danger"><?php echo htmlspecialchars(t('settings.remove_avatar')); ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Basic Info Form -->
            <form action="" method="POST" class="settings-form">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label for="name"><?php echo htmlspecialchars(t('settings.name')); ?> *</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required maxlength="50">
                </div>

                <div class="form-group">
                    <label for="bio"><?php echo htmlspecialchars(t('settings.bio')); ?></label>
                    <textarea id="bio" name="bio" rows="4" maxlength="500" placeholder="<?php echo htmlspecialchars(t('settings.bio_placeholder')); ?>"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    <span class="char-count"><span id="bioCharCount"><?php echo strlen($user['bio'] ?? ''); ?></span>/500</span>
                </div>

                <div class="form-group">
                    <label for="tags"><?php echo htmlspecialchars(t('settings.tags')); ?></label>
                    <input type="text" id="tags" name="tags" value="<?php echo htmlspecialchars(implode(', ', $user['tags'] ?? [])); ?>" placeholder="<?php echo htmlspecialchars(t('settings.tags_placeholder')); ?>">
                    <small class="help-text">用逗号分隔多个标签</small>
                </div>

                <!-- Social Links -->
                <h3><?php echo htmlspecialchars(t('settings.social_links')); ?></h3>

                <div class="form-group">
                    <label for="website"><?php echo htmlspecialchars(t('settings.website')); ?></label>
                    <input type="url" id="website" name="website" value="<?php echo htmlspecialchars($user['social']['website'] ?? ''); ?>" placeholder="https://example.com">
                </div>

                <div class="form-group">
                    <label for="github"><?php echo htmlspecialchars(t('settings.github')); ?></label>
                    <input type="url" id="github" name="github" value="<?php echo htmlspecialchars($user['social']['github'] ?? ''); ?>" placeholder="https://github.com/username">
                </div>

                <div class="form-group">
                    <label for="twitter"><?php echo htmlspecialchars(t('settings.twitter')); ?></label>
                    <input type="url" id="twitter" name="twitter" value="<?php echo htmlspecialchars($user['social']['twitter'] ?? ''); ?>" placeholder="https://twitter.com/username">
                </div>

                <div class="form-group">
                    <label for="linkedin"><?php echo htmlspecialchars(t('settings.linkedin')); ?></label>
                    <input type="url" id="linkedin" name="linkedin" value="<?php echo htmlspecialchars($user['social']['linkedin'] ?? ''); ?>" placeholder="https://linkedin.com/in/username">
                </div>

                <!-- Privacy Settings -->
                <h3><?php echo htmlspecialchars(t('settings.privacy')); ?></h3>

                <div class="form-group checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="show_email" <?php if (!empty($user['privacy']['show_email'])): ?>checked<?php endif; ?>>
                        <span><?php echo htmlspecialchars(t('settings.show_email')); ?></span>
                    </label>
                </div>

                <div class="form-group checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="show_profile" <?php if ($user['privacy']['show_profile'] ?? true): ?>checked<?php endif; ?>>
                        <span><?php echo htmlspecialchars(t('settings.show_profile')); ?></span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars(t('settings.save')); ?></button>
                    <a href="<?php echo htmlspecialchars(url('profile.php')); ?>" class="btn btn-secondary"><?php echo htmlspecialchars(t('skill.back_to_list')); ?></a>
                </div>
            </form>
        </div>
        
        <!-- Sidebar -->
        <aside class="settings-sidebar">
            <div class="sidebar-card">
                <h3>💡 提示</h3>
                <ul>
                    <li>头像支持 JPG、PNG、GIF 和 WebP 格式</li>
                    <li>头像文件大小不能超过 5MB</li>
                    <li>个人简介最多 500 个字符</li>
                    <li>标签用逗号分隔，例如：PHP, JavaScript, AI</li>
                    <li>社交链接需要包含完整的 URL（包含 https://）</li>
                </ul>
            </div>
            
            <div class="sidebar-card">
                <h3>📊 账户信息</h3>
                <p><strong>邮箱:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>注册时间:</strong> <?php echo htmlspecialchars($user['created_at']); ?></p>
                <p><strong>账户类型:</strong>
                    <?php if ($user['role'] == 'admin'): ?>
                        管理员
                    <?php else: ?>
                        普通用户
                    <?php endif; ?>
                </p>
                <p><strong>验证状态:</strong>
                    <?php if (!empty($user['verified'])): ?>
                        ✅ 已验证
                    <?php else: ?>
                        ⏳ 待验证
                    <?php endif; ?>
                </p>
            </div>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Character counter for bio
    const bioInput = document.getElementById('bio');
    const bioCharCount = document.getElementById('bioCharCount');
    
    if (bioInput && bioCharCount) {
        bioInput.addEventListener('input', function() {
            bioCharCount.textContent = this.value.length;
        });
    }
    
    // Avatar file input
    const avatarInput = document.getElementById('avatarInput');
    const fileNameSpan = document.getElementById('fileName');
    
    if (avatarInput && fileNameSpan) {
        avatarInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                fileNameSpan.textContent = this.files[0].name;
                // Auto-submit form
                this.closest('.avatar-upload-form').submit();
            }
        });
    }
});
</script>