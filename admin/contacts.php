<?php
require_once 'auth_check.php';
$pageTitle = 'Liên Hệ';

// Xử lý cập nhật trạng thái tư vấn
$message = '';
$message_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'], $_POST['id'])) {
    $id = intval($_POST['id']);
    $status = ($_POST['status'] === 'replied') ? 'replied' : 'new';
    try {
        $stmt = $conn->prepare("UPDATE contact SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
        $status_label = ($status === 'replied') ? 'Đã phản hồi' : 'Mới (Chưa xử lý)';
        log_activity($conn, "Cập nhật liên hệ #$id sang trạng thái: $status_label", 'contacts');
        $message = 'Cập nhật trạng thái thành công!';
    } catch (Exception $e) {
        $message = 'Lỗi: ' . $e->getMessage();
        $message_type = 'danger';
    }
}

// Lọc theo trạng thái
$filter = isset($_GET['filter']) && in_array($_GET['filter'], ['new', 'replied']) ? $_GET['filter'] : 'all';
if (isset($_POST['current_filter']) && in_array($_POST['current_filter'], ['new', 'replied'])) {
    $filter = $_POST['current_filter'];
}

$query = "SELECT * FROM contact";
if ($filter !== 'all') {
    $query .= " WHERE status = '" . $conn->real_escape_string($filter) . "'";
}
$query .= " ORDER BY created_at DESC";
$contacts = $conn->query($query);

// Đếm số lượng theo trạng thái
$counts_res = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as count_new,
    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as count_replied
    FROM contact");
$counts = $counts_res ? $counts_res->fetch_assoc() : ['total' => 0, 'count_new' => 0, 'count_replied' => 0];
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
    <link rel="stylesheet" href="css/contacts.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <div class="page-header-title">
                <h1><i class="fas fa-envelope text-primary me-2"></i><span class="title-text">Quản Lý Liên Hệ</span></h1>
                <p class="mb-0 text-muted">Quản lý và phản hồi các yêu cầu tư vấn quảng cáo từ khách hàng.</p>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 table-filter-toolbar">
            <div class="btn-group filter-btn-group" role="group">
                <a href="contacts.php" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    Tất cả <span class="badge <?php echo $filter === 'all' ? 'bg-white text-primary' : 'bg-secondary'; ?> ms-1"><?php echo (int)($counts['total'] ?? 0); ?></span>
                </a>
                <a href="contacts.php?filter=new" class="btn <?php echo $filter === 'new' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-clock me-1"></i>Chưa tư vấn <span class="badge <?php echo $filter === 'new' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo (int)($counts['count_new'] ?? 0); ?></span>
                </a>
                <a href="contacts.php?filter=replied" class="btn <?php echo $filter === 'replied' ? 'btn-success fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-check-circle me-1"></i>Đã tư vấn <span class="badge <?php echo $filter === 'replied' ? 'bg-white text-success' : 'bg-secondary'; ?> ms-1"><?php echo (int)($counts['count_replied'] ?? 0); ?></span>
                </a>
            </div>
            <div class="text-muted small filter-count-info">
                <i class="fas fa-envelope me-1 text-primary"></i> Tổng số: <strong><?php echo (int)($counts['total'] ?? 0); ?></strong> liên hệ
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="col-id text-center"><i class="fas fa-hashtag me-1 text-muted"></i>ID</th>
                                <th class="col-name"><i class="far fa-user me-1 text-muted"></i>Họ tên</th>
                                <th class="col-email"><i class="far fa-envelope me-1 text-muted"></i>Email</th>
                                <th class="col-phone"><i class="fas fa-phone me-1 text-muted"></i>Điện thoại</th>
                                <th class="col-website"><i class="fas fa-globe me-1 text-muted"></i>Website</th>
                                <th class="col-message"><i class="fas fa-align-left me-1 text-muted"></i>Nội dung</th>
                                <th class="col-date text-center"><i class="far fa-calendar-alt me-1 text-muted"></i>Ngày gửi</th>
                                <th class="col-status text-center"><i class="fas fa-toggle-on me-1 text-muted"></i>Trạng thái</th>
                                <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($contacts && $contacts->num_rows > 0): ?>
                                <?php while($contact = $contacts->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Mã ID" class="text-center">
                                            <span class="badge-id">#<?php echo $contact['id']; ?></span>
                                        </td>
                                        <td data-label="Họ tên">
                                            <div class="contact-name"><?php echo htmlspecialchars($contact['name']); ?></div>
                                        </td>
                                        <td data-label="Email">
                                            <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="contact-email text-decoration-none">
                                                <i class="far fa-envelope me-1 text-muted small"></i><?php echo htmlspecialchars($contact['email']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Điện thoại">
                                            <a href="tel:<?php echo htmlspecialchars($contact['phone']); ?>" class="contact-phone text-decoration-none">
                                                <i class="fas fa-phone me-1 text-muted small"></i><?php echo htmlspecialchars($contact['phone']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Website">
                                            <?php if (!empty($contact['subject'])): 
                                                $webUrl = $contact['subject'];
                                                if (!preg_match('/^https?:\/\//i', $webUrl)) {
                                                    $webUrl = 'https://' . $webUrl;
                                                }
                                            ?>
                                                <a href="<?php echo htmlspecialchars($webUrl); ?>" target="_blank" class="contact-website text-decoration-none" title="<?php echo htmlspecialchars($contact['subject']); ?>">
                                                    <i class="fas fa-globe me-1 text-muted small"></i><?php echo htmlspecialchars($contact['subject']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">--</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Nội dung">
                                            <div class="contact-message-snippet text-expandable" title="Bấm để xem đầy đủ: <?php echo htmlspecialchars($contact['message']); ?>">
                                                <?php echo htmlspecialchars($contact['message']); ?>
                                            </div>
                                        </td>
                                        <td data-label="Ngày gửi" class="text-center">
                                            <div class="table-date-cell">
                                                <span class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($contact['created_at'])); ?></span>
                                                <span class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i', strtotime($contact['created_at'])); ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Trạng thái" class="text-center">
                                            <form method="post" class="d-inline-flex justify-content-center m-0">
                                                <input type="hidden" name="id" value="<?php echo $contact['id']; ?>">
                                                <input type="hidden" name="update_status" value="1">
                                                <?php if ($filter !== 'all'): ?>
                                                    <input type="hidden" name="current_filter" value="<?php echo htmlspecialchars($filter); ?>">
                                                <?php endif; ?>
                                                <select name="status" class="status-badge-select <?php echo (($contact['status'] ?? 'new') === 'replied') ? 'status-replied' : 'status-new'; ?>" onchange="this.form.submit()" title="Nhấp để cập nhật trạng thái">
                                                    <option value="new" <?php if(($contact['status'] ?? 'new') === 'new') echo 'selected'; ?>>Chưa tư vấn</option>
                                                    <option value="replied" <?php if(($contact['status'] ?? '') === 'replied') echo 'selected'; ?>>Đã tư vấn</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td data-label="Thao tác" class="text-end pe-3">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="view_contact.php?id=<?php echo $contact['id']; ?>" class="action-btn btn-view" title="Xem chi tiết liên hệ">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="p-0 border-0">
                                        <div class="empty-state-box">
                                            <div class="empty-icon"><i class="fas fa-envelope-open-text"></i></div>
                                            <div class="empty-title">Chưa có liên hệ nào</div>
                                            <div class="empty-desc"><?php echo $filter !== 'all' ? 'Không tìm thấy liên hệ phù hợp với bộ lọc hiện tại.' : 'Các yêu cầu liên hệ hoặc tư vấn từ khách hàng sẽ hiển thị tại đây.'; ?></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
