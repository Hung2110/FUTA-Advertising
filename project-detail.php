<?php 
require_once 'db.php';
require_once 'includes/seo_helper.php';
$current_lang = isset($_COOKIE['language']) ? $_COOKIE['language'] : 'vi';
// Kiểm tra xem ID có được cung cấp và hợp lệ không
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: ' . futa_url('du-an'));
    exit;
}

$project_id = intval($_GET['id']);

// Lấy thông tin dự án cụ thể từ CSDL (chỉ dự án đang xuất bản status = 'published')
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ? AND status = 'published'");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();

// Nếu không tìm thấy dự án hoặc dự án bị ẩn -> chuyển thẳng về trang tin tức & dự án luôn
if ($result->num_rows === 0) {
    $stmt->close();
    header('Location: ' . futa_url('du-an'));
    exit;
}

$project = $result->fetch_assoc();
$stmt->close();

if (!$project) {
    header('Location: ' . futa_url('du-an'));
    exit;
}

// Xử lý nội dung đa ngôn ngữ
$display_title = $project['title'] ?? '';
$display_client = $project['client'] ?? '';
$display_description = $project['description'] ?? '';

if ($current_lang === 'en' && !empty($project['title_en'])) {
    $display_title = $project['title_en'];
    $display_client = !empty($project['client_en']) ? $project['client_en'] : ($project['client'] ?? '');
    $display_description = !empty($project['description_en']) ? $project['description_en'] : ($project['description'] ?? '');
} elseif ($current_lang === 'cn' && !empty($project['title_cn'])) {
    $display_title = $project['title_cn'];
    $display_client = !empty($project['client_cn']) ? $project['client_cn'] : ($project['client'] ?? '');
    $display_description = !empty($project['description_cn']) ? $project['description_cn'] : ($project['description'] ?? '');
}

// Tách biệt ảnh đại diện: loại bỏ thẻ ảnh đại diện nếu từng bị chèn ở đầu mô tả
if (!empty($project['preview_image'])) {
    $clean_img = preg_quote(ltrim($project['preview_image'], '/'), '/');
    $display_description = preg_replace('/^\s*(?:<p[^>]*>)?\s*<img[^>]+src=["\'](?:(?:\.\.\/)+|\/)?' . $clean_img . '["\'][^>]*>\s*(?:<\/p>)?/is', '', $display_description);
}

// Lấy các dự án khác để hiển thị
$related_projects_stmt = $conn->prepare("SELECT id, title, preview_image, description FROM projects WHERE id != ? AND status = 'published' ORDER BY created_at DESC LIMIT 3");
$related_projects_stmt->bind_param("i", $project_id);
$related_projects_stmt->execute();
$related_projects_result = $related_projects_stmt->get_result();
$related_projects = [];
while($row = $related_projects_result->fetch_assoc()) {
    $related_projects[] = $row;
}
$related_projects_stmt->close();


// Thiết lập tiêu đề trang, SEO Meta và Structured Data (Article / Dự án)
require_once 'includes/seo_helper.php';
$pageTitle = $display_title;
$seoTitle = $display_title . ' | Dự Án FUTA Advertising';
$pageDescription = !empty($display_client)
    ? $display_title . ' - ' . $display_client . '. ' . $display_description
    : $display_description;
$pageKeywords = $display_title . ', dự án FUTA Advertising, quảng cáo Phương Trang, chiến dịch quảng cáo ngoài trời';
$ogType = 'article';
$canonicalPath = futa_project_url($project['id'], $display_title);
$pageImage = !empty($project['preview_image']) ? $project['preview_image'] : 'assets/images/slideshow/TONG-HOP.png';
$breadcrumbs = [
    ['name' => 'Trang Chủ', 'url' => '/'],
    ['name' => 'Dự Án', 'url' => 'du-an'],
    ['name' => $display_title, 'url' => $canonicalPath]
];
$publishedIso = !empty($project['created_at']) ? date('c', strtotime($project['created_at'])) : date('c');
$pageSchemas = [
    [
        '@type' => 'Article',
        'headline' => $display_title,
        'description' => futa_clean_meta_text($pageDescription, 160),
        'image' => [futa_absolute_url($pageImage)],
        'datePublished' => $publishedIso,
        'dateModified' => $publishedIso,
        'author' => ['@id' => FUTA_SITE_URL . '/#organization'],
        'publisher' => ['@id' => FUTA_SITE_URL . '/#organization'],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => futa_absolute_url($canonicalPath)
        ]
    ]
];
$pageStyles = ['css/project-detail.css'];
include 'includes/header.php'; 
?>

<div class="project-detail-container">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="./" data-i18n="news.breadcrumb_home">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="du-an" data-i18n="news.breadcrumb_project">Dự án</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($display_title); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- Main Content Column -->
            <div class="col-lg-8">
                <div class="main-content-wrapper">
                    <h1 class="project-title"><?php echo htmlspecialchars($display_title); ?></h1>
                    
                    <div class="project-meta">
                        <span><i class="fas fa-calendar-alt"></i> <strong data-i18n="news.post_date">Ngày:</strong> <?php echo date('d/m/Y', strtotime($project['created_at'])); ?></span>
                    </div>
                    <div class="project-content-body">
                        <?php if (!empty($display_client)): ?>
                            <p class="lead fst-italic text-muted">"<?php echo htmlspecialchars($display_client); ?>"</p>
                        <?php endif; ?>

                        <div class="project-description">
                            <?php echo $display_description; ?>
                        </div>

                        <?php if (!empty($project['preview_video'])): ?>
                            <h4 class="video-title" data-i18n="project_detail.video_title">Video dự án</h4>
                            <div class="video-wrapper">
                                <video src="<?php echo htmlspecialchars($project['preview_video']); ?>" controls playsinline preload="metadata" class="w-100 rounded"></video>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Social Share Buttons (Moved to bottom) -->
                    <div class="social-share mt-4 pt-4 border-top">
                        <a id="share-facebook" href="#" target="_blank" class="share-btn facebook"><i class="fab fa-facebook-f"></i> <span data-i18n="news.share">Chia sẻ</span></a>
                        <a id="share-zalo" href="#" target="_blank" class="share-btn zalo"><img src="https://upload.wikimedia.org/wikipedia/commons/9/91/Icon_of_Zalo.svg" alt="Zalo"> <span data-i18n="news.share">Chia sẻ</span></a>
                        <button id="copy-link" class="share-btn copy"><i class="fas fa-link"></i> <span data-i18n="news.copy">Sao chép</span></button>
                        <span id="copy-success" style="display:none; margin-left: 10px; color: #28a745; align-items: center; font-weight: 500;" data-i18n="news.copied"><i class="fas fa-check-circle me-1"></i> Đã sao chép!</span>
                    </div>
                </div>
            </div>

            <!-- Sidebar Column -->
            <div class="col-lg-4">
                <aside class="sidebar">
                    <!-- Search Widget -->
                    <div class="sidebar-widget">
                        <h3 class="widget-title" data-i18n="project_detail.search">Tìm kiếm</h3>
                        <form class="search-form" action="tin-tuc" method="GET">
                            <input type="text" name="search" data-i18n-placeholder="news.search_placeholder" placeholder="Nhập từ khóa...">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>

                    <!-- Latest Projects Widget -->
                    <?php if (!empty($related_projects)): ?>
                    <div class="sidebar-widget">
                        <h3 class="widget-title" data-i18n="project_detail.latest_projects">Dự án mới nhất</h3>
                        <ul class="latest-posts-list">
                            <?php foreach($related_projects as $related_project): ?>
                            <?php if (empty($related_project['preview_image'])) continue; // Bỏ qua nếu không có ảnh ?>
                            <li>
                                <a href="<?php echo htmlspecialchars(futa_project_url($related_project['id'], $related_project['title'])); ?>">
                                    <img src="<?php echo htmlspecialchars(!empty($related_project['preview_image']) ? $related_project['preview_image'] : 'assets/images/placeholder.png'); ?>" alt="<?php echo htmlspecialchars($related_project['title']); ?>" width="80" height="60" loading="lazy" decoding="async">
                                    <div class="latest-post-info"><span class="latest-post-title"><?php echo htmlspecialchars($related_project['title']); ?></span></div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <!-- Categories Widget -->
                    <div class="sidebar-widget">
                        <h3 class="widget-title" data-i18n="project_detail.categories">Danh mục</h3>
                        <ul class="category-list">
                            <li><a href="quang-cao-tren-xe" data-i18n="nav.ads_car">Quảng cáo trên xe</a></li>
                            <li><a href="quang-cao-tram-dung" data-i18n="nav.ads_station">Quảng cáo trạm dừng</a></li>
                            <li><a href="quang-cao-ky-thuat-so" data-i18n="nav.ads_digital">Quảng cáo kỹ thuật số</a></li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</div>

<script src="js/project-detail.js?v=<?php echo time(); ?>"></script>
<?php include 'includes/footer.php'; ?>