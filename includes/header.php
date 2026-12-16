<?php
require_once __DIR__ . '/seo_helper.php';

// Chuyển hướng 301 từ URL chứa đuôi .php sang URL tên trang thân thiện
futa_redirect_legacy_php_url($canonicalPath ?? null);

$pageStyles = $pageStyles ?? [];
$currentLangCookie = $_COOKIE['language'] ?? 'vi';
$htmlLang = ($currentLangCookie === 'en') ? 'en' : (($currentLangCookie === 'cn') ? 'zh-CN' : 'vi');

// Thiết lập thông số SEO mặc định và theo từng trang
$defaultSeoTitle = 'FUTA Advertising - Quảng Cáo Ngoài Trời, Xe Khách, Trạm Dừng & Kỹ Thuật Số Toàn Quốc';
if (!empty($seoTitle)) {
    $computedTitle = trim((string)$seoTitle);
} elseif (!empty($pageTitle)) {
    $cleanPageTitle = html_entity_decode((string)$pageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $computedTitle = (stripos($cleanPageTitle, 'FUTA Advertising') !== false)
        ? $cleanPageTitle
        : $cleanPageTitle . ' | FUTA Advertising';
} else {
    $computedTitle = $defaultSeoTitle;
}

$defaultDescription = 'FUTA Advertising (Công ty CP Quảng cáo FUTA Phương Trang) - Đơn vị độc quyền quảng cáo trên hơn 3.000 xe khách, xe buýt, xe trung chuyển, trạm dừng và màn hình LED toàn quốc.';
$computedDescription = !empty($pageDescription)
    ? futa_clean_meta_text($pageDescription, 160)
    : $defaultDescription;

$defaultKeywords = 'FUTA Advertising, FUTA ADS, quảng cáo Phương Trang, quảng cáo trên xe khách, quảng cáo xe buýt, quảng cáo trạm dừng, màn hình LED, quảng cáo kỹ thuật số, quảng cáo ngoài trời, transit advertising';
$computedKeywords = !empty($pageKeywords) ? trim((string)$pageKeywords) : $defaultKeywords;

$computedRobots = !empty($metaRobots)
    ? trim((string)$metaRobots)
    : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

$computedCanonical = futa_detect_canonical_url($canonicalPath ?? null);
$computedOgType = !empty($ogType) ? trim((string)$ogType) : 'website';
$computedImage = futa_absolute_url(!empty($pageImage) ? $pageImage : 'assets/images/slideshow/TONG-HOP.png');
$googleSiteVerification = getenv('GOOGLE_SITE_VERIFICATION') ?: '';

$seoGraphData = futa_build_seo_graph(
    $computedTitle,
    $computedDescription,
    $computedCanonical,
    $computedImage,
    $breadcrumbs ?? [],
    $pageSchemas ?? []
);

// Hàm để thêm phiên bản vào tệp CSS/JS (cache busting)
if (!function_exists('css_version')) {
    function css_version($path) {
        $full_path = __DIR__ . '/../' . $path;
        $version = file_exists($full_path) ? filemtime($full_path) : time();
        echo $path . '?v=' . $version;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($htmlLang, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars(FUTA_BASE_PATH, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($computedTitle, ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($computedDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($computedKeywords, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="<?php echo htmlspecialchars($computedRobots, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="googlebot" content="<?php echo htmlspecialchars($computedRobots, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="author" content="FUTA Advertising - Công ty CP Quảng cáo FUTA Phương Trang Việt Nam">
    <meta name="theme-color" content="#004aad">
    <meta name="geo.region" content="VN-SG">
    <meta name="geo.placename" content="Thành phố Hồ Chí Minh">
    <meta name="geo.position" content="10.767650;106.691540">
    <meta name="ICBM" content="10.767650, 106.691540">
<?php if (!empty($googleSiteVerification)): ?>
    <meta name="google-site-verification" content="<?php echo htmlspecialchars($googleSiteVerification, ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($computedCanonical, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Open Graph / Facebook / Zalo -->
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="<?php echo htmlspecialchars($computedOgType, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:site_name" content="FUTA Advertising">
    <meta property="og:title" content="<?php echo htmlspecialchars($computedTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($computedDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($computedCanonical, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($computedImage, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image:alt" content="<?php echo htmlspecialchars($computedTitle, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($computedTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($computedDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($computedImage, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Favicon & App Icons -->
    <link rel="icon" href="assets/images/logo/futa.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/images/logo/futa.png">

    <!-- Preconnect CDN (Tối ưu Core Web Vitals) -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    <!-- Structured Data (JSON-LD Schema.org) -->
    <script type="application/ld+json">
<?php echo json_encode($seoGraphData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP); ?>
    </script>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Liên kết đến tệp CSS chung -->
    <link rel="stylesheet" href="<?php css_version('css/style.css'); ?>">
    <?php foreach ($pageStyles as $stylesheet):
      $filePath = htmlspecialchars($stylesheet, ENT_QUOTES, 'UTF-8'); ?>
      <link rel="stylesheet" href="<?php css_version($filePath); ?>">
    <?php endforeach; ?>
    <!-- Thư viện Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Script Google Translate (async để không chặn hiển thị trang) -->
    <script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
    <!-- i18n Language Script -->
    <script src="<?php css_version('js/i18n.js'); ?>"></script>
</head>
<body class="<?php echo isset($bodyClass) ? htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') : ''; ?>">

<?php
include 'includes/navbar.php';
?>
<!-- begin page content -->
