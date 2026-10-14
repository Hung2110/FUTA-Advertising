<?php
require_once 'auth_check.php';
$pageTitle = 'Nhật Ký Hoạt Động';

// Xử lý các thao tác POST (Dọn dẹp nhật ký, Xóa đơn lẻ)
$alert_message = '';
$alert_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Dọn dẹp nhật ký cũ hơn X ngày
    if ($action === 'clean_logs') {
        $days = intval($_POST['clean_days'] ?? 30);
        if (in_array($days, [30, 60, 90, 180])) {
            $stmt = $conn->prepare("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
            $stmt->bind_param("i", $days);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            log_activity($conn, "Dọn dẹp nhật ký hoạt động cũ hơn $days ngày (Đã xóa $affected bản ghi)", 'activity_logs');
            header("Location: activity_logs.php?success=cleaned&count=" . urlencode($affected));
            exit;
        }
    }

    // 2. Xóa 1 bản ghi nhật ký đơn lẻ
    if ($action === 'delete_single') {
        $log_id = intval($_POST['id'] ?? 0);
        if ($log_id > 0) {
            $stmt = $conn->prepare("DELETE FROM activity_logs WHERE id = ?");
            $stmt->bind_param("i", $log_id);
            $stmt->execute();
            $stmt->close();

            header("Location: activity_logs.php?success=deleted");
            exit;
        }
    }
}

// Thông báo phản hồi qua GET
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'cleaned') {
        $count = intval($_GET['count'] ?? 0);
        $alert_message = "Dọn dẹp thành công! Đã giải phóng <strong>$count</strong> bản ghi nhật ký cũ.";
    } elseif ($_GET['success'] === 'deleted') {
        $alert_message = "Đã xóa bản ghi nhật ký thành công.";
    }
}

// Thống kê tổng quan
$stats = [
    'total' => 0,
    'today' => 0,
    'users' => 0,
    'latest' => null
];

$r = $conn->query("SELECT COUNT(*) as total FROM activity_logs");
if ($r) $stats['total'] = (int)$r->fetch_assoc()['total'];

$r = $conn->query("SELECT COUNT(*) as today FROM activity_logs WHERE DATE(created_at) = CURDATE()");
if ($r) $stats['today'] = (int)$r->fetch_assoc()['today'];

$r = $conn->query("SELECT COUNT(DISTINCT user_id) as users FROM activity_logs WHERE user_id IS NOT NULL");
if ($r) $stats['users'] = (int)$r->fetch_assoc()['users'];

$r = $conn->query("SELECT created_at FROM activity_logs ORDER BY created_at DESC LIMIT 1");
if ($r && $row = $r->fetch_assoc()) $stats['latest'] = $row['created_at'];

// Danh sách Modules để hiển thị trên bộ lọc
$modules_list = [];
$res_mod = $conn->query("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL AND module != '' ORDER BY module ASC");
if ($res_mod) {
    while ($m = $res_mod->fetch_assoc()) {
        $modules_list[] = $m['module'];
    }
}

// Danh sách Người dùng để hiển thị trên bộ lọc
$users_list = [];
$res_u = $conn->query("SELECT id, fullname, username FROM users ORDER BY fullname ASC, username ASC");
if ($res_u) {
    while ($u = $res_u->fetch_assoc()) {
        $users_list[] = $u;
    }
}

// Bộ lọc & Tìm kiếm
$search = trim($_GET['search'] ?? '');
$filter_module = trim($_GET['module'] ?? '');
$filter_user = intval($_GET['user_id'] ?? 0);
$filter_time = trim($_GET['time_range'] ?? 'all');

$where = [];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(al.action LIKE ? OR al.ip LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($filter_module !== '' && $filter_module !== 'all') {
    $where[] = "al.module = ?";
    $params[] = $filter_module;
    $types .= "s";
}

if ($filter_user > 0) {
    $where[] = "al.user_id = ?";
    $params[] = $filter_user;
    $types .= "i";
}

if ($filter_time === 'today') {
    $where[] = "DATE(al.created_at) = CURDATE()";
} elseif ($filter_time === '7days') {
    $where[] = "al.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter_time === '30days') {
    $where[] = "al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Đếm tổng số bản ghi thỏa điều kiện lọc
$count_query = "SELECT COUNT(*) as total FROM activity_logs al $where_sql";
if (!empty($params)) {
    $stmt_count = $conn->prepare($count_query);
    $stmt_count->bind_param($types, ...$params);
    $stmt_count->execute();
    $total_filtered = (int)$stmt_count->get_result()->fetch_assoc()['total'];
    $stmt_count->close();
} else {
    $res_count = $conn->query($count_query);
    $total_filtered = $res_count ? (int)$res_count->fetch_assoc()['total'] : 0;
}

// Phân trang
$limit = 25;
$page = max(1, intval($_GET['page'] ?? 1));
$total_pages = max(1, ceil($total_filtered / $limit));
if ($page > $total_pages && $total_filtered > 0) {
    $page = $total_pages;
}
$offset = ($page - 1) * $limit;

// Truy vấn danh sách nhật ký theo trang
$data_query = "SELECT al.*, u.username, u.fullname, u.avatar 
               FROM activity_logs al 
               LEFT JOIN users u ON al.user_id = u.id 
               $where_sql 
               ORDER BY al.created_at DESC LIMIT ? OFFSET ?";

$data_params = $params;
$data_params[] = $limit;
$data_params[] = $offset;
$data_types = $types . "ii";

$stmt_data = $conn->prepare($data_query);
$stmt_data->bind_param($data_types, ...$data_params);
$stmt_data->execute();
$logs = $stmt_data->get_result();
$stmt_data->close();

// Helper Functions
function get_log_module_badge($module) {
    $m = strtolower(trim($module ?? ''));
    switch ($m) {
        case 'users':
            return ['label' => 'Người dùng', 'icon' => 'fas fa-users', 'class' => 'badge-mod-users'];
        case 'projects':
            return ['label' => 'Dự án', 'icon' => 'fas fa-project-diagram', 'class' => 'badge-mod-projects'];
        case 'news':
        case 'posts':
            return ['label' => 'Tin tức', 'icon' => 'fas fa-newspaper', 'class' => 'badge-mod-news'];
        case 'carousel':
        case 'carousel_slides':
            return ['label' => 'Carousel', 'icon' => 'fas fa-images', 'class' => 'badge-mod-carousel'];
        case 'recruitments':
        case 'jobs':
            return ['label' => 'Tuyển dụng', 'icon' => 'fas fa-briefcase', 'class' => 'badge-mod-recruitments'];
        case 'applications':
            return ['label' => 'Đơn ứng tuyển', 'icon' => 'fas fa-file-alt', 'class' => 'badge-mod-applications'];
        case 'contacts':
        case 'contact':
            return ['label' => 'Liên hệ', 'icon' => 'fas fa-envelope', 'class' => 'badge-mod-contacts'];
        case 'chat':
            return ['label' => 'Live Chat', 'icon' => 'fas fa-comments', 'class' => 'badge-mod-chat'];
        case 'auth':
        case 'authentication':
            return ['label' => 'Xác thực', 'icon' => 'fas fa-shield-alt', 'class' => 'badge-mod-auth'];
        case 'import':
            return ['label' => 'Import', 'icon' => 'fas fa-file-import', 'class' => 'badge-mod-import'];
        case 'activity_logs':
        case 'logs':
            return ['label' => 'Nhật ký', 'icon' => 'fas fa-history', 'class' => 'badge-mod-logs'];
        default:
            return ['label' => !empty($module) ? ucfirst($module) : 'Hệ thống', 'icon' => 'fas fa-cog', 'class' => 'badge-mod-system'];
    }
}

function get_log_action_icon($action) {
    $a = mb_strtolower($action ?? '', 'UTF-8');
    if (str_contains($a, 'đăng nhập') || str_contains($a, 'login')) {
        return ['icon' => 'fas fa-sign-in-alt', 'color' => 'text-success', 'bg' => '#ecfdf5'];
    }
    if (str_contains($a, 'đăng xuất') || str_contains($a, 'logout')) {
        return ['icon' => 'fas fa-sign-out-alt', 'color' => 'text-secondary', 'bg' => '#f1f5f9'];
    }
    if (str_contains($a, 'xóa') || str_contains($a, 'delete') || str_contains($a, 'dọn dẹp')) {
        return ['icon' => 'fas fa-trash-alt', 'color' => 'text-danger', 'bg' => '#fee2e2'];
    }
    if (str_contains($a, 'thêm') || str_contains($a, 'tạo') || str_contains($a, 'create') || str_contains($a, 'add')) {
        return ['icon' => 'fas fa-plus-circle', 'color' => 'text-primary', 'bg' => '#eff6ff'];
    }
    if (str_contains($a, 'cập nhật') || str_contains($a, 'sửa') || str_contains($a, 'update') || str_contains($a, 'edit') || str_contains($a, 'thay đổi')) {
        return ['icon' => 'fas fa-pen-to-square', 'color' => 'text-warning', 'bg' => '#fffbeb'];
    }
    if (str_contains($a, 'xem') || str_contains($a, 'view')) {
        return ['icon' => 'fas fa-eye', 'color' => 'text-info', 'bg' => '#f0f9ff'];
    }
    if (str_contains($a, 'khóa') || str_contains($a, 'chặn') || str_contains($a, 'block')) {
        return ['icon' => 'fas fa-lock', 'color' => 'text-danger', 'bg' => '#fee2e2'];
    }
    return ['icon' => 'fas fa-circle-dot', 'color' => 'text-muted', 'bg' => '#f8fafc'];
}

function format_time_ago($datetime) {
    if (!$datetime) return '---';
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'Vừa xong';
    if ($diff < 3600) return floor($diff / 60) . ' phút trước';
    if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
    if ($diff < 172800) return 'Hôm qua';
    if ($diff < 604800) return floor($diff / 86400) . ' ngày trước';
    return date('d/m/Y', $time);
}

// Xây dựng chuỗi query duy trì bộ lọc cho các liên kết phân trang
$query_params = $_GET;
unset($query_params['page']);
$base_query_string = http_build_query($query_params);
$page_url = 'activity_logs.php?' . ($base_query_string ? $base_query_string . '&' : '') . 'page=';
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
    <link rel="stylesheet" href="css/activity_logs.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <!-- Tiêu đề trang -->
        <div class="page-header">
            <div class="page-header-title">
                <h1><i class="fas fa-history text-primary me-2"></i><span class="title-text">Nhật Ký Hoạt Động</span></h1>
                <p class="mb-0 text-muted">Theo dõi và kiểm soát toàn bộ lịch sử thao tác, đăng nhập trong hệ thống quản trị.</p>
            </div>
            <div class="page-header-actions d-flex gap-2">
                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cleanLogsModal" title="Dọn dẹp nhật ký cũ để giải phóng dung lượng">
                    <i class="fas fa-broom me-1"></i> <span>Dọn dẹp nhật ký</span>
                </button>
                <a href="activity_logs.php" class="btn btn-outline-secondary btn-sm" title="Tải lại trang">
                    <i class="fas fa-sync-alt me-1"></i> <span>Làm mới</span>
                </a>
            </div>
        </div>

        <?php if (!empty($alert_message)): ?>
            <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $alert_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Thống kê nhanh (Stat Cards) -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-card-icon icon-blue">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-label">Tổng số nhật ký</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon icon-green">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-value"><?php echo number_format($stats['today']); ?></div>
                    <div class="stat-label">Hoạt động hôm nay</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon icon-amber">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-value"><?php echo number_format($stats['users']); ?></div>
                    <div class="stat-label">Quản trị viên thao tác</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon icon-purple">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-value" style="font-size: 1.15rem;"><?php echo format_time_ago($stats['latest']); ?></div>
                    <div class="stat-label">Hoạt động mới nhất</div>
                </div>
            </div>
        </div>

        <!-- Bộ lọc & Tìm kiếm -->
        <div class="filter-card">
            <form method="GET" action="activity_logs.php" class="filter-form">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control border-start-0" placeholder="Tìm theo nội dung, địa chỉ IP..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="module" class="form-select">
                            <option value="all">Tất cả Phân hệ</option>
                            <?php foreach ($modules_list as $mod): ?>
                                <option value="<?php echo htmlspecialchars($mod); ?>" <?php if ($filter_module === $mod) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars(get_log_module_badge($mod)['label']); ?> (<?php echo htmlspecialchars($mod); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="user_id" class="form-select">
                            <option value="0">Tất cả Người dùng</option>
                            <?php foreach ($users_list as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php if ($filter_user === (int)$u['id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($u['fullname'] ?: $u['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="time_range" class="form-select">
                            <option value="all" <?php if ($filter_time === 'all') echo 'selected'; ?>>Toàn bộ thời gian</option>
                            <option value="today" <?php if ($filter_time === 'today') echo 'selected'; ?>>Hôm nay</option>
                            <option value="7days" <?php if ($filter_time === '7days') echo 'selected'; ?>>7 ngày gần nhất</option>
                            <option value="30days" <?php if ($filter_time === '30days') echo 'selected'; ?>>30 ngày gần nhất</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-filter-action flex-grow-1">
                            <i class="fas fa-filter"></i> <span>Lọc</span>
                        </button>
                        <?php if ($search !== '' || ($filter_module !== '' && $filter_module !== 'all') || $filter_user > 0 || $filter_time !== 'all'): ?>
                            <a href="activity_logs.php" class="btn btn-outline-secondary btn-filter-action" title="Xóa bộ lọc">
                                <i class="fas fa-undo"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bảng danh sách nhật ký -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="col-id text-center"><i class="fas fa-hashtag me-1 text-muted"></i>ID</th>
                                <th class="col-user"><i class="fas fa-user-shield me-1 text-muted"></i>Người dùng</th>
                                <th class="col-action"><i class="fas fa-tasks me-1 text-muted"></i>Nội dung hành động</th>
                                <th class="col-module text-center"><i class="fas fa-cubes me-1 text-muted"></i>Phân hệ</th>
                                <th class="col-ip text-center"><i class="fas fa-network-wired me-1 text-muted"></i>Địa chỉ IP</th>
                                <th class="col-time text-center"><i class="far fa-clock me-1 text-muted"></i>Thời gian</th>
                                <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logs && $logs->num_rows > 0): ?>
                                <?php while($log = $logs->fetch_assoc()): 
                                    $mod_badge = get_log_module_badge($log['module']);
                                    $act_icon = get_log_action_icon($log['action']);
                                    $display_name = $log['fullname'] ?: ($log['username'] ?: 'Hệ thống');
                                    $initial = mb_strtoupper(mb_substr($display_name, 0, 1, 'UTF-8'), 'UTF-8');
                                ?>
                                    <tr>
                                        <!-- Cột ID -->
                                        <td data-label="Mã ID" class="text-center">
                                            <span class="badge-id">#<?php echo $log['id']; ?></span>
                                        </td>

                                        <!-- Cột Người dùng -->
                                        <td data-label="Người dùng">
                                            <div class="user-display-cell">
                                                <?php if (!empty($log['user_id'])): ?>
                                                    <div class="user-avatar-circle" title="<?php echo htmlspecialchars($display_name); ?>">
                                                        <?php echo htmlspecialchars($initial); ?>
                                                    </div>
                                                    <div class="user-info-text">
                                                        <div class="user-name" title="<?php echo htmlspecialchars($display_name); ?>">
                                                            <?php echo htmlspecialchars($display_name); ?>
                                                        </div>
                                                        <?php if (!empty($log['username'])): ?>
                                                            <div class="user-sub">@<?php echo htmlspecialchars($log['username']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="user-avatar-circle system-avatar" title="Hệ thống tự động">
                                                        <i class="fas fa-robot"></i>
                                                    </div>
                                                    <div class="user-info-text">
                                                        <div class="user-name text-muted">Hệ thống</div>
                                                        <div class="user-sub">Tự động</div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>

                                        <!-- Cột Hành động -->
                                        <td data-label="Hành động">
                                            <div class="action-cell">
                                                <div class="action-icon-wrap" style="background: <?php echo $act_icon['bg']; ?>;" title="Loại hành động">
                                                    <i class="<?php echo $act_icon['icon'] . ' ' . $act_icon['color']; ?>"></i>
                                                </div>
                                                <div class="action-text">
                                                    <?php echo htmlspecialchars($log['action']); ?>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Cột Module -->
                                        <td data-label="Phân hệ" class="text-center">
                                            <span class="module-badge <?php echo $mod_badge['class']; ?>" title="Phân hệ: <?php echo htmlspecialchars($log['module'] ?? ''); ?>">
                                                <i class="<?php echo $mod_badge['icon']; ?>"></i>
                                                <span><?php echo htmlspecialchars($mod_badge['label']); ?></span>
                                            </span>
                                        </td>

                                        <!-- Cột Địa chỉ IP -->
                                        <td data-label="Địa chỉ IP" class="text-center">
                                            <span class="ip-code" title="Địa chỉ IP truy cập">
                                                <i class="fas fa-globe-asia text-muted small me-1"></i><?php echo htmlspecialchars($log['ip'] ?: '127.0.0.1'); ?>
                                            </span>
                                        </td>

                                        <!-- Cột Thời gian -->
                                        <td data-label="Thời gian" class="text-center">
                                            <div class="table-date-cell">
                                                <span class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($log['created_at'])); ?></span>
                                                <span class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i:s', strtotime($log['created_at'])); ?></span>
                                            </div>
                                            <span class="badge-time-ago" title="<?php echo htmlspecialchars($log['created_at']); ?>">
                                                <?php echo format_time_ago($log['created_at']); ?>
                                            </span>
                                        </td>

                                        <!-- Cột Thao tác -->
                                        <td data-label="Thao tác" class="text-end pe-3">
                                            <form method="POST" class="d-inline m-0 delete-form">
                                                <input type="hidden" name="action" value="delete_single">
                                                <input type="hidden" name="id" value="<?php echo $log['id']; ?>">
                                                <button type="submit" class="action-btn btn-delete" title="Xóa bản ghi này">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="p-0 border-0">
                                        <div class="empty-state-box">
                                            <div class="empty-icon"><i class="fas fa-history"></i></div>
                                            <div class="empty-title">Không tìm thấy nhật ký hoạt động nào</div>
                                            <div class="empty-desc">
                                                <?php if ($search !== '' || ($filter_module !== '' && $filter_module !== 'all') || $filter_user > 0 || $filter_time !== 'all'): ?>
                                                    Không có kết quả nào phù hợp với bộ lọc hiện tại. Vui lòng bấm Đặt lại để xem tất cả.
                                                <?php else: ?>
                                                    Mọi thao tác quản trị, đăng nhập và chỉnh sửa sẽ được hệ thống tự động ghi nhận tại đây.
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($search !== '' || ($filter_module !== '' && $filter_module !== 'all') || $filter_user > 0 || $filter_time !== 'all'): ?>
                                                <div class="mt-3">
                                                    <a href="activity_logs.php" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-undo me-1"></i> Xem tất cả nhật ký
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer phân trang -->
            <?php if ($total_filtered > 0): ?>
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted small">
                        Hiển thị <strong><?php echo min($total_filtered, $offset + 1); ?> - <?php echo min($total_filtered, $offset + $limit); ?></strong> trong tổng số <strong><?php echo number_format($total_filtered); ?></strong> bản ghi
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Phân trang nhật ký">
                            <ul class="pagination pagination-sm mb-0">
                                <!-- Nút Trước -->
                                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $page_url . ($page - 1); ?>" aria-label="Previous">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>

                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);

                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="' . $page_url . '1">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }

                                for ($i = $start_page; $i <= $end_page; $i++) {
                                    $active = ($i === $page) ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '"><a class="page-link" href="' . $page_url . $i . '">' . $i . '</a></li>';
                                }

                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="' . $page_url . $total_pages . '">' . $total_pages . '</a></li>';
                                }
                                ?>

                                <!-- Nút Sau -->
                                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $page_url . ($page + 1); ?>" aria-label="Next">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Dọn Dẹp Nhật Ký Cũ -->
    <div class="modal fade" id="cleanLogsModal" tabindex="-1" aria-labelledby="cleanLogsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <form method="POST" action="activity_logs.php">
                    <input type="hidden" name="action" value="clean_logs">
                    <div class="modal-header bg-danger text-white border-0 py-3">
                        <h5 class="modal-title fs-6 fw-bold" id="cleanLogsModalLabel">
                            <i class="fas fa-broom me-2"></i>Dọn Dẹp Nhật Ký Hoạt Động
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-0 d-flex align-items-center mb-3">
                            <i class="fas fa-exclamation-triangle fs-4 text-warning me-3"></i>
                            <div class="small">
                                Thao tác này sẽ xóa vĩnh viễn các bản ghi cũ để tối ưu hóa bộ nhớ và tăng tốc độ truy vấn cơ sở dữ liệu. Không thể hoàn tác.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark">Chọn mốc thời gian dọn dẹp:</label>
                            <select name="clean_days" class="form-select">
                                <option value="30">Xóa nhật ký cũ hơn 30 ngày</option>
                                <option value="60">Xóa nhật ký cũ hơn 60 ngày</option>
                                <option value="90" selected>Xóa nhật ký cũ hơn 90 ngày (Khuyến nghị)</option>
                                <option value="180">Xóa nhật ký cũ hơn 180 ngày (6 tháng)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0 py-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Hủy bỏ</button>
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash-alt me-1"></i> Xác nhận dọn dẹp
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
