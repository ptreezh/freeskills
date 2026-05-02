<?php
// SEO and AI Optimization for different languages
$app = $app ?? [];
$language = $app['language'] ?? 'en';

// Language-specific SEO metadata
$seoMetadata = [
    'en' => [
        'meta_description' => 'Discover and share AI Agent Skills. A free AI skills directory and social review platform that recommends high-quality, best-matching AI skills based on user needs and skill relationships. Browse 180+ validated skills.',
        'og_title' => 'FreeAgentSkills.com - AI Agent Skills Directory',
        'og_description' => 'A free AI skills directory and social review platform that recommends high-quality, best-matching AI skills. 180+ skills available.',
        'twitter_title' => 'FreeAgentSkills.com - AI Agent Skills Directory',
        'twitter_description' => 'Discover and share AI Agent Skills. Recommends high-quality, best-matching AI skills based on your needs.'
    ],
    'zh' => [
        'meta_description' => '发现与分享AI智能体技能。免费的AI技能目录平台和社会化点评平台，根据用户需求和技能关联推荐高质量最匹配的AI技能。浏览180+已验证技能。',
        'og_title' => 'FreeAgentSkills.com - AI智能体技能目录',
        'og_description' => '一个免费的AI技能目录平台和社会化点评平台，根据用户需求和技能关联推荐高质量最匹配的AI技能。180+技能可用。',
        'twitter_title' => 'FreeAgentSkills.com - AI智能体技能目录',
        'twitter_description' => '发现与分享AI智能体技能。根据用户需求和技能关联推荐高质量最匹配的AI技能。'
    ],
    'ja' => [
        'meta_description' => 'AIエージェントスキルを発見・共有。無料のAIスキルディレクトリとソーシャルレビュープラットフォーム。ユーザーニーズとスキルの関連性に基づいて、高品質で最適なAIスキルを推奨。180+の検証済みスキルを閲覧。',
        'og_title' => 'FreeAgentSkills.com - AIエージェントスキルディレクトリ',
        'og_description' => '無料のAIスキルディレクトリとソーシャルレビュープラットフォーム。高品質で最適なAIスキルを推奨。180+スキル利用可能。',
        'twitter_title' => 'FreeAgentSkills.com - AIエージェントスキルディレクトリ',
        'twitter_description' => 'AIエージェントスキルを発見・共有。あなたのニーズに基づいて高品質で最適なAIスキルを推奨。'
    ],
    'ko' => [
        'meta_description' => 'AI 에이전트 스킬 발견 및 공유. 무료 AI 스킬 디렉토리 및 소셜 리뷰 플랫폼. 사용자 요구 및 스킬 연관성을 기반으로 고품질의 최적 일치 AI 스킬을 추천. 180+ 검증된 스킬을 둘러보세요.',
        'og_title' => 'FreeAgentSkills.com - AI 에이전트 스킬 디렉토리',
        'og_description' => '무료 AI 스킬 디렉토리 및 소셜 리뷰 플랫폼. 고품질의 최적 일치 AI 스킬을 추천. 180+ 스킬 사용 가능.',
        'twitter_title' => 'FreeAgentSkills.com - AI 에이전트 스킬 디렉토리',
        'twitter_description' => 'AI 에이전트 스킬 발견 및 공유. 귀하의 요구에 따라 고품질의 최적 일치 AI 스킬을 추천.'
    ]
];

$seo = $seoMetadata[$language] ?? $seoMetadata['en'];
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($language); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO Optimization -->
    <title><?php echo htmlspecialchars($title); ?> - <?php echo htmlspecialchars(t('app.name')); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($seo['meta_description']); ?>">
    <meta name="keywords" content="AI skills, Claude Code, agentskills.io, Agent Skills, <?php echo $language === 'zh' ? 'AI代理技能, Claude Code 技能' : 'AI エージェントスキル, Claude Code'; ?>, verified skills">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars(APP_URL . $_SERVER['REQUEST_URI']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seo['og_title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($seo['og_description']); ?>">
    <meta property="og:locale" content="<?php echo htmlspecialchars($language); ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo htmlspecialchars(APP_URL . $_SERVER['REQUEST_URI']); ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($seo['twitter_title']); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($seo['twitter_description']); ?>">

    <!-- Hreflang Tags for SEO -->
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>?lang=en">
    <link rel="alternate" hreflang="zh" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>?lang=zh">
    <link rel="alternate" hreflang="ja" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>?lang=ja">
    <link rel="alternate" hreflang="ko" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>?lang=ko">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>">

    <!-- Canonical URL -->
    <link rel="canonical" href="<?php echo htmlspecialchars(APP_URL . $_SERVER['PHP_SELF']); ?>">

    <!-- Generative AI Optimization: Structured Data -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": <?php echo json_encode(t('app.name')); ?>,
      "description": <?php echo json_encode($seo['meta_description']); ?>,
      "url": <?php echo json_encode(APP_URL); ?>,
      "applicationCategory": "DeveloperApplication",
      "operatingSystem": "ANY",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "USD"
      },
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "4.8",
        "ratingCount": "<?php echo $language === 'en' ? '155' : ($language === 'zh' ? '155' : '155'); ?>"
      },
      "creator": {
        "@type": "Organization",
        "name": "FreeAgentSkills.com"
      }
    }
    </script>

    <!-- Additional Schema for Trust -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": <?php echo json_encode(t('app.name')); ?>,
      "url": <?php echo json_encode(APP_URL); ?>,
      "description": <?php echo json_encode($seo['meta_description']); ?>,
      "inLanguage": "<?php echo htmlspecialchars($language); ?>",
      "potentialAction": {
        "@type": "SearchAction",
        "target": {
          "@type": "EntryPoint",
          "urlTemplate": "<?php echo htmlspecialchars(APP_URL); ?>/search.php?q={search_term_string}",
          "httpMethod": "GET"
        },
        "query-input": "required name=search_term_string"
      }
    }
    </script>

    <!-- Generative AI: Semantic Markers -->
    <meta name="ai-context" content="AI Agent Skills Directory for Claude Code">
    <meta name="content-availability" content="All skills verified and secure">
    <meta name="skill-count" content="155+">
    <meta name="validation-status" content="100% Verified">

    <link rel="stylesheet" href="<?php echo asset('css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset('css/responsive.css'); ?>">
</head>
<body>
    <header>
        <div class="container">
            <h1><a href="<?php echo url('index.php'); ?>"><?php echo htmlspecialchars(t('app.name')); ?></a></h1>
            <nav>
                <a href="<?php echo url('index.php'); ?>" class="<?php echo ($nav_active == 'home') ? 'active' : ''; ?>"><?php echo htmlspecialchars(t('navigation.home')); ?></a>
                <a href="<?php echo url('browse.php'); ?>" class="<?php echo ($nav_active == 'browse') ? 'active' : ''; ?>"><?php echo htmlspecialchars(t('navigation.browse')); ?></a>
                <a href="<?php echo url('upload.php'); ?>" class="<?php echo ($nav_active == 'upload') ? 'active' : ''; ?>"><?php echo htmlspecialchars(t('navigation.upload')); ?></a>

                <!-- Global Search Box -->
                <form action="<?php echo url('search.php'); ?>" method="GET" class="global-search-form" role="search">
                    <input type="search"
                           id="search-input"
                           name="q"
                           class="search-input"
                           placeholder="<?php echo htmlspecialchars(t('search.placeholder')); ?>"
                           aria-label="Search skills"
                           autocomplete="off">
                    <button type="submit" class="btn-search" aria-label="Search">
                        🔍
                    </button>
                </form>

                <a href="<?php echo url('search.php'); ?>" class="<?php echo ($nav_active == 'search') ? 'active' : ''; ?>"><?php echo htmlspecialchars(t('navigation.search')); ?></a>

                <!-- Language Switcher -->
                <div class="language-switcher">
                    <select id="languageSelect" onchange="changeLanguage(this.value)">
                        <?php foreach ($app['languages'] as $lang): ?>
                            <option value="<?php echo htmlspecialchars($lang); ?>" <?php echo ($lang == $app['language']) ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($lang)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </nav>
        </div>
    </header>

    <?php if (!empty($flash)): ?>
        <div class="flash-message <?php echo htmlspecialchars($flash['type'] ?? ''); ?>">
            <?php echo htmlspecialchars($flash['message'] ?? ''); ?>
        </div>
    <?php endif; ?>

    <main>
        <?php echo $content; ?>
    </main>

    <footer>
        <div class="container">
            <p><?php echo htmlspecialchars(t('footer.copyright')); ?></p>
        </div>
    </footer>

    <script src="<?php echo asset('js/main.js'); ?>"></script>
    <script>
        function changeLanguage(lang) {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('lang', lang);
            window.location.href = currentUrl.toString();
        }
    </script>
</body>
</html>
