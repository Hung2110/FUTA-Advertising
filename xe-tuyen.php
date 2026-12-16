<?php 
$pageTitle = 'Xe Tuyến Liên Tỉnh';
$seoTitle = 'Quảng Cáo Trên Xe Tuyến Liên Tỉnh Phương Trang Toàn Quốc | FUTA Advertising';
$pageDescription = 'Quảng cáo bên ngoài và bên trong xe khách liên tỉnh FUTA Bus Lines với hơn 6.500 chuyến/ngày, phủ sóng 34+ tỉnh thành giúp thương hiệu lan tỏa mạnh mẽ 24/7.';
$pageKeywords = 'quảng cáo xe tuyến liên tỉnh, quảng cáo xe khách Phương Trang, dán quảng cáo xe giường nằm, FUTA Bus Lines advertising';
$canonicalPath = 'xe-tuyen-lien-tinh';
$pageImage = 'assets/images/service/Xe tuyến.jpg';
$breadcrumbs = [
    ['name' => 'Trang Chủ', 'url' => '/'],
    ['name' => 'Quảng Cáo Trên Xe', 'url' => 'quang-cao-tren-xe'],
    ['name' => 'Xe Tuyến Liên Tỉnh', 'url' => 'xe-tuyen-lien-tinh']
];
$pageSchemas = [
    [
        '@type' => 'Service',
        'name' => 'Quảng Cáo Trên Xe Tuyến Liên Tỉnh',
        'serviceType' => 'Intercity Bus Advertising',
        'provider' => ['@id' => 'https://futaadvertising.vn/#organization'],
        'areaServed' => ['@type' => 'Country', 'name' => 'Vietnam'],
        'description' => $pageDescription
    ]
];
$pageStyles = ['css/xe-tuyen.css'];
include 'includes/header.php'; 
?>
<section class="img-section">
    <img src="assets/images/slideshow/QC_Xe.png"
         alt="Quảng Cáo Trên Xe"
         class="img-background"
         width="1920" height="600" fetchpriority="high" decoding="async">
</section>
<section class="adsroute-section">
  <div class="adsroute-container">
    <!-- Cột hình ảnh -->
    <div class="adsroute-image">
      <img src="assets/images/service/Xe tuyến.jpg" alt="Quảng cáo Xe Tuyến" width="600" height="400" decoding="async">
    </div>
    <!-- Cột nội dung -->
    <div class="adsroute-content">
      <h2 data-i18n="xe_tuyen.title"><span class="adsroute-line"></span> Quảng Cáo Trên Xe Tuyến</h2>
      <p data-i18n="xe_tuyen.desc">
        Xe tuyến liên tỉnh với tần suất di chuyển liên tục qua nhiều tỉnh thành giúp quảng cáo tiếp cận lượng lớn khách hàng và nâng cao độ nhận diện thương hiệu.
      </p>

      <div class="adsroute-stats">
        <div class="adsroute-box">
          <p data-i18n="xe_tuyen.stat1_label">Tần suất</p>
          <h3 data-i18n="xe_tuyen.stat1_value">+1.000 chuyến trên toàn quốc</h3>
        </div>
        <div class="adsroute-box">
          <p data-i18n="xe_tuyen.stat2_label">Phủ Sóng</p>
          <h3 data-i18n="xe_tuyen.stat2_value">34 tỉnh thành</h3>
        </div>
        <div class="adsroute-box">
          <p data-i18n="xe_tuyen.stat3_label">Vận Hành</p>
          <h3 data-i18n="xe_tuyen.stat3_value">Hơn +6.500 chuyến trong 1 ngày</h3>
        </div>
        <div class="adsroute-box">
          <p data-i18n="xe_tuyen.stat4_label">Hiển Thị</p>
          <h3 data-i18n="xe_tuyen.stat4_value">24/7 tạo ấn tượng và thu hút khách hàng</h3>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- SECTION ADSOUTCAR -->
<section class="adsoutcar-section">
  <div class="adsoutcar-container">
    <!-- Nội dung bên trái -->
    <div class="adsoutcar-content">
      <div class="adsoutcar-number">
        <span class="bar"></span>
      </div>
      <h2 class="adsoutcar-title" data-i18n="xe_tuyen.outcar_title">
        Quảng Cáo <span>Bên Ngoài Xe</span>
      </h2>
      <p class="adsoutcar-text" data-i18n="xe_tuyen.outcar_desc">
        Đồng hành cùng hệ thống xe tuyến liên tỉnh, quảng cáo bên ngoài xe giúp thương hiệu
        của bạn xuất hiện nổi bật trên các tuyến đường chính — tiếp cận hàng triệu khách hàng
        mỗi ngày ở nhiều khu vực mục tiêu.  
      </p>
      <ul>
        <li data-i18n="xe_tuyen.outcar_feat1">Độ phủ rộng khắp thành phố</li>
        <li data-i18n="xe_tuyen.outcar_feat2">Chi phí tối ưu, hiệu quả cao</li>
        <li data-i18n="xe_tuyen.outcar_feat3">Linh hoạt cho từng chiến dịch</li>
      </ul>
    </div>

    <!-- Ảnh bên phải -->
    <div class="adsoutcar-image">
      <img src="assets/images/service/outcarsamsung.jpg" alt="Quảng cáo bên ngoài xe" width="600" height="400" decoding="async">
    </div>
  </div>
</section>
<!-- SECTION ADSCOMPARTMENT -->
<section class="adscompartment-section">
  <div class="adscompartment-container">
    <!-- Cột nội dung -->
    <div class="adscompartment-content">
      <div class="adscompartment-number">
       
        <span class="bar"></span>
      </div>
      <h2 data-i18n="xe_tuyen.compartment_title"><span>Quảng Cáo</span> Bên Trong Xe</h2>
      <p data-i18n="xe_tuyen.compartment_desc">
        Quảng cáo được đặt trong hộc để đồ ngay trước mặt hành khách, 
        giúp thương hiệu dễ dàng tiếp cận và tạo dấu ấn tự nhiên. 
        Đây là kênh quảng cáo chi phí thấp nhưng hiệu quả cao.
      </p>
      <ul>
        <li data-i18n="xe_tuyen.compartment_feat1">Vị trí nổi bật, dễ nhìn</li>
        <li data-i18n="xe_tuyen.compartment_feat2">Tiếp cận trực tiếp hành khách</li>
        <li data-i18n="xe_tuyen.compartment_feat3">Tối ưu chi phí</li>
        <li data-i18n="xe_tuyen.compartment_feat4">Độ phủ rộng trên nhiều tuyến xe</li>
      </ul>
    </div>
    <!-- Cột hình ảnh -->
    <div class="adscompartment-image">
      <img src="assets/images/service/hộc-xe.jpg" alt="Quảng cáo trong hộc xe" width="600" height="400" decoding="async">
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
                Đúng lúc - Đúng người
            </p>
        </div>
    </div>
</section>

<!-- Nút chuyển trang trên Mobile -->
<a href="quang-cao-tren-xe" class="mobile-page-nav-btn prev" aria-label="Quảng Cáo Trên Xe"><i class="fas fa-chevron-left"></i></a>
<a href="xe-buyt-noi-o" class="mobile-page-nav-btn next" aria-label="Xe Buýt Nội Ô"><i class="fas fa-chevron-right"></i></a>

<?php include 'includes/footer.php'; ?>
