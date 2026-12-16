<?php 
$pageTitle = 'Giới Thiệu';
$seoTitle = 'Giới Thiệu FUTA Advertising - Công Ty CP Quảng Cáo FUTA Phương Trang Việt Nam';
$pageDescription = 'Tìm hiểu FUTA Advertising (FUTA ADS) - đơn vị độc quyền khai thác quảng cáo trên hệ sinh thái Tập đoàn Phương Trang: FUTA Bus Lines, FUTA City Bus, FUTA Express, trạm dừng chân toàn quốc.';
$pageKeywords = 'giới thiệu FUTA Advertising, công ty quảng cáo Phương Trang, FUTA ADS, hệ sinh thái Phương Trang, truyền thông quảng cáo ngoài trời';
$canonicalPath = 'gioi-thieu';
$pageImage = 'assets/images/banners/ban-do-tram-dung.png';
$breadcrumbs = [
    ['name' => 'Trang Chủ', 'url' => '/'],
    ['name' => 'Giới Thiệu', 'url' => 'gioi-thieu']
];
$pageSchemas = [
    [
        '@type' => 'AboutPage',
        'name' => 'Giới Thiệu FUTA Advertising',
        'description' => $pageDescription
    ]
];
$pageStyles = ['css/about.css'];
include 'includes/header.php'; 
?>

<!-- Clip Intro -->
<section class="video-section">
    <video autoplay muted loop playsinline preload="metadata" class="video-background">
         <source src="assets/images/clip/giới thiệu.mp4" type="video/mp4">
        Your browser does not support the video tag.
    </video>
</section>
<!-- Section Giới thiệu -->
<section class="section-intro">
  <div class="container">
    <!-- Tiêu đề -->
    <h2 class="intro-title" data-i18n="about.title">GIỚI THIỆU</h2>

    <!-- Nội dung mô tả -->
    <p class="intro-text" data-i18n="about.intro_text">
      <strong>FUTA ADS</strong> – công ty truyền thông quảng cáo giúp phủ sóng thương hiệu của bạn trên toàn quốc. 
      Chúng tôi cung cấp các giải pháp quảng cáo hiệu quả và tối ưu toàn diện. 
      Đặc biệt, chúng tôi là đơn vị độc quyền quảng cáo trên toàn bộ hệ sinh thái của tập đoàn Phương Trang, 
      bao gồm: 
      <span class="highlight">FUTA Bus Line</span>, 
      <span class="highlight">FUTA City Bus</span>, 
      <span class="highlight">FUTA Express</span>,
      <span class="highlight">FUTA Land</span>, 
      điểm bán vé, nhà chờ, trạm dừng chân.
    </p>

    <!-- Sub tiêu đề -->
    <h3 class="intro-subtitle" data-i18n="about.subtitle">CHÚNG TÔI CÓ MẶT TRÊN TOÀN QUỐC</h3>

    <!-- Ảnh bản đồ -->
    <div class="intro-map">
      <img src="assets/images/banners/ban-do-tram-dung.png" alt="Bản đồ Việt Nam FUTA" width="1200" height="800" loading="lazy" decoding="async">
    </div>
  </div>
</section>

<!-- Section Tầm nhìn, Sứ mệnh & Giá trị cốt lõi -->
<section class="vision-mission">
  <h2 class="section-title" data-i18n="about.vision_mission_title">TẦM NHÌN &amp; SỨ MỆNH</h2>
  <div class="vm-container">
    <!-- Tầm nhìn -->
    <div class="vm-box vision" data-aos="fade-up" data-aos-delay="100">
      <div class="vm-overlay">
        <i class="bi bi-eye vm-icon"></i>
        <h3 data-i18n="about.vision_title">TẦM NHÌN</h3>
        <p data-i18n="about.vision_desc">
          FUTA Advertising định hướng phát triển trở thành công ty truyền thông quảng cáo hàng đầu tại Việt Nam, 
          không ngừng đổi mới, sáng tạo để mang đến dịch vụ hoàn hảo cho đối tác và khách hàng.
        </p>
      </div>
    </div>
    <!-- Sứ mệnh -->
    <div class="vm-box mission" data-aos="fade-up" data-aos-delay="200">
      <div class="vm-overlay">
        <i class="bi bi-bullseye vm-icon"></i>
        <h3 data-i18n="about.mission_title">SỨ MỆNH</h3>
        <p data-i18n="about.mission_desc">
          Dựa trên những giá trị đích thực từ hệ sinh thái của tập đoàn Phương Trang và sự sáng tạo vô hạn, 
          chúng tôi cam kết mang đến những giải pháp tối ưu, góp phần nâng cao thương hiệu và lợi ích kinh doanh 
          của đối tác và khách hàng.
        </p>
      </div>
    </div>
  </div>

  <!-- Giá trị cốt lõi -->
  <h2 class="section-title" data-i18n="about.core_values_title">GIÁ TRỊ CỐT LÕI</h2>
  <div class="core-values" data-aos="fade-up">
    <div class="cv-box">
      <i class="bi bi-people-fill cv-icon"></i>
      <h4 data-i18n="about.value1_title">ĐOÀN KẾT</h4>
      <p data-i18n="about.value1_desc">Chúng tôi tin rằng đoàn kết là sức mạnh giúp tạo nên sự phát triển bền vững.</p>
    </div>
    <div class="cv-box">
      <i class="bi bi-lightbulb-fill cv-icon"></i>
      <h4 data-i18n="about.value2_title">ĐỔI MỚI</h4>
      <p data-i18n="about.value2_desc">Không ngừng sáng tạo để mang đến giải pháp tối ưu, vượt qua mọi thử thách.</p>
    </div>
    <div class="cv-box">
      <i class="bi bi-award-fill cv-icon"></i>
      <h4 data-i18n="about.value3_title">CHẤT LƯỢNG</h4>
      <p data-i18n="about.value3_desc">Đặt chất lượng dịch vụ làm tiêu chí hàng đầu, từ sản phẩm đến con người.</p>
    </div>
    <div class="cv-box">
      <i class="bi bi-person-square cv-icon"></i>
      <h4 data-i18n="about.value4_title">KHÁCH HÀNG</h4>
      <p data-i18n="about.value4_desc">Luôn lắng nghe và thấu hiểu để mang lại sự hài lòng cho khách hàng.</p>
    </div>
  </div>
</section>
<!-- Section Tiếp cận -->
<!-- Giả sử đây là cấu trúc HTML của bạn -->
<section class="banner-approach">
    <div class="banner-approach-wrapper">
        <img src="assets/images/banners/BCR.jpg" 
             class="banner-approach-img" 
             alt="Approach Banner" width="1920" height="600" loading="lazy" decoding="async">
        <div class="banner-approach-text">
            <p class="line line-1" data-i18n="about.approach_subtitle">
                Tất cả các giải pháp của chúng tôi đều hướng đến một mục tiêu: giúp thương hiệu của bạn
            </p>
            <p class="line line-2">
                <strong data-i18n="about.approach_title">TIẾP CẬN ĐÚNG ĐỐI TƯỢNG, ĐÚNG THỜI ĐIỂM VỚI CÁCH TIẾP CẬN HIỆU QUẢ NHẤT</strong>
            </p>
        </div>
    </div>
</section>
<section class="full-banner">
    <img src="assets/images/banners/QC.jpg" alt="FUTA Banner" class="full-banner-img" width="1920" height="600" loading="lazy" decoding="async">
</section>  


<!-- Nút chuyển trang trên Mobile -->
<a href="./" class="mobile-page-nav-btn prev" aria-label="Trang Chủ"><i class="fas fa-chevron-left"></i></a>
<a href="quang-cao-tren-xe" class="mobile-page-nav-btn next" aria-label="Quảng Cáo Trên Xe"><i class="fas fa-chevron-right"></i></a>

<?php include 'includes/footer.php'; ?>
