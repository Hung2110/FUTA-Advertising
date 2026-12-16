<?php 
$pageTitle = 'Xe Trung Chuyển';
$seoTitle = 'Quảng Cáo Trên Xe Trung Chuyển Phương Trang | FUTA Advertising';
$pageDescription = 'Dịch vụ quảng cáo trên hệ thống xe trung chuyển Phương Trang di chuyển linh hoạt khắp các tuyến đường nội thành và tỉnh thành, tiếp cận khách hàng đúng lúc - đúng người.';
$pageKeywords = 'quảng cáo xe trung chuyển, quảng cáo xe trung chuyển Phương Trang, dán quảng cáo xe 16 chỗ, FUTA Advertising';
$canonicalPath = 'xe-trung-chuyen';
$pageImage = 'assets/images/service/xetrungchuyen-cua.jpg';
$breadcrumbs = [
    ['name' => 'Trang Chủ', 'url' => '/'],
    ['name' => 'Quảng Cáo Trên Xe', 'url' => 'quang-cao-tren-xe'],
    ['name' => 'Xe Trung Chuyển', 'url' => 'xe-trung-chuyen']
];
$pageSchemas = [
    [
        '@type' => 'Service',
        'name' => 'Quảng Cáo Trên Xe Trung Chuyển',
        'serviceType' => 'Shuttle Van Advertising',
        'provider' => ['@id' => 'https://futaadvertising.vn/#organization'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Vietnam'],
        'description' => $pageDescription
    ]
];
$pageStyles = ['css/xe-trung-chuyen.css'];
include 'includes/header.php'; 
?>

<section class="img-section">
    <img src="assets/images/slideshow/QC_Xe.png"
         alt="Quảng Cáo Trên Xe"
         class="img-background"
         width="1920" height="600" fetchpriority="high" decoding="async">
</section>
<section class="hoarding-section">
    <div class="container">

        <div class="hoarding-text">
            <p data-i18n="xe_trung_chuyen.desc">
                <strong>Quảng cáo trên xe trung chuyển</strong> là giải pháp truyền thông linh hoạt và hiệu quả, giúp thương hiệu của bạn xuất hiện liên tục trên các tuyến đường nội thành và nhiều tỉnh thành khác nhau. Với tần suất di chuyển cao, quảng cáo trên xe trung chuyển mang lại khả năng tiếp cận khách hàng rộng khắp và gia tăng độ nhận diện thương hiệu một cách tự nhiên.
            </p>
        </div>
        <div class="hoarding-images">
            <div class="img-item">
                <img src="assets/images/service/xetrungchuyen-cua.jpg" alt="Quảng cáo xe trung chuyển cửa" width="500" height="350" decoding="async">
            </div>

            <div class="img-item">
                <img src="assets/images/service/xetrungchuyen-tai.jpg" alt="Quảng cáo xe trung chuyển tài" width="500" height="350" decoding="async">
            </div>
        </div>

    </div>
</section>
<section class="banner-intro">
    <div class="banner-wrapper">
        <img src="assets/images/banners/BCR.jpg" class="banner-img" alt="Banner Intro" width="1920" height="600" loading="lazy" decoding="async">
        <div class="banner-text">
            <p class="line line-1" data-i18n="xe_trung_chuyen.line1">
                Một trong những hình thức quảng cáo ngoài trời mạnh mẽ nhất, quảng cáo trên xe giúp tiếp cận khu vực địa lý rộng lớn hơn.
            </p>
            <p class="line line-2" data-i18n="xe_trung_chuyen.line2">
                Từ xe tuyến, xe trung chuyển đến cả xe buýt, các chiến lược tiếp thị của bạn sẽ luôn xuất hiện.
            </p>
            <p class="line line-3 highlight" data-i18n="xe_trung_chuyen.line3">
                <strong>Đúng lúc - Đúng người</strong>
            </p>
        </div>
    </div>
</section>

<!-- Nút chuyển trang trên Mobile -->
<a href="xe-buyt-noi-o" class="mobile-page-nav-btn prev" aria-label="Xe Buýt Nội Ô"><i class="fas fa-chevron-left"></i></a>
<a href="quang-cao-tram-dung" class="mobile-page-nav-btn next" aria-label="Quảng Cáo Trạm Dừng"><i class="fas fa-chevron-right"></i></a>

<?php include 'includes/footer.php'; ?>
