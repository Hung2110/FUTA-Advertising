<?php 
require_once 'db.php';
require_once 'includes/seo_helper.php';
$current_lang = isset($_COOKIE['language']) ? $_COOKIE['language'] : 'vi';
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : 0;

// Nếu không có slug hoặc id, chuyển thẳng về trang tin tức & dự án
if (empty($slug) && $id <= 0) {
    header('Location: ' . futa_url('tin-tuc'));
    exit;
}

// Lấy thông tin bài viết từ CSDL (chỉ bài viết đang xuất bản status = 'published')
if (!empty($slug)) {
    $stmt = $conn->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published'");
    $stmt->bind_param("s", $slug);
} else {
    $stmt = $conn->prepare("SELECT * FROM posts WHERE id = ? AND status = 'published'");
    $stmt->bind_param("i", $id);
}
$stmt->execute();
$result = $stmt->get_result();

// Nếu không tìm thấy bài viết hoặc bài viết bị ẩn -> chuyển thẳng về trang tin tức & dự án luôn
if ($result->num_rows === 0) {
    $stmt->close();
    header('Location: ' . futa_url('tin-tuc'));
    exit;
}

$post = $result->fetch_assoc();
$stmt->close();

if (!$post) {
    header('Location: ' . futa_url('tin-tuc'));
    exit;
}

// Xử lý nội dung đa ngôn ngữ
$display_title = $post['title'] ?? '';
$display_excerpt = $post['excerpt'] ?? '';
$display_content = $post['content'] ?? '';

if ($current_lang === 'en' && !empty($post['title_en'])) {
    $display_title = $post['title_en'];
    $display_excerpt = !empty($post['excerpt_en']) ? $post['excerpt_en'] : ($post['excerpt'] ?? '');
    $display_content = !empty($post['content_en']) ? $post['content_en'] : ($post['content'] ?? '');
} elseif ($current_lang === 'cn' && !empty($post['title_cn'])) {
    $display_title = $post['title_cn'];
    $display_excerpt = !empty($post['excerpt_cn']) ? $post['excerpt_cn'] : ($post['excerpt'] ?? '');
    $display_content = !empty($post['content_cn']) ? $post['content_cn'] : ($post['content'] ?? '');
}

// Tách biệt ảnh đại diện: loại bỏ thẻ ảnh đại diện nếu từng bị chèn ở đầu nội dung
if (!empty($post['image'])) {
    $clean_img = preg_quote(ltrim($post['image'], '/'), '/');
    $display_content = preg_replace('/^\s*(?:<p[^>]*>)?\s*<img[^>]+src=["\'](?:(?:\.\.\/)+|\/)?' . $clean_img . '["\'][^>]*>\s*(?:<\/p>)?/is', '', $display_content);
}

// Lấy các bài viết mới nhất cho Sidebar (trừ bài hiện tại)
$recent_posts_stmt = $conn->prepare("SELECT id, title, slug, image, created_at FROM posts WHERE slug != ? AND status = 'published' ORDER BY created_at DESC LIMIT 5");
$recent_posts_stmt->bind_param("s", $slug);
$recent_posts_stmt->execute();
$recent_posts_result = $recent_posts_stmt->get_result();
$recent_posts = [];
while($row = $recent_posts_result->fetch_assoc()) {
    $recent_posts[] = $row;
}
$recent_posts_stmt->close();

// Thiết lập tiêu đề trang, SEO Meta và Structured Data (NewsArticle)
require_once 'includes/seo_helper.php';
$pageTitle = $display_title;
$seoTitle = $display_title . ' | Tin Tức FUTA Advertising';
$pageDescription = !empty($display_excerpt) ? $display_excerpt : $display_content;
$pageKeywords = $display_title . ', tin tức FUTA Advertising, quảng cáo Phương Trang, quảng cáo ngoài trời';
$ogType = 'article';
$canonicalPath = futa_post_url($post['slug']);
$pageImage = !empty($post['image']) ? $post['image'] : 'assets/images/slideshow/TONG-HOP.png';
$breadcrumbs = [
    ['name' => 'Trang Chủ', 'url' => '/'],
    ['name' => 'Tin Tức', 'url' => 'tin-tuc'],
    ['name' => $display_title, 'url' => $canonicalPath]
];
$publishedIso = !empty($post['created_at']) ? date('c', strtotime($post['created_at'])) : date('c');
$pageSchemas = [
    [
        '@type' => 'NewsArticle',
        'headline' => $display_title,
        'description' => futa_clean_meta_text($pageDescription, 160),
        'image' => [futa_absolute_url($pageImage)],
        'datePublished' => $publishedIso,
        'dateModified' => $publishedIso,
        'author' => [
            '@type' => 'Organization',
            'name' => !empty($post['author']) ? $post['author'] : 'FUTA Advertising'
        ],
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

<!-- Sử dụng class project-detail-container để kế thừa CSS của trang dự án -->
<div class="project-detail-container">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="./" data-i18n="news.breadcrumb_home">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="tin-tuc" data-i18n="news.breadcrumb_news">Tin Tức</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($display_title); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- Main Content Column -->
            <div class="col-lg-8">
                <div class="main-content-wrapper">
                    <h1 class="project-title"><?php echo htmlspecialchars($display_title); ?></h1>
                    
                    <div class="project-meta">
                        <!-- Ẩn phần Khách hàng vì đây là Tin Tức, chỉ hiện ngày tháng -->
                        <span><i class="fas fa-calendar-alt"></i> <strong data-i18n="news.post_date">Ngày đăng:</strong> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?></span>
                        <?php if(!empty($post['author'])): ?>
                            <span class="ms-3"><i class="fas fa-user"></i> <strong data-i18n="news.author">Tác giả:</strong> 
                                <span><?php echo htmlspecialchars($post['author']); ?></span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="project-content-body">
                        <div class="project-description">
                            <?php echo $display_content; ?>
                        </div>
                    </div>

                    <!-- Social Share Buttons (Moved to bottom) -->
                    <div class="social-share mt-4 pt-4 border-top">
                        <a id="share-facebook" href="#" target="_blank" class="share-btn facebook"><i class="fab fa-facebook-f"></i> <span data-i18n="news.share">Chia sẻ</span></a>
                        <a id="share-zalo" href="#" target="_blank" class="share-btn zalo"><img src="https://upload.wikimedia.org/wikipedia/commons/9/91/Icon_of_Zalo.svg" alt="Zalo" loading="lazy" decoding="async"> <span data-i18n="news.share">Chia sẻ</span></a>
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
                        <h3 class="widget-title" data-i18n="news.search">Tìm kiếm</h3>
                        <form class="search-form" action="tin-tuc" method="GET">
                            <input type="text" name="search" data-i18n-placeholder="news.search_placeholder" placeholder="Nhập từ khóa...">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>

                    <!-- Latest Posts Widget -->
                    <?php if (!empty($recent_posts)): ?>
                    <div class="sidebar-widget">
                        <h3 class="widget-title" data-i18n="news.latest_posts">Bài viết mới nhất</h3>
                        <ul class="latest-posts-list">
                            <?php foreach($recent_posts as $item): ?>
                            <?php if (empty($item['image'])) continue; // Bỏ qua nếu không có ảnh ?>
                            <li>
                                <a href="<?php echo htmlspecialchars(futa_post_url($item['slug'])); ?>">
                                    <img src="<?php echo htmlspecialchars(!empty($item['image']) ? $item['image'] : 'assets/images/placeholder.png'); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" width="100" height="75" loading="lazy" decoding="async">
                                    <div class="latest-post-info">
                                        <span class="latest-post-title"
                                            data-i18n-key="post_title_<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['title']); ?></span>
                                        <span class="latest-post-date"><i class="far fa-clock"></i> <?php echo date('d/m/Y', strtotime($item['created_at'])); ?></span>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                </aside>
            </div>
        </div>
    </div>
</div>

<!-- Tái sử dụng JS của project detail cho chức năng share -->
<script src="js/blog-single.js?v=<?php echo time(); ?>"></script>
<?php include 'includes/footer.php'; ?>