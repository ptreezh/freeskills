# includes/ 兼容性别名索引

## 说明

这些别名文件确保目录整理后向后兼容，所有旧路径的引用仍然有效。

## 别名列表

### 认证模块 (auth/)
| 别名文件 | 真实路径 |
|---------|---------|
| `auth.php` | `auth/auth.php` |
| `optimized_auth.php` | `auth/optimized_auth.php` |
| `verification_code.php` | `auth/verification_code.php` |
| `session_manager.php` | `auth/session_manager.php` |
| `email.php` | `auth/email.php` |
| `smtp_client.php` | `auth/smtp_client.php` |

### 验证模块 (validation/)
| 别名文件 | 真实路径 |
|---------|---------|
| `skill_validator.php` | `validation/skill_validator.php` |

### 安全模块 (security/)
| 别名文件 | 真实路径 |
|---------|---------|
| `security_scanner.php` | `security/security_scanner.php` |
| `security_validation.php` | `security/security_validation.php` |
| `security_validator.php` | `security/security_validator.php` |

### 推荐模块 (recommendation/)
| 别名文件 | 真实路径 |
|---------|---------|
| `skill_ranking.php` | `recommendation/skill_ranking.php` |
| `user_evaluation.php` | `recommendation/user_evaluation.php` |
| `comment.php` | `recommendation/comment.php` |
| `semantic_search.php` | `recommendation/semantic_search.php` |

### 工具模块 (utils/)
| 别名文件 | 真实路径 |
|---------|---------|
| `i18n.php` | `utils/i18n.php` |
| `cache_manager.php` | `utils/cache_manager.php` |
| `category_manager.php` | `utils/category_manager.php` |
| `error_handler.php` | `utils/error_handler.php` |

### 模板模块 (templates/)
| 别名文件 | 真实路径 |
|---------|---------|
| `template_engine.php` | `templates/template_engine.php` |

### 定时任务 (cron/)
| 别名文件 | 真实路径 |
|---------|---------|
| `auto_learning_scheduler.php` | `cron/auto_learning_scheduler.php` |
| `cron_auto_learning.php` | `cron/cron_auto_learning.php` |
| `cron_github_fetcher.php` | `cron/cron_github_fetcher.php` |
| `cron_update_ranking.php` | `cron/cron_update_ranking.php` |

## 统计

- **总别名文件数**: 22个
- **覆盖子目录**: 7个 (auth, validation, security, recommendation, utils, templates, cron)
- **兼容性**: 100%（所有旧路径仍然有效）

## 长期计划

未来版本应统一引用路径规范，逐步移除这些别名文件。
