<?php
// Chỉ bật hiển thị lỗi khi chạy trên môi trường local để tránh lộ lỗi trên production
if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

$pageTitle = 'Trang Chủ';
$seoTitle = 'FUTA Advertising - Quảng Cáo Ngoài Trời, Xe Khách, Trạm Dừng & Kỹ Thuật Số Toàn Quốc';
$pageDescription = 'FUTA Advertising (Công ty CP Quảng cáo FUTA Phương Trang) - Đơn vị độc quyền quảng cáo trên hơn 3.000 xe khách, xe buýt, trạm dừng chân và màn hình LED phủ sóng toàn quốc.';
$pageKeywords = 'FUTA Advertising, FUTA ADS, quảng cáo Phương Trang, quảng cáo trên xe khách, quảng cáo xe buýt, quảng cáo trạm dừng, màn hình LED, quảng cáo kỹ thuật số, quảng cáo ngoài trời toàn quốc';
$canonicalPath = '/';
$pageImage = 'assets/images/slideshow/TONG-HOP.png';
$pageStyles = ['css/home.css'];
require_once 'db.php'; // Đảm bảo đã kết nối CSDL
include 'includes/header.php';

// Lấy cả bài viết và dự án mới nhất cho carousel tin tức & sự kiện
$query_string = "
    (SELECT 
        'post' as item_type, 
        id, 
        title COLLATE utf8mb4_unicode_ci AS title, 
        slug COLLATE utf8mb4_unicode_ci AS slug, 
        image COLLATE utf8mb4_unicode_ci AS image, 
        excerpt COLLATE utf8mb4_unicode_ci AS excerpt, 
        created_at 
     FROM posts 
     WHERE status = 'published')
    UNION ALL
    (SELECT 
        'project' as item_type, 
        id, 
        title COLLATE utf8mb4_unicode_ci AS title, 
        CAST(id AS CHAR) COLLATE utf8mb4_unicode_ci as slug, 
        preview_image COLLATE utf8mb4_unicode_ci as image, 
        client COLLATE utf8mb4_unicode_ci as excerpt, 
        created_at 
     FROM projects 
     WHERE status = 'published')
    ORDER BY created_at DESC 
    LIMIT 6
";
$latest_items_query = $conn->query($query_string);
$latest_items = [];
if ($latest_items_query) {
    while($row = $latest_items_query->fetch_assoc()) {
        // Lấy đoạn trích và rút gọn nếu cần để đảm bảo giao diện nhất quán
        // Dùng strip_tags để loại bỏ HTML có thể có trong 'description' của dự án
        $plain_text = trim(strip_tags($row['excerpt'] ?? ''));
        
        // Rút gọn văn bản nếu nó quá dài
        if (mb_strlen($plain_text) > 120) {
            $row['excerpt'] = mb_substr($plain_text, 0, 120) . '...';
        } else {
            $row['excerpt'] = $plain_text;
        }

        // Đảm bảo hình ảnh rỗng sẽ hiển thị ảnh placeholder
        if (empty($row['image'])) {
            $row['image'] = null;
        }

        $latest_items[] = $row; 
    }
}

// Lấy các slide carousel từ database
$carousel_slides_query = $conn->query("SELECT * FROM carousel_slides WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC");
$carousel_slides = [];
if ($carousel_slides_query) {
    while($row = $carousel_slides_query->fetch_assoc()) {
        $carousel_slides[] = $row;
    }
}

// Cấu hình danh mục dịch vụ kết nối với slide carousel từ thứ tự 1 trở đi
$services_catalog = [
    'car' => [
        'id' => 2,
        'link' => 'quang-cao-tren-xe',
        'title' => 'QUẢNG CÁO TRÊN XE',
        'i18n' => 'home.service1',
        'default_image' => 'assets/images/slideshow/QC_XE.jpg',
        'keywords' => ['qc_xe', 'xe', 'car'],
        'default_order' => 1
    ],
    'station' => [
        'id' => 3,
        'link' => 'quang-cao-tram-dung',
        'title' => 'QUẢNG CÁO TRẠM DỪNG',
        'i18n' => 'home.service2',
        'default_image' => 'assets/images/slideshow/QC-TD.jpg',
        'keywords' => ['qc-td', 'qc_td', 'tram', 'station'],
        'default_order' => 2
    ],
    'digital' => [
        'id' => 4,
        'link' => 'quang-cao-ky-thuat-so',
        'title' => 'QUẢNG CÁO KỸ THUẬT SỐ',
        'i18n' => 'home.service3',
        'default_image' => 'assets/images/slideshow/QC-KTS.jpg',
        'keywords' => ['qc-kts', 'qc_kts', 'kts', 'digital', 'ky-thuat-so'],
        'default_order' => 3
    ]
];

// Lọc các slide dịch vụ bắt đầu từ thứ tự 1 (bỏ qua slide tổng hợp sort_order = 0 hoặc slide đầu tiên nếu có)
$active_service_slides = [];
if (!empty($carousel_slides)) {
    foreach ($carousel_slides as $idx => $slide) {
        $order = (int)($slide['sort_order'] ?? 0);
        if ($order >= 1 || $idx >= 1) {
            $active_service_slides[] = $slide;
        }
    }
}

// Xây dựng danh sách dịch vụ cho products-grid đồng bộ với carousel slides và số thứ tự
$grid_services = [];
$assigned_keys = [];

foreach ($active_service_slides as $slide) {
    $matched_key = null;
    $slide_id = (int)($slide['id'] ?? 0);
    $slide_path = strtolower($slide['image_path'] ?? '');

    // 1. Khớp theo ID slide trong CSDL (id=2: Xe, id=3: Trạm dừng, id=4: Kỹ thuật số)
    foreach ($services_catalog as $key => $cat) {
        if (!in_array($key, $assigned_keys) && isset($cat['id']) && $cat['id'] === $slide_id) {
            $matched_key = $key;
            break;
        }
    }

    // 2. Khớp theo từ khóa tên file ảnh nếu chưa khớp
    if (!$matched_key) {
        foreach ($services_catalog as $key => $cat) {
            if (!in_array($key, $assigned_keys)) {
                foreach ($cat['keywords'] as $kw) {
                    if (strpos($slide_path, $kw) !== false) {
                        $matched_key = $key;
                        break 2;
                    }
                }
            }
        }
    }

    // 3. Khớp tuần tự nếu chưa khớp
    if (!$matched_key) {
        foreach ($services_catalog as $key => $cat) {
            if (!in_array($key, $assigned_keys)) {
                $matched_key = $key;
                break;
            }
        }
    }

    if ($matched_key) {
        $assigned_keys[] = $matched_key;
        $grid_services[] = [
            'link' => $services_catalog[$matched_key]['link'],
            'title' => $services_catalog[$matched_key]['title'],
            'i18n' => $services_catalog[$matched_key]['i18n'],
            'image' => !empty($slide['image_path']) ? $slide['image_path'] : $services_catalog[$matched_key]['default_image'],
            'sort_order' => (int)($slide['sort_order'] ?? $services_catalog[$matched_key]['default_order'])
        ];
    } else {
        // Slide bổ sung khác (nếu có)
        $grid_services[] = [
            'link' => !empty($slide['button_link']) ? $slide['button_link'] : '#',
            'title' => !empty($slide['title']) ? $slide['title'] : 'DỊCH VỤ FUTA',
            'i18n' => '',
            'image' => $slide['image_path'],
            'sort_order' => (int)($slide['sort_order'] ?? 99)
        ];
    }
}

// Bổ sung các dịch vụ chưa có slide trong CSDL (dùng ảnh và thứ tự mặc định)
foreach ($services_catalog as $key => $cat) {
    if (!in_array($key, $assigned_keys)) {
        $grid_services[] = [
            'link' => $cat['link'],
            'title' => $cat['title'],
            'i18n' => $cat['i18n'],
            'image' => $cat['default_image'],
            'sort_order' => (int)$cat['default_order']
        ];
    }
}

// Sắp xếp các mục dịch vụ theo đúng số thứ tự (sort_order) của carousel slide
usort($grid_services, function($a, $b) {
    return $a['sort_order'] <=> $b['sort_order'];
});
?>
<!-- Slideshow chính - Bootstrap Carousel -->
<section class="slideshow">
    <div id="mainCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
    <!-- Indicators -->
    <div class="carousel-indicators">
        <button type="button" data-bs-target="#mainCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
        <?php 
            $slide_count = !empty($carousel_slides) ? count($carousel_slides) : 4; // 4 là số slide mặc định
            for ($i = 1; $i < $slide_count; $i++): 
        ?>
            <button type="button" data-bs-target="#mainCarousel" data-bs-slide-to="<?php echo $i; ?>" aria-label="Slide <?php echo $i + 1; ?>"></button>
        <?php endfor; ?>
    </div>
    <!-- Carousel items -->
    <div class="carousel-inner">
        <?php if (!empty($carousel_slides)): // Nếu có slide trong CSDL ?>
            <?php foreach ($carousel_slides as $index => $slide): 
                $slide_link = !empty($slide['link']) ? $slide['link'] : (!empty($slide['button_link']) ? $slide['button_link'] : '');
                if (empty($slide_link)) {
                    $s_id = (int)($slide['id'] ?? 0);
                    $s_path = strtolower($slide['image_path'] ?? '');
                    if ($s_id === 2 || strpos($s_path, 'xe') !== false) $slide_link = 'quang-cao-tren-xe';
                    elseif ($s_id === 3 || strpos($s_path, 'td') !== false || strpos($s_path, 'tram') !== false) $slide_link = 'quang-cao-tram-dung';
                    elseif ($s_id === 4 || strpos($s_path, 'kts') !== false || strpos($s_path, 'digital') !== false) $slide_link = 'quang-cao-ky-thuat-so';
                    else $slide_link = 'javascript:void(0)';
                }
            ?>
                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <a href="<?php echo htmlspecialchars($slide_link); ?>" <?php if(strpos($slide_link, 'http') === 0) echo 'target="_blank" rel="noopener noreferrer"'; ?>>
                        <img src="<?php echo htmlspecialchars($slide['image_path']); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($slide['title'] ?? 'FUTA Advertising - Quảng cáo ngoài trời toàn quốc'); ?>" width="1920" height="1080" <?php echo $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: // Nếu không, hiển thị các slide mặc định ?>
            <!-- Slides mặc định nếu không có dữ liệu trong CSDL -->
            <div class="carousel-item active">
                <img src="assets/images/slideshow/TONG-HOP.png" class="d-block w-100" alt="FUTA Advertising - Giải pháp quảng cáo tổng thể 360 trên toàn quốc" width="1920" height="1080" fetchpriority="high" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="assets/images/slideshow/QC_XE.png" class="d-block w-100" alt="Quảng cáo trên xe khách, xe buýt và xe trung chuyển Phương Trang" width="1920" height="1080" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="assets/images/slideshow/QC-TD.png" class="d-block w-100" alt="Quảng cáo Pano, Billboard, Light Box tại trạm dừng chân Phương Trang" width="1920" height="1080" loading="lazy" decoding="async">
            </div>
            <div class="carousel-item">
                <img src="assets/images/slideshow/QC-KTS.png" class="d-block w-100" alt="Quảng cáo kỹ thuật số màn hình LED, LCD và Wifi Marketing FUTA" width="1920" height="1080" loading="lazy" decoding="async">
            </div>
        <?php endif; ?>
            <!-- Navigation buttons -->
            <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
    </div>
</section>
<!-- Phần số liệu thống kê -->
<section class="transit-stats" data-aos="fade-up">
    <h2 data-i18n="home.stats_title">TIÊN PHONG TRONG LĨNH VỰC TRANSIT ADVERTISING</h2>
    <h3 data-i18n="home.stats_subtitle">HỆ SINH THÁI ƯU THẾ CỦA CHÚNG TÔI</h3>

    <div class="stats-container">
        <div class="stat-item">
            <i class="fas fa-car statistic-icon"></i>
            <div class="stat-number" data-target="3000" data-prefix="+">0</div>
            <p data-i18n="home.stat1_desc">Hơn 3.000 đầu xe các loại bao gồm: xe tuyến liên tỉnh, xe buýt nội bộ, xe trung chuyển... vận hành liên tục với 6.500 chuyến/ngày giúp thương hiệu của bạn phủ sóng 39 tỉnh thành trên toàn quốc.</p>
        </div>

        <div class="stat-item">
            <i class="fas fa-users statistic-icon"></i>
            <div class="stat-number" data-target="100000" data-prefix="+">0</div>
            <p data-i18n="home.stat2_desc">Tiếp cận hơn 110 nghìn khách/ngày, phục vụ hơn 40 triệu khách/năm giúp gia tăng nhận diện thương hiệu.</p>
        </div>

        <div class="stat-item">
            <i class="fas fa-ticket-alt statistic-icon"></i>
            <div class="stat-number" data-target="250" data-prefix="+">0</div>
            <p data-i18n="home.stat3_desc">Hệ thống hơn 250 phòng vé có mặt khắp cả nước.</p>
        </div>

        <div class="stat-item">
            <i class="fas fa-handshake statistic-icon"></i>
            <div class="stat-number" data-target="100" data-prefix="+">0</div>
            <p data-i18n="home.stat4_desc">Chúng tôi đã hợp tác triển khai với hơn 100 đối tác. Giúp các thương hiệu tiếp cận khách hàng mục tiêu.</p>
        </div>
    </div>
</section>
<!-- Phần sứ mệnh và giá trị -->
<section class="mission-section" data-aos="fade-up">
    <div class="mission-block">
        <h3 class="mission-line">
            <span data-i18n="home.mission_title">VỚI SỨ MỆNH</span> <span class="blue-text">“<span data-i18n="home.mission_quote">LAN TỎA THƯƠNG HIỆU KHẮP MỌI NƠI</span>”</span>
        </h3>
        <h3 class="mission-sub" data-i18n="home.mission_subtitle">
            CHÚNG TÔI MANG LẠI CHO THƯƠNG HIỆU CỦA BẠN
        </h3>
    </div>
        <div class="features-grid">
            <div class="feature-item">
                <img src="assets/images/icon/customer.png" alt="Tiếp cận khách hàng mục tiêu" width="60" height="60" loading="lazy" decoding="async">
                <p data-i18n="home.feature1">Tiếp cận khách hàng mục tiêu</p>
            </div>
            <div class="feature-item">
                <img src="assets/images/icon/shared-vision.png" alt="Tâm điểm ánh nhìn" width="60" height="60" loading="lazy" decoding="async">
                <p data-i18n="home.feature2">Tầm điểm ánh nhìn</p>
            </div>
            <div class="feature-item">
                <img src="assets/images/icon/medal.png" alt="Chuyên nghiệp chất lượng" width="60" height="60" loading="lazy" decoding="async">
                <p data-i18n="home.feature3">Chuyên nghiệp chất lượng</p>
            </div>
            <div class="feature-item">
                <img src="assets/images/icon/cash-flow.png" alt="Chi phí hợp lý" width="60" height="60" loading="lazy" decoding="async">
                <p data-i18n="home.feature4">Chi phí hợp lý</p>
            </div>
            <div class="feature-item">
                <img src="assets/images/icon/action.png" alt="Đa dạng dịch vụ quảng cáo" width="60" height="60" loading="lazy" decoding="async">
                <p data-i18n="home.feature5">Đa dạng dịch vụ</p>
            </div>
        </div>
</section>
<!-- Phần Dịch vụ -->
<section class="service-section" data-aos="fade-up">
  <!-- Header -->
  <div class="service-header">
    <h1 class="service-title" data-i18n="home.services_title">DỊCH VỤ CỦA CHÚNG TÔI</h1>
    <p class="service-description" data-i18n="home.services_desc">
      <span class="desc-line">Chúng tôi mang đến một <b class="highlight">chiến lược 360 toàn diện</b>, kết nối tất cả các kênh truyền thông để tối ưu hiệu quả.</span>
      <span class="desc-line">Với hệ thống các tuyến xe <b class="highlight">phủ sóng 34 tỉnh thành</b>, chúng tôi sẽ đưa thương hiệu của bạn tiếp cận mọi khu vực địa lý.</span>
    </p>
  </div>

    <!-- Grid dịch vụ -->
    <div class="products-grid">
        <?php foreach ($grid_services as $service): ?>
        <a href="<?php echo htmlspecialchars($service['link']); ?>" class="product-item">
            <img src="<?php echo htmlspecialchars($service['image']); ?>" alt="<?php echo htmlspecialchars($service['title']); ?>" fetchpriority="high" decoding="async">
            <div class="product-info">
                <h3 <?php if (!empty($service['i18n'])) echo 'data-i18n="' . htmlspecialchars($service['i18n']) . '"'; ?>><?php echo htmlspecialchars($service['title']); ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<!-- Tin tức & Sự kiện -->
<section class="news-section" data-aos="fade-up">
    <div class="container">
        <div class="section-title">
            <h2 data-i18n="home.news_title">TIN TỨC & SỰ KIỆN</h2>
            <p data-i18n="home.news_desc">Cập nhật những thông tin và sự kiện mới nhất từ FUTA ADS</p>
        </div>

        <?php if (!empty($latest_items)): ?>
            <div class="news-slider-wrapper" data-aos="fade-up" data-aos-delay="200">
                <button class="news-control prev"><i class="fas fa-chevron-left"></i></button>
                <!-- Slider -->
                <div class="news-slider">
                    <?php 
                    // Nhân bản mảng để đảm bảo luôn đủ độ dài cuộn xoay vòng trên mọi màn hình
                    foreach (array_merge($latest_items, $latest_items) as $item): 
                        $detail_url = ($item['item_type'] === 'post') 
                            ? futa_post_url($item['slug'])
                            : futa_project_url($item['id'], $item['title']);
                        if (empty($item['image'])) continue; // Bỏ qua nếu không có ảnh
                    ?>
                    <div class="news-slide" 
                         data-type="<?= $item['item_type'] ?>" 
                         data-id="<?= $item['id'] ?>" 
                         data-slug="<?= htmlspecialchars($item['slug']) ?>"
                         onclick="openContentModal(this)"
                         style="cursor: pointer;">
                        <div class="news-card-link">
                            <div class="news-card">
                                <?php if (!empty($item['image'])): ?>
                                    <div class="news-card-img-wrapper">
                                        <img src="<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['title']); ?>" width="350" height="220" loading="lazy" decoding="async">
                                    </div>
                                <?php endif; ?>

                                <div class="news-card-body">
                                    <div class="mb-2">
                                        <span 
                                            class="news-card-badge <?= ($item['item_type'] === 'post') ? 'badge-news' : 'badge-project' ?>"
                                            data-i18n="<?= ($item['item_type'] === 'post') ? 'news.filter_news' : 'news.filter_project' ?>">
                                            <?= ($item['item_type'] === 'post') ? 'Tin Tức' : 'Dự án' ?>
                                        </span>
                                    </div>
                                    <h5 class="news-card-title" 
                                        data-i18n-key="<?= $item['item_type'] ?>_title_<?= $item['id'] ?>" 
                                        data-i18n-text="<?= htmlspecialchars($item['title']); ?>">
                                        <?= htmlspecialchars($item['title']); ?>
                                    </h5>

                                    <p class="news-card-text"
                                       data-i18n-key="<?= $item['item_type'] ?>_excerpt_<?= $item['id'] ?>"
                                       data-i18n-text="<?= htmlspecialchars($item['excerpt']); ?>">
                                        <?= htmlspecialchars($item['excerpt']); ?>
                                    </p>

                                    <div class="news-card-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?= date('d-m-Y', strtotime($item['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button class="news-control next"><i class="fas fa-chevron-right"></i></button>
            </div>
        <?php else: ?>
            <p class="text-center">Chưa có tin tức nào để hiển thị.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Modal hiển thị nội dung chi tiết -->
<div class="modal fade" id="contentModal" tabindex="-1" aria-labelledby="contentModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="contentModalLabel">Đang tải...</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="contentModalBody">
        <div class="text-center p-5">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Phần logo đối tác mới vào đây -->
<section class="partners-section" data-aos="fade-up">
        <div class="section-title">
            <h2 data-i18n="home.partners_title">ĐỐI TÁC / KHÁCH HÀNG</h2>
        </div>
        <div class="partners-logos-wrapper">
        <div class="partners-logos">
            <div class="partner-logo"><img src="assets/images/client/KIMLONG.png" alt="Đối tác Kim Long Motor" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/tienphong.png" alt="Đối tác Nhựa Tiền Phong" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/SHB.png" alt="Đối tác Ngân hàng SHB" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/uniben.png" alt="Đối tác Uniben" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/samsung.png" alt="Đối tác Samsung" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/hoaphat.png" alt="Đối tác Tập đoàn Hòa Phát" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/tâmnh.png" alt="Đối tác Bệnh viện Đa khoa Tâm Anh" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/cholimex.png" alt="Đối tác Cholimex Food" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/vnpay.png" alt="Đối tác VNPAY" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/daikin.png" alt="Đối tác Daikin" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/TE.png" alt="Đối tác TE" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/bvmsg.png" alt="Đối tác Bệnh viện Mắt Sài Gòn" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/acecook.png" alt="Đối tác Acecook Việt Nam" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/momo.png" alt="Đối tác Ví MoMo" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/cellphones.jpg" alt="Đối tác CellphoneS" width="160" height="80" loading="lazy" decoding="async"></div>
            <div class="partner-logo"><img src="assets/images/client/DULUX.png" alt="Đối tác Sơn Dulux" width="160" height="80" loading="lazy" decoding="async"></div>         
        </div>
        </div>
</section>
<section class="advertising" data-aos="fade-up">
   <!-- Banner -->
   <div class="banner-container">
      <div class="banner-content">
        <p class="sub-title" data-i18n="home.banner_subtitle">HÃY ĐỂ CHÚNG TÔI KIẾN TẠO</p>
        <h2 class="main-title" data-i18n="home.banner_title">CHIẾN DỊCH TRUYỀN THÔNG CỦA BẠN</h2>
        <a href="lien-he" class="btn-register" data-i18n="home.banner_btn">ĐĂNG KÝ TƯ VẤN</a>
      </div>
    </div>
    <!-- Logo Section -->
    <div class="logo-section">
  <a href="https://futabus.vn" target="_blank" rel="noopener noreferrer" aria-label="FUTA Bus Lines">
    <img src="assets/images/logo/BusLines.png" alt="FUTA Bus Lines" width="300" height="150" loading="lazy" decoding="async">
  </a>
  <a href="https://futacitybus.vn/" target="_blank" rel="noopener noreferrer" aria-label="FUTA City Bus">
    <img src="assets/images/logo/CityBus.png" alt="FUTA City Bus" width="300" height="150" loading="lazy" decoding="async">
  </a>
  <a href="https://futaexpress.vn" target="_blank" rel="noopener noreferrer" aria-label="FUTA Express">
    <img src="assets/images/logo/Express.png" alt="FUTA Express" width="300" height="150" loading="lazy" decoding="async">
  </a>
  <a href="./" aria-label="FUTA Advertising">
    <img src="assets/images/logo/Advertising.png" alt="FUTA Advertising" width="300" height="150" loading="lazy" decoding="async">
  </a>
  <a href="https://futaland.vn" target="_blank" rel="noopener noreferrer" aria-label="FUTA Land">
    <img src="assets/images/logo/Land.png" alt="FUTA Land" width="300" height="150" loading="lazy" decoding="async">
  </a>
   <a href="quang-cao-tram-dung" aria-label="FUTA Rest Stop - Trạm dừng chân">
    <img src="assets/images/logo/RestStop.png" alt="FUTA Rest Stop" width="300" height="150" loading="lazy" decoding="async">
  </a>
    </div>
</section>

<!-- Nút chuyển trang trên Mobile -->
<a href="lien-he" class="mobile-page-nav-btn prev" aria-label="Trang Liên Hệ"><i class="fas fa-chevron-left"></i></a>
<a href="gioi-thieu" class="mobile-page-nav-btn next" aria-label="Trang Giới Thiệu"><i class="fas fa-chevron-right"></i></a>

<script src="js/home.js"></script>
<?php include 'includes/footer.php'; ?>
