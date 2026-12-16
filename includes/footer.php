<?php include 'includes/contact-chat.php'; ?>
<footer class="main-footer">
    <div class="footer-container">
        <div class="footer-column">
         <img src="assets/images/logo/Advertising.png" alt="FUTA Advertising Logo" width="250" height="65" loading="lazy" decoding="async">
            <h3 data-i18n="footer.company_name">CÔNG TY CP QUẢNG CÁO FUTA PHƯƠNG TRANG VIỆT NAM</h3>
            <h3 data-i18n="footer.contact_title">LIÊN HỆ VỚI CHÚNG TÔI</h3>
            <div class="contact-details">
          <ul>
          <li><span class="icon"><i class="fas fa-phone"></i></span> 1900 6912</li>
          <li><span class="icon"><i class="fas fa-envelope"></i></span> 
          <a href="mailto:futaadvertising@futa.vn" data-i18n="footer.email_link">Email liên hệ</a>
          </li>
          <li><span class="icon"><i class="fas fa-globe"></i></span> 
          <a href="./" data-i18n="footer.website_link">Truy Cập Website</a>
          </li>
          <li><span class="icon"><i class="fas fa-map-marker-alt"></i></span> 
              <span data-i18n="footer.address">218 Đề Thám, Phường Bến Thành, TP. Hồ Chí Minh</span>
          </li> 
          </ul>
            </div>
        </div>
        <div class="footer-column">
            <h3 data-i18n="footer.connect_title">KẾT NỐI VỚI CHÚNG TÔI</h3>
            <div class="social-icons">
                <a href="https://m.me/231050773432578" target="_blank" rel="noopener noreferrer" aria-label="Facebook Messenger FUTA Advertising"><i class="bi bi-facebook"></i></a>
                <a href="mailto:futaadvertising@futa.vn" aria-label="Gửi Email cho FUTA Advertising"><i class="bi bi-envelope-fill"></i></a>
                <a href="https://www.youtube.com/@futaadvertisingofficial3494" target="_blank" rel="noopener noreferrer" aria-label="YouTube FUTA Advertising"><i class="bi bi-youtube"></i></a>
                <a href="https://www.linkedin.com/company/futa-advertising/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn FUTA Advertising"><i class="bi bi-linkedin"></i></a>
            </div>
        </div>
        <div class="footer-column">
            <h3 data-i18n="footer.map_title">BẢN ĐỒ</h3>
            <iframe class="footer-map" title="Bản đồ vị trí FUTA Advertising tại 218 Đề Thám, TP. Hồ Chí Minh" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.5691585731315!2d106.69154027586865!3d10.767650059353896!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f15ff909021%3A0x3db151a2dfeec426!2zMjE4IMSQ4buBIFRow6FtLCBQaMaw4budbmcgUGjhuqFtIE5nxakgTMOjbywgUXXhuq1uIDEsIEjhu5MgQ2jDrSBNaW5oLCBWaeG7h3QgTmFt!5e0!3m2!1svi!2s!4v1755591689826!5m2!1svi!2s" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
    <div class="footer-bottom">
        <span data-i18n="footer.copyright">© 2025 FUTA Advertising - All Rights Reserved</span>
    </div>
    </footer>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

    <!-- Custom JS (Tự động cập nhật phiên bản theo filemtime để tránh cache trình duyệt) -->
    <script src="js/main.js?v=<?php echo file_exists(__DIR__ . '/../js/main.js') ? filemtime(__DIR__ . '/../js/main.js') : time(); ?>" defer></script>

    <!-- Security JS (Chặn click chuột phải, F12, xem source) -->
    <script src="js/security.js?v=<?php echo file_exists(__DIR__ . '/../js/security.js') ? filemtime(__DIR__ . '/../js/security.js') : time(); ?>" defer></script>

    <!-- Tích hợp Chat Widget dùng chung cho toàn trang -->
    <?php 
    if (isset($conn) && $conn) {
        require_once __DIR__ . '/chat_notification_service.php';
        checkAndNotifyPendingChats($conn);
    }
    include 'chat_widget.php'; 
    ?>
</body>
</html>
