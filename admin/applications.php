<?php
require_once 'auth_check.php';
$pageTitle = 'Đơn Ứng Tuyển';

$applications = $conn->query("SELECT * FROM applications ORDER BY created_at DESC");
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
    <link rel="stylesheet" href="css/applications.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <div class="page-header-title">
                <h1><i class="fas fa-file-alt text-primary me-2"></i><span class="title-text">Đơn Ứng Tuyển</span></h1>
                <p class="mb-0 text-muted">Danh sách hồ sơ ứng tuyển và ứng viên nộp hồ sơ xin việc.</p>
            </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="text-muted small">
                <i class="fas fa-file-alt me-1 text-primary"></i> Tổng số: <strong><?php echo (int)($applications ? $applications->num_rows : 0); ?></strong> hồ sơ ứng tuyển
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
                                <th class="col-pos"><i class="fas fa-briefcase me-1 text-muted"></i>Vị trí</th>
                                <th class="col-cv text-center"><i class="fas fa-file-pdf me-1 text-muted"></i>CV File</th>
                                <th class="col-date text-center"><i class="far fa-calendar-alt me-1 text-muted"></i>Ngày nộp</th>
                                <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($applications && $applications->num_rows > 0): ?>
                                <?php while($app = $applications->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Mã ID" class="text-center">
                                            <span class="badge-id">#<?php echo $app['id']; ?></span>
                                        </td>
                                        <td data-label="Họ tên">
                                            <div class="applicant-name"><?php echo htmlspecialchars($app['fullname']); ?></div>
                                        </td>
                                        <td data-label="Email">
                                            <a href="mailto:<?php echo htmlspecialchars($app['email']); ?>" class="text-decoration-none applicant-email">
                                                <i class="far fa-envelope me-1 text-muted small"></i><?php echo htmlspecialchars($app['email']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Điện thoại">
                                            <a href="tel:<?php echo htmlspecialchars($app['phone']); ?>" class="text-decoration-none applicant-phone">
                                                <i class="fas fa-phone me-1 text-muted small"></i><?php echo htmlspecialchars($app['phone']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Vị trí">
                                            <span class="badge-position"><?php echo htmlspecialchars($app['position']); ?></span>
                                        </td>
                                        <td data-label="CV File" class="text-center">
                                            <?php if ($app['cv_file']): ?>
                                                <a href="../<?php echo htmlspecialchars($app['cv_file']); ?>" target="_blank" class="btn-cv-download" title="Xem hoặc tải xuống CV">
                                                    <i class="fas fa-file-pdf"></i> Xem CV
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Ngày nộp" class="text-center">
                                            <div class="table-date-cell">
                                                <span class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($app['created_at'])); ?></span>
                                                <span class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i', strtotime($app['created_at'])); ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Thao tác" class="text-end pe-3">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <a href="view_application.php?id=<?php echo $app['id']; ?>" class="action-btn btn-view" title="Xem chi tiết hồ sơ">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="p-0 border-0">
                                        <div class="empty-state-box">
                                            <div class="empty-icon"><i class="fas fa-file-alt"></i></div>
                                            <div class="empty-title">Chưa có đơn ứng tuyển nào</div>
                                            <div class="empty-desc">Danh sách ứng viên nộp hồ sơ xin việc sẽ hiển thị tại đây khi có hồ sơ mới.</div>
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