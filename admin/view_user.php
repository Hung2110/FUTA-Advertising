<?php
require_once 'auth_check.php';
$pageTitle = 'Hồ Sơ Người Dùng';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: users.php');
    exit();
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: users.php?error=notfound');
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: users.php?error=notfound');
    exit();
}

$roles = [
    'user' => 'Người Dùng',
    'admin' => 'Quản Trị Viên',
    'user_manager' => 'Quản Lý Người Dùng',
    'project_manager' => 'Quản Lý Dự Án',
    'carousel_manager' => 'Quản Lý Carousel',
    'news_manager' => 'Quản Lý Tin Tức',
    'recruitment_manager' => 'Quản Lý Tuyển Dụng',
    'contact_manager' => 'Quản Lý Liên Hệ',
    'chat_manager' => 'Quản Lý Chat'
];
$role_colors = [
    'user' => 'secondary', 'admin' => 'danger',
    'user_manager' => 'dark', 'project_manager' => 'primary',
    'carousel_manager' => 'info', 'blog_manager' => 'success',
    'news_manager' => 'success', 'recruitment_manager' => 'warning', 'contact_manager' => 'secondary',
    'chat_manager' => 'primary'
];

$status_text = ['active' => 'Hoạt động', 'inactive' => 'Không hoạt động'];
$status_colors = ['active' => 'success', 'inactive' => 'secondary'];

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | FUTA Advertising' : 'FUTA Advertising'; ?></title>
    <link rel="icon" href="../assets/images/logo/futa.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/view_user.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
    <div class="page-header subpage-header">
        <div class="page-header-title">
            <h1><i class="fas fa-user-circle text-primary me-2"></i><span class="title-text">Hồ Sơ Người Dùng</span></h1>
            <p class="mb-0 text-muted">Xem chi tiết thông tin tài khoản và vai trò phân quyền người dùng.</p>
        </div>
        <div class="page-header-actions">
            <a href="users.php" class="btn btn-outline-secondary btn-back" title="Quay lại danh sách người dùng">
                <i class="fas fa-arrow-left"></i> <span>Quay lại<span class="btn-back-text-full"> danh sách</span></span>
            </a>
        </div>
    </div>
        
        <div class="card profile-card">
            <div class="card-body">
                <h3 class="card-title mb-4">Thông tin chi tiết: <?php echo htmlspecialchars($user['fullname']); ?></h3>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>ID Người dùng:</strong> <span class="value">#<?php echo $user['id']; ?></span></li>
                    <li class="list-group-item"><strong>Tên đăng nhập:</strong> <span class="value"><?php echo htmlspecialchars($user['username']); ?></span></li>
                    <?php if (!empty(array_intersect(['admin', 'user_manager'], $user_roles)) || ($user['id'] == $_SESSION['admin_id'])): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <strong>Mật khẩu hiện hành:</strong> 
                        <div class="d-flex align-items-center gap-2">
                            <span id="viewUserPassMasked" class="font-monospace fw-bold">••••••••</span>
                            <span id="viewUserPassText" class="font-monospace fw-bold text-primary d-none"><?php echo !empty($user['plain_password']) ? htmlspecialchars($user['plain_password']) : '(Chưa lưu mật khẩu dạng xem)'; ?></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 shadow-none" id="btnToggleViewUserPass" title="Hiện/Ẩn mật khẩu">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </li>
                    <?php endif; ?>
                    <li class="list-group-item"><strong>Họ và tên:</strong> <span class="value"><?php echo htmlspecialchars($user['fullname']); ?></span></li>
                    <li class="list-group-item"><strong>Email:</strong> <span class="value"><?php echo htmlspecialchars($user['email']); ?></span></li>
                    <li class="list-group-item"><strong>Số điện thoại:</strong> <span class="value"><?php echo htmlspecialchars($user['phone'] ?: 'Chưa cập nhật'); ?></span></li>
                    <li class="list-group-item"><strong>Vai trò:</strong> 
                        <span class="value">
                            <?php 
                                $user_roles_arr = !empty($user['role']) ? explode(',', $user['role']) : [];
                                foreach ($user_roles_arr as $r) {
                                    $r = trim($r);
                                    if (empty($r)) continue;
                                    echo '<span class="badge bg-'.($role_colors[$r] ?? 'secondary').' me-1">'.($roles[$r] ?? ucfirst($r)).'</span>';
                                }
                            ?>
                        </span>
                    </li>
                    <li class="list-group-item"><strong>Trạng thái:</strong> <span class="value"><span class="badge bg-<?php echo $status_colors[$user['status']] ?? 'secondary'; ?>"><?php echo $status_text[$user['status']] ?? ucfirst($user['status']); ?></span></span></li>
                    <li class="list-group-item"><strong>Ngày tham gia:</strong> <span class="value"><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></span></li>
                    <li class="list-group-item d-block align-items-start"><strong>Giới thiệu:</strong> <div class="value mt-2 bio-text"><?php echo htmlspecialchars($user['bio'] ?: 'Chưa có giới thiệu.'); ?></div></li>
                </ul>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const btnToggle = document.getElementById('btnToggleViewUserPass');
        if (btnToggle) {
            btnToggle.addEventListener('click', function() {
                const masked = document.getElementById('viewUserPassMasked');
                const text = document.getElementById('viewUserPassText');
                const icon = this.querySelector('i');
                const isHidden = text.classList.contains('d-none');
                if (isHidden) {
                    text.classList.remove('d-none');
                    masked.classList.add('d-none');
                    icon.className = 'fas fa-eye-slash';
                } else {
                    text.classList.add('d-none');
                    masked.classList.remove('d-none');
                    icon.className = 'fas fa-eye';
                }
            });
        }
    });
    </script>
</body>
</html>