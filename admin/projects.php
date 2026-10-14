<?php
require_once 'auth_check.php';
$pageTitle = "Quản Lý Dự Án";

$message = '';
$message_type = '';

// Hàm ghi log hoạt động
function log_activity($conn, $action, $module) {
    if (isset($_SESSION['admin_id'])) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, module, ip) VALUES (?, ?, ?, ?)");
        $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action, $module, $ip);
        $log_stmt->execute();
    }
}

// --- Thông báo ---
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') $message = 'Thêm dự án thành công!';
    if ($_GET['success'] === 'updated') $message = 'Cập nhật dự án thành công!';
    if ($_GET['success'] === 'deleted') $message = 'Xóa dự án thành công!';
    $message_type = 'success';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'notfound') $message = 'Không tìm thấy dự án.';
    if ($_GET['error'] === 'delete_failed') $message = 'Lỗi khi xóa dự án.';
    $message_type = 'danger';
}

// --- Filter by Status ---
$filter = isset($_GET['filter']) && in_array($_GET['filter'], ['published', 'pending', 'draft']) ? $_GET['filter'] : 'all';

// Lấy số lượng theo từng trạng thái để hiển thị badge
$status_counts_result = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as count_published,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as count_pending,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as count_draft
    FROM projects
");
$status_counts = $status_counts_result ? $status_counts_result->fetch_assoc() : ['total' => 0, 'count_published' => 0, 'count_pending' => 0, 'count_draft' => 0];

// --- Pagination Logic ---
$limit = 10; // 10 dự án trên mỗi trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$count_sql = "SELECT COUNT(*) as total FROM projects";
if ($filter !== 'all') {
    $count_sql .= " WHERE status = '" . $conn->real_escape_string($filter) . "'";
}
$total_projects_result = $conn->query($count_sql);
$total_projects_row = $total_projects_result ? $total_projects_result->fetch_assoc() : null;
$total_projects = $total_projects_row['total'] ?? 0;
$total_pages = max(1, ceil($total_projects / $limit));

// Lấy danh sách dự án
$projects_query = "SELECT p.*, u.fullname as author FROM projects p 
                         LEFT JOIN users u ON p.created_by = u.id";
if ($filter !== 'all') {
    $projects_query .= " WHERE p.status = '" . $conn->real_escape_string($filter) . "'";
}
$projects_query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$stmt_projects = $conn->prepare($projects_query);
$stmt_projects->bind_param("ii", $limit, $offset);
$stmt_projects->execute();
$projects = $stmt_projects->get_result();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | FUTA Advertising' : 'FUTA Advertising'; ?></title>
    <link rel="icon" href="../assets/images/logo/futa.png" type="image/png">
     <!-- Favicon (Logo trên tab trình duyệt) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Quill.js CSS -->
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/projects.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <div class="page-header-title">
                <h1><i class="fas fa-project-diagram text-primary me-2"></i><span class="title-text">Quản Lý Dự Án</span></h1>
                <p class="mb-0 text-muted">Theo dõi, quản lý và cập nhật các dự án quảng cáo.</p>
            </div>
            <div class="page-header-actions">
                <a href="project-edit.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> <span>Thêm<span class="btn-back-text-full"> dự án mới</span></span>
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 table-filter-toolbar">
            <div class="btn-group filter-btn-group" role="group">
                <a href="projects.php" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    Tất cả <span class="badge <?php echo $filter === 'all' ? 'bg-white text-primary' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['total'] ?? 0); ?></span>
                </a>
                <a href="projects.php?filter=published" class="btn <?php echo $filter === 'published' ? 'btn-success fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-check-circle me-1"></i>Đã xuất bản <span class="badge <?php echo $filter === 'published' ? 'bg-white text-success' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['count_published'] ?? 0); ?></span>
                </a>
                <a href="projects.php?filter=pending" class="btn <?php echo $filter === 'pending' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-clock me-1"></i>Chờ duyệt <span class="badge <?php echo $filter === 'pending' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['count_pending'] ?? 0); ?></span>
                </a>
                <a href="projects.php?filter=draft" class="btn <?php echo $filter === 'draft' ? 'btn-secondary text-white fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-file-alt me-1"></i>Bản nháp <span class="badge <?php echo $filter === 'draft' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['count_draft'] ?? 0); ?></span>
                </a>
            </div>
            <div class="text-muted small filter-count-info">
                <i class="fas fa-project-diagram me-1 text-primary"></i> Tổng số: <strong><?php echo number_format($status_counts['total'] ?? 0); ?></strong> dự án
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive table-responsive-horizontal">
                    <table class="table table-hover align-middle mb-0 table-horizontal">
                        <thead>
                            <tr>
                                <th class="col-id text-center d-none d-md-table-cell"><i class="fas fa-hashtag me-1 text-muted"></i>ID</th>
                                <th class="col-thumb text-center"><i class="far fa-image me-1 text-muted"></i>Ảnh</th>
                                <th class="col-main text-start ps-2"><i class="fas fa-project-diagram me-1 text-muted"></i>Dự án</th>
                                <th class="col-author text-center d-none d-md-table-cell"><i class="far fa-user me-1 text-muted"></i>Tác giả</th>
                                <th class="col-status text-center d-none d-md-table-cell"><i class="fas fa-toggle-on me-1 text-muted"></i>Trạng thái</th>
                                <th class="col-date text-center d-none d-md-table-cell"><i class="far fa-calendar-alt me-1 text-muted"></i>Ngày tạo</th>
                                <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($projects && $projects->num_rows > 0): while($project = $projects->fetch_assoc()): 
                                $badge_class = ['draft' => 'secondary', 'pending' => 'warning text-dark', 'published' => 'success'];
                                $status_text = ['draft' => 'Bản nháp', 'pending' => 'Chờ duyệt', 'published' => 'Đã xuất bản'];

                                // Xử lý ảnh đại diện: nếu có ảnh thì lấy đường dẫn, không có thì để trống
                                $project_img = '';
                                if (!empty($project['preview_image'])) {
                                    $img_val = trim($project['preview_image']);
                                    if (preg_match('/^https?:\/\//i', $img_val) || strpos($img_val, '../') === 0 || strpos($img_val, '/') === 0) {
                                        $project_img = $img_val;
                                    } else {
                                        $project_img = '../' . $img_val;
                                    }
                                }

                                // Xử lý video đại diện (nếu có)
                                $project_video = '';
                                if (!empty($project['preview_video'])) {
                                    $vid_val = trim($project['preview_video']);
                                    if (preg_match('/^https?:\/\//i', $vid_val) || strpos($vid_val, '../') === 0 || strpos($vid_val, '/') === 0) {
                                        $project_video = $vid_val;
                                    } else {
                                        $project_video = '../' . $vid_val;
                                    }
                                }

                                $summary_text = !empty($project['client']) ? trim(strip_tags($project['client'])) : trim(strip_tags($project['description'] ?? ''));
                                $summary_text = preg_replace('/\s+/', ' ', $summary_text);
                                $project_url = "../project-detail.php?id=" . $project['id'];
                                $preview_desc = $project['description'] ?? '';
                                if (!empty($project['preview_image'])) {
                                    $clean_img = preg_quote(ltrim($project['preview_image'], '/'), '/');
                                    $preview_desc = preg_replace('/^\s*(?:<p[^>]*>)?\s*<img[^>]+src=["\'](?:(?:\.\.\/)+|\/)?' . $clean_img . '["\'][^>]*>\s*(?:<\/p>)?/is', '', $preview_desc);
                                }
                            ?>
                            <tr>
                                <td class="col-id text-center d-none d-md-table-cell">
                                    <span class="badge-id">#<?php echo $project['id']; ?></span>
                                </td>
                                <td class="col-thumb text-center">
                                    <?php if (!empty($project_img)): ?>
                                        <a href="javascript:void(0)" class="btn-view d-inline-block thumb-link"
                                            data-bs-toggle="modal" data-bs-target="#viewProjectModal"
                                            data-title="<?php echo htmlspecialchars($project['title']); ?>"
                                            data-author="<?php echo htmlspecialchars($project['author'] ?? 'Admin'); ?>"
                                            data-created_at="<?php echo date('d/m/Y H:i', strtotime($project['created_at'])); ?>"
                                            data-status="<?php echo htmlspecialchars($status_text[$project['status']] ?? $project['status']); ?>"
                                            data-status-class="<?php echo htmlspecialchars($badge_class[$project['status']] ?? 'secondary'); ?>"
                                            data-image="<?php echo htmlspecialchars($project_img); ?>"
                                            data-video="<?php echo htmlspecialchars($project_video); ?>"
                                            data-client="<?php echo htmlspecialchars($project['client'] ?? ''); ?>"
                                            data-content="<?php echo htmlspecialchars($preview_desc, ENT_QUOTES, 'UTF-8'); ?>"
                                            title="Xem ảnh & dự án">
                                            <div class="project-thumb-wrap">
                                                <img src="<?php echo htmlspecialchars($project_img); ?>" alt="Ảnh dự án" class="project-table-img" onerror="this.parentElement.outerHTML='<div class=\'post-table-img-placeholder\'><i class=\'far fa-image\'></i></div>';">
                                                <?php if (!empty($project_video)): ?>
                                                    <span class="video-badge" title="Có video demo"><i class="fas fa-play"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    <?php else: ?>
                                        <div class="post-table-img-placeholder" title="Không có ảnh">
                                            <i class="far fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-main ps-2 text-start">
                                    <div class="min-w-0">
                                        <div class="project-title-text" title="<?php echo htmlspecialchars($project['title']); ?>">
                                            <?php echo htmlspecialchars($project['title']); ?>
                                        </div>
                                        <div class="d-none d-md-flex align-items-center gap-2 mt-1 flex-wrap">
                                            <a href="<?php echo $project_url; ?>" target="_blank" class="project-link-pill" title="/project-detail.php?id=<?php echo $project['id']; ?>">
                                                <i class="fas fa-link fa-xs text-primary"></i>
                                                <span class="text-truncate" style="max-width: 260px;">/project/<?php echo $project['id']; ?></span>
                                                <i class="fas fa-external-link-alt fa-xs opacity-75"></i>
                                            </a>
                                            <?php if (!empty($project['client'])): ?>
                                                <span class="client-badge" title="Khách hàng / Đối tác">
                                                    <i class="far fa-building me-1 text-primary"></i><?php echo htmlspecialchars($project['client']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Dòng thông tin dự án đầy đủ trên màn hình nhỏ (< 768px) -->
                                        <div class="d-md-none mt-1 d-flex align-items-center gap-2 flex-wrap post-mobile-meta">
                                            <span class="badge-id">#<?php echo $project['id']; ?></span>
                                            <span class="status-pill status-<?php echo $project['status']; ?>">
                                                <span class="status-dot"></span><?php echo $status_text[$project['status']] ?? $project['status']; ?>
                                            </span>
                                            <span class="author-badge-sm">
                                                <i class="far fa-user me-1 text-primary"></i><?php echo htmlspecialchars($project['author'] ?? 'Admin'); ?>
                                            </span>
                                            <span class="text-muted small" style="white-space: nowrap;">
                                                <i class="far fa-calendar-alt me-1"></i><?php echo date('d/m/Y H:i', strtotime($project['created_at'])); ?>
                                            </span>
                                            <?php if (!empty($project['client'])): ?>
                                                <span class="client-badge w-100 text-truncate">
                                                    <i class="far fa-building me-1 text-primary"></i><?php echo htmlspecialchars($project['client']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <div class="w-100 mt-1">
                                                <a href="<?php echo $project_url; ?>" target="_blank" class="project-link-pill w-100" style="word-break: break-all;">
                                                    <i class="fas fa-link fa-xs text-primary"></i>
                                                    <span class="text-truncate">/project/<?php echo $project['id']; ?></span>
                                                    <i class="fas fa-external-link-alt fa-xs ms-auto opacity-75"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="col-author d-none d-md-table-cell text-center">
                                    <span class="author-badge" title="Tác giả: <?php echo htmlspecialchars($project['author'] ?? 'Admin'); ?>">
                                        <i class="far fa-user text-primary"></i>
                                        <span class="text-truncate"><?php echo htmlspecialchars($project['author'] ?? 'Admin'); ?></span>
                                    </span>
                                </td>
                                <td class="col-status d-none d-md-table-cell text-center">
                                    <span class="status-pill status-<?php echo $project['status']; ?>">
                                        <span class="status-dot"></span>
                                        <span><?php echo $status_text[$project['status']] ?? $project['status']; ?></span>
                                    </span>
                                </td>
                                <td class="col-date d-none d-md-table-cell text-center">
                                    <div class="table-date-cell">
                                        <div class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($project['created_at'])); ?></div>
                                        <div class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i', strtotime($project['created_at'])); ?></div>
                                    </div>
                                </td>
                                <td class="col-actions text-end pe-3">
                                    <div class="d-inline-flex gap-1 justify-content-end">
                                        <button type="button" class="action-btn btn-view" title="Xem trước"
                                            data-bs-toggle="modal" data-bs-target="#viewProjectModal"
                                            data-title="<?php echo htmlspecialchars($project['title']); ?>"
                                            data-author="<?php echo htmlspecialchars($project['author'] ?? 'Admin'); ?>"
                                            data-created_at="<?php echo date('d/m/Y H:i', strtotime($project['created_at'])); ?>"
                                            data-status="<?php echo htmlspecialchars($status_text[$project['status']] ?? $project['status']); ?>"
                                            data-status-class="<?php echo htmlspecialchars($badge_class[$project['status']] ?? 'secondary'); ?>"
                                            data-image="<?php echo !empty($project_img) ? htmlspecialchars($project_img) : ''; ?>"
                                            data-video="<?php echo !empty($project_video) ? htmlspecialchars($project_video) : ''; ?>"
                                            data-client="<?php echo htmlspecialchars($project['client'] ?? ''); ?>"
                                            data-content="<?php echo htmlspecialchars($preview_desc, ENT_QUOTES, 'UTF-8'); ?>"
                                        ><i class="fas fa-eye"></i></button>
                                        <a href="project-edit.php?id=<?php echo $project['id']; ?>" class="action-btn btn-edit" title="Sửa"><i class="fas fa-edit"></i></a>
                                        <form method="POST" action="project-edit.php" class="d-inline delete-form m-0" data-item-type="dự án" data-item-title="<?php echo htmlspecialchars($project['title']); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                                            <button type="submit" formaction="project-edit.php" class="action-btn btn-delete" title="Xóa"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?> 
                            <tr>
                                <td colspan="7" class="p-0 border-0 text-center">
                                    <div class="empty-state-box">
                                        <div class="empty-icon">
                                            <i class="fas fa-project-diagram"></i>
                                        </div>
                                        <div class="empty-title">Chưa có dự án nào</div>
                                        <div class="empty-desc">Hiện tại chưa có dự án nào trong danh mục hoặc trạng thái này.</div>
                                        <div class="mt-3">
                                            <a href="project-edit.php" class="btn btn-sm btn-primary">
                                                <i class="fas fa-plus me-1"></i>Thêm dự án mới
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Controls -->
                <?php if ($total_pages > 1): ?>
                <nav class="mt-4 d-flex justify-content-center mb-4">
                    <ul class="pagination">
                        <?php 
                        $filter_param = ($filter !== 'all') ? '&filter=' . urlencode($filter) : '';
                        if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $filter_param; ?>">Trước</a></li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $filter_param; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $filter_param; ?>">Sau</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Xem trước dự án -->
    <div class="modal fade" id="viewProjectModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalTitle">Xem trước dự án</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h2 id="viewTitle" class="mb-3"></h2>
                    <p class="text-muted">
                        <span id="viewAuthor"></span> — <span id="viewCreatedAt"></span>
                        <span id="viewStatusBadge" class="ms-2"></span>
                    </p>
                    <p id="viewExcerpt" class="lead text-muted fst-italic mb-3" style="display: none;"></p>
                    <video id="viewVideo" src="" controls class="img-fluid rounded mb-4" style="max-height: 400px; width: 100%; display: none;"></video>
                    <div id="viewContent" class="ql-editor" style="min-height: 300px; padding: 0;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/projects.js?v=<?php echo time(); ?>"></script>
</body>
</html>