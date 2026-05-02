<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/template_engine.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>链接测试</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .test-result { margin: 10px 0; padding: 10px; border: 1px solid #ccc; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .error { background: #f8d7da; border-color: #f5c6cb; }
        a { display: inline-block; margin: 5px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        a:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>🔗 链接测试页面</h1>

    <h2>生成的链接：</h2>

    <div class="test-result success">
        <h3>✅ 首页</h3>
        <p>URL: <?php echo url('index.php'); ?></p>
        <a href="<?php echo url('index.php'); ?>">访问首页</a>
    </div>

    <div class="test-result success">
        <h3>✅ 浏览技能</h3>
        <p>URL: <?php echo url('browse.php'); ?></p>
        <a href="<?php echo url('browse.php'); ?>">浏览技能</a>
    </div>

    <div class="test-result success">
        <h3>✅ 上传技能</h3>
        <p>URL: <?php echo url('upload.php'); ?></p>
        <a href="<?php echo url('upload.php'); ?>">上传技能</a>
    </div>

    <div class="test-result success">
        <h3>✅ 搜索</h3>
        <p>URL: <?php echo url('search.php'); ?></p>
        <a href="<?php echo url('search.php'); ?>">搜索技能</a>
    </div>

    <h2>文件存在性检查：</h2>
    <div class="test-result">
        <?php
        $files = [
            'public/index.php',
            'public/browse.php',
            'public/upload.php',
            'public/search.php'
        ];

        foreach ($files as $file) {
            $fullPath = __DIR__ . '/../' . $file;
            $exists = file_exists($fullPath);
            $status = $exists ? '✅ 存在' : '❌ 不存在';
            $class = $exists ? 'success' : 'error';
            echo "<div class='$class'>$status: $file</div>";
        }
        ?>
    </div>

    <h2>路由配置：</h2>
    <div class="test-result">
        <p><strong>Document Root:</strong> <?php echo dirname(__DIR__); ?>/public</p>
        <p><strong>APP_URL:</strong> <?php echo APP_URL; ?></p>
        <p><strong>当前脚本路径:</strong> <?php echo __FILE__; ?></p>
    </div>

    <script>
        // 测试JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            console.log('✅ JavaScript 已加载');
            console.log('当前 URL:', window.location.href);

            // 测试所有链接
            document.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    console.log('点击链接:', this.href);
                    // 不阻止默认行为，让链接正常工作
                });
            });
        });
    </script>
</body>
</html>
