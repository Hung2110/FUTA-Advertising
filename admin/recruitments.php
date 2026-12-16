<?php
require_once 'auth_check.php';
$pageTitle = 'Quản Lý Tuyển Dụng';

function create_slug($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $char_map = [
        'à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ' => 'a', 'è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ' => 'e',
        'ì|í|ị|ỉ|ĩ' => 'i', 'ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ' => 'o',
        'ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ' => 'u', 'ỳ|ý|ỵ|ỷ|ỹ' => 'y', 'đ' => 'd',
    ];
    foreach ($char_map as $pattern => $replacement) {
        $string = preg_replace("/($pattern)/", $replacement, $string);
    }
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/([\s-]+)/', '-', $string);
    return trim($string, '-');
}

$message = '';
$message_type = '';

function log_recruitment_activity($conn, $admin_id, $action)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, module, ip) VALUES (?, ?, ?, ?)");
    $module = 'Recruitments';
    $stmt->bind_param("isss", $admin_id, $action, $module, $ip);
    $stmt->execute();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add' || $action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $branch = trim($_POST['work_location'] ?? '');
        $status = ($_POST['status'] ?? 'published') === 'published' ? 'open' : 'closed';

        // Ghép các trường mô tả thành một chuỗi duy nhất
        $description_parts = [];
        if (!empty($_POST['description'])) {
            $description_parts[] = "Mô tả công việc:\n" . trim($_POST['description']);
        }
        if (!empty($_POST['requirements'])) {
            $description_parts[] = "\nYêu cầu công việc:\n" . trim($_POST['requirements']);
        }
        if (!empty($_POST['benefits'])) {
            $description_parts[] = "\nQuyền lợi:\n" . trim($_POST['benefits']);
        }
        if (!empty($_POST['documents'])) {
            $description_parts[] = "\nDanh sách hồ sơ xin việc:\n" . trim($_POST['documents']);
        }
        // Thêm các thông tin khác vào description
        $description_parts[] = "\nNơi làm việc: " . trim($_POST['work_location'] ?? '');
        $description_parts[] = "Cấp bậc: " . trim($_POST['level'] ?? 'Nhân viên');
        $description_parts[] = "Số lượng: " . intval($_POST['quantity'] ?? 1);
        $description_parts[] = "Hình thức: " . trim($_POST['type'] ?? 'Toàn thời gian');
        $description_parts[] = "Kinh nghiệm: " . trim($_POST['experience'] ?? 'Không yêu cầu');
        $description_parts[] = "Mức lương: " . trim($_POST['salary'] ?? 'Thỏa thuận');
        $description_parts[] = "Ngành nghề: " . trim($_POST['industry'] ?? '');
        $description_parts[] = "Hạn chót nhận hồ sơ: " . trim($_POST['deadline'] ?? 'Không giới hạn');
        $description = implode("\n", $description_parts);
        
        if ($title === '') {
            $message = 'Vui lòng nhập chức danh tuyển dụng!';
            $message_type = 'danger';
        } else {
            // Luôn tự động tạo slug từ tiêu đề
            $slug = create_slug($title);

            if ($action === 'add') {
                // Bảng jobs không có industry, position. Có thể thêm sau nếu cần.
                $stmt = $conn->prepare("INSERT INTO jobs (title, branch, description, status) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $title, $branch, $description, $status);
                if ($stmt->execute()) {
                    $message = 'Thêm tin tuyển dụng thành công!';
                    $message_type = 'success';
                    log_recruitment_activity($conn, $_SESSION['admin_id'], "Thêm tin tuyển dụng: {$title}");
                    header('Location: recruitments.php?success=1');
                    exit;
                } else {
                    $message = 'Không thể thêm tin tuyển dụng: ' . $stmt->error;
                    $message_type = 'danger';
                }
                $stmt->close();
            } else {
                $stmt = $conn->prepare("UPDATE jobs SET title=?, branch=?, description=?, status=? WHERE id=?");
                $stmt->bind_param("ssssi", $title, $branch, $description, $status, $id);
                if ($stmt->execute()) {
                    $message = 'Cập nhật tin tuyển dụng thành công!';
                    $message_type = 'success';
                    log_recruitment_activity($conn, $_SESSION['admin_id'], "Cập nhật tin tuyển dụng ID: {$id}");
                    header('Location: recruitments.php?success=1');
                    exit;
                } else {
                    $message = 'Không thể cập nhật tin tuyển dụng: ' . $stmt->error;
                    $message_type = 'danger';
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            $message = 'Tin tuyển dụng không hợp lệ!';
            $message_type = 'danger';
        } else {
            $stmt = $conn->prepare("DELETE FROM jobs WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = 'Xóa tin tuyển dụng thành công!';
                $message_type = 'success';
                log_recruitment_activity($conn, $_SESSION['admin_id'], "Xóa tin tuyển dụng ID: {$id}");
                header('Location: recruitments.php?deleted=1');
                exit;
            } else {
                $message = 'Không thể xóa tin tuyển dụng: ' . $stmt->error;
                $message_type = 'danger';
            }
            $stmt->close();
        }
    }
}

if (isset($_GET['success'])) {
    $message = 'Thao tác thành công!';
    $message_type = 'success';
}

if (isset($_GET['deleted'])) {
    $message = 'Xóa tin tuyển dụng thành công!';
    $message_type = 'success';
}

$statsResult = $conn->query("
    SELECT
        COUNT(*) AS total_jobs,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_jobs,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_jobs
    FROM jobs
");
$stats = $statsResult ? $statsResult->fetch_assoc() : ['total_jobs' => 0, 'open_jobs' => 0, 'closed_jobs' => 0];

$latestJobResult = $conn->query("SELECT title, created_at FROM jobs ORDER BY created_at DESC LIMIT 1");
$latestJob = $latestJobResult && $latestJobResult->num_rows > 0 ? $latestJobResult->fetch_assoc() : null;

$filter = isset($_GET['filter']) && in_array($_GET['filter'], ['open', 'closed']) ? $_GET['filter'] : 'all';
$jobs_query = "SELECT * FROM jobs";
if ($filter !== 'all') {
    $jobs_query .= " WHERE status = '" . $conn->real_escape_string($filter) . "'";
}
$jobs = $conn->query($jobs_query . " ORDER BY created_at DESC");

$edit_job = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM jobs WHERE id = {$edit_id} LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $edit_job = $result->fetch_assoc();

        // --- PARSE DESCRIPTION FOR EDIT FORM ---
        $description_content = $edit_job['description'] ?? '';
        $parsed_details = [
            'description' => '', 'requirements' => '', 'benefits' => '', 
            'documents' => '',
            'salary' => '', 'quantity' => '1', 'deadline' => '',
            'level' => '', 'type' => '', 'experience' => '', 'industry' => ''
        ];

        $lines = explode("\n", $description_content);
        $current_section = null;
        $description_parts = []; $requirements_parts = []; $benefits_parts = [];
        $documents_parts = [];

        foreach ($lines as $line) {
            $trimmed_line = trim($line);
            if (empty($trimmed_line)) continue;

            if (stripos($trimmed_line, 'Mô tả công việc:') === 0) {
                $current_section = 'description';
                $content = trim(substr($trimmed_line, strlen('Mô tả công việc:')));
                if (!empty($content)) $description_parts[] = $content;
            } elseif (stripos($trimmed_line, 'Yêu cầu:') === 0 || stripos($trimmed_line, 'Yêu cầu công việc:') === 0) {
                $current_section = 'requirements';
                $content = trim(preg_replace('/^Yêu cầu( công việc)?:/i', '', $trimmed_line));
                if (!empty($content)) $requirements_parts[] = $content;
            } elseif (stripos($trimmed_line, 'Phúc lợi:') === 0 || stripos($trimmed_line, 'Quyền lợi:') === 0) {
                $current_section = 'benefits';
                $content = trim(preg_replace('/^(Phúc lợi|Quyền lợi):/i', '', $trimmed_line));
                if (!empty($content)) $benefits_parts[] = $content;
            } elseif (stripos($trimmed_line, 'Danh sách hồ sơ xin việc:') === 0 || stripos($trimmed_line, 'Danh sách hồ sơ:') === 0) {
                $current_section = 'documents';
                $content = trim(preg_replace('/^Danh sách hồ sơ( xin việc)?:/i', '', $trimmed_line));
                if (!empty($content)) $documents_parts[] = $content;
            } elseif (stripos($trimmed_line, 'Nơi làm việc:') === 0) { $current_section = null;
            } elseif (stripos($trimmed_line, 'Mức lương:') === 0) { $current_section = null; $parsed_details['salary'] = trim(substr($trimmed_line, strlen('Mức lương:')));
            } elseif (stripos($trimmed_line, 'Số lượng:') === 0) { $current_section = null; $parsed_details['quantity'] = trim(substr($trimmed_line, strlen('Số lượng:')));
            } elseif (stripos($trimmed_line, 'Hạn nộp hồ sơ:') === 0 || stripos($trimmed_line, 'Hạn chót nhận hồ sơ:') === 0) { $current_section = null; $parsed_details['deadline'] = trim(preg_replace('/^Hạn (chót nhận|nộp) hồ sơ:/i', '', $trimmed_line));
            } elseif (stripos($trimmed_line, 'Cấp bậc:') === 0) { $current_section = null; $parsed_details['level'] = trim(substr($trimmed_line, strlen('Cấp bậc:')));
            } elseif (stripos($trimmed_line, 'Hình thức:') === 0 || stripos($trimmed_line, 'Hình thức làm việc:') === 0) { $current_section = null; $parsed_details['type'] = trim(str_replace(['Hình thức làm việc:', 'Hình thức:'], '', $trimmed_line));
            } elseif (stripos($trimmed_line, 'Kinh nghiệm:') === 0) { $current_section = null; $parsed_details['experience'] = trim(substr($trimmed_line, strlen('Kinh nghiệm:')));
            } elseif (stripos($trimmed_line, 'Ngành nghề:') === 0) { $current_section = null; $parsed_details['industry'] = trim(substr($trimmed_line, strlen('Ngành nghề:')));
            } elseif ($current_section === 'description') { $description_parts[] = $trimmed_line;
            } elseif ($current_section === 'requirements') { $requirements_parts[] = $trimmed_line;
            } elseif ($current_section === 'benefits') { $benefits_parts[] = $trimmed_line;
            } elseif ($current_section === 'documents') { $documents_parts[] = $trimmed_line;
            }
        }

        $parsed_details['description'] = implode("\n", $description_parts);
        $parsed_details['requirements'] = implode("\n", $requirements_parts);
        $parsed_details['benefits'] = implode("\n", $benefits_parts);
        $parsed_details['documents'] = implode("\n", $documents_parts);

        if (empty($parsed_details['description']) && empty($parsed_details['requirements']) && empty($parsed_details['benefits'])) {
            $parsed_details['description'] = $description_content;
        }
        
        $edit_job['parsed_details'] = $parsed_details;
    }
}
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
    <link rel="stylesheet" href="css/recruitments.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <div class="page-header-title">
                <h1><i class="fas fa-briefcase text-primary me-2"></i><span class="title-text">Quản Lý Tuyển Dụng</span></h1>
                <p class="mb-0 text-muted">Kiểm soát toàn bộ tin đăng và hồ sơ ứng viên trên một giao diện duy nhất.</p>
            </div>
            <div class="page-header-actions">
                <?php if ($edit_job): ?>
                    <a href="recruitments.php?new=1" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> <span>Thêm<span class="btn-back-text-full"> tin tuyển dụng</span></span>
                    </a>
                <?php else: ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jobModal">
                        <i class="fas fa-plus me-1"></i> <span>Thêm<span class="btn-back-text-full"> tin tuyển dụng</span></span>
                    </button>
                <?php endif; ?>
            </div>
        </div> 

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 table-filter-toolbar">
            <div class="btn-group filter-btn-group" role="group">
                <a href="recruitments.php" class="btn <?php echo ($filter ?? 'all') === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    Tất cả <span class="badge <?php echo ($filter ?? 'all') === 'all' ? 'bg-white text-primary' : 'bg-secondary'; ?> ms-1"><?php echo (int)($stats['total_jobs'] ?? 0); ?></span>
                </a>
                <a href="recruitments.php?filter=open" class="btn <?php echo ($filter ?? 'all') === 'open' ? 'btn-success fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-check-circle me-1"></i>Đang tuyển <span class="badge <?php echo ($filter ?? 'all') === 'open' ? 'bg-white text-success' : 'bg-secondary'; ?> ms-1"><?php echo (int)($stats['open_jobs'] ?? 0); ?></span>
                </a>
                <a href="recruitments.php?filter=closed" class="btn <?php echo ($filter ?? 'all') === 'closed' ? 'btn-secondary text-white fw-semibold' : 'btn-outline-secondary'; ?>">
                    <i class="far fa-times-circle me-1"></i>Đã đóng <span class="badge <?php echo ($filter ?? 'all') === 'closed' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo (int)($stats['closed_jobs'] ?? 0); ?></span>
                </a>
            </div>
            <div class="text-muted small filter-count-info">
                <i class="fas fa-briefcase me-1 text-primary"></i> Tổng số: <strong><?php echo (int)($stats['total_jobs'] ?? 0); ?></strong> tin tuyển dụng
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="col-id text-center"><i class="fas fa-hashtag me-1 text-muted"></i>ID</th>
                                <th class="col-job"><i class="fas fa-briefcase me-1 text-muted"></i>Công việc</th>
                                <th class="col-branch"><i class="fas fa-map-marker-alt me-1 text-muted"></i>Nơi làm việc</th>
                                <th class="col-status text-center"><i class="fas fa-toggle-on me-1 text-muted"></i>Trạng thái</th>
                                <th class="col-desc"><i class="fas fa-align-left me-1 text-muted"></i>Mô tả ngắn</th>
                                <th class="col-salary text-center"><i class="fas fa-money-bill-wave me-1 text-muted"></i>Lương</th>
                                <th class="col-date text-center"><i class="far fa-calendar-alt me-1 text-muted"></i>Ngày tạo</th>
                                <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jobs && $jobs->num_rows > 0): ?>
                                <?php while($job = $jobs->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Mã ID" class="col-id text-center">
                                            <span class="badge-id">#<?php echo $job['id']; ?></span>
                                        </td>
                                        <td data-label="Công việc" class="col-job">
                                            <p class="job-title mb-1"><?php echo htmlspecialchars($job['title']); ?></p>
                                            <p class="job-meta mb-0">
                                                <a href="../recruitment-detail.php?id=<?php echo $job['id']; ?>&preview=1" target="_blank" class="text-decoration-none text-muted small"><i class="fas fa-external-link-alt fa-xs me-1 text-primary"></i>Xem tin trên web</a>
                                            </p>
                                        </td>
                                        <td data-label="Nơi làm việc" class="col-branch">
                                            <span class="text-secondary small"><i class="fas fa-building fa-xs me-1 text-muted"></i><?php echo htmlspecialchars($job['branch'] ?? '—'); ?></span>
                                        </td>
                                        <td data-label="Trạng thái" class="col-status text-center">
                                            <span class="status-pill <?php echo $job['status'] === 'open' ? 'status-open' : 'status-closed'; ?>">
                                                <span class="status-dot"></span>
                                                <span><?php echo $job['status'] === 'open' ? 'Đang tuyển' : 'Đã đóng'; ?></span>
                                            </span>
                                        </td>
                                        <?php
                                            $job_salary = 'Thỏa thuận';
                                            $snippet_desc = '';
                                            if (!empty($job['description'])) {
                                                if (preg_match('/Mức lương:\s*([^\r\n]+)/i', $job['description'], $salary_m)) {
                                                    $val_s = trim($salary_m[1]);
                                                    if (!empty($val_s)) $job_salary = $val_s;
                                                }
                                                if (preg_match('/Mô tả công việc:\s*([\s\S]*?)(?=\n[A-ZÀ-Ỹa-zà-ỹ\s]+:|$)/u', $job['description'], $desc_m)) {
                                                    $snippet_desc = trim($desc_m[1]);
                                                }
                                                if (empty($snippet_desc)) {
                                                    $snippet_desc = trim($job['description']);
                                                }
                                            }
                                        ?>
                                        <td data-label="Mô tả" class="col-desc">
                                            <div class="description-snippet text-muted" title="<?php echo htmlspecialchars(strip_tags($snippet_desc)); ?>">
                                                <?php echo htmlspecialchars(strip_tags($snippet_desc)); ?>
                                            </div>
                                        </td>
                                        <td data-label="Lương" class="col-salary text-center">
                                            <span class="badge bg-light text-primary border px-2 py-1" style="font-size: 11.5px; font-weight: 600;"><?php echo htmlspecialchars($job_salary); ?></span>
                                        </td>
                                        <td data-label="Ngày tạo" class="col-date text-center">
                                            <div class="table-date-cell">
                                                <span class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($job['created_at'])); ?></span>
                                                <span class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i', strtotime($job['created_at'])); ?></span>
                                            </div>
                                        </td>
                                        <td data-label="Thao tác" class="col-actions text-end pe-3">
                                            <div class="d-inline-flex gap-1 justify-content-end">
                                                <a href="?edit=<?php echo $job['id']; ?>" class="action-btn btn-edit" title="Sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" action="recruitments.php" class="d-inline delete-form m-0" data-item-type="tin tuyển dụng" data-item-title="<?php echo htmlspecialchars($job['title']); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $job['id']; ?>">
                                                    <button type="submit" class="action-btn btn-delete" title="Xóa" data-id="<?php echo $job['id']; ?>">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="p-0 border-0">
                                        <div class="empty-state-box">
                                            <div class="empty-icon">
                                                <i class="fas fa-briefcase"></i>
                                            </div>
                                            <div class="empty-title">Chưa có tin tuyển dụng nào</div>
                                            <div class="empty-desc">Hiện tại chưa có tin đăng tuyển dụng nào trong danh sách.</div>
                                            <div class="mt-3">
                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#jobModal">
                                                    <i class="fas fa-plus me-1"></i>Đăng tin mới
                                                </button>
                                            </div>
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

    <div class="modal fade" id="jobModal" tabindex="-1" aria-hidden="true"<?php if ($edit_job || isset($_GET['new'])): ?> data-auto-open="true"<?php endif; ?>>
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-<?php echo $edit_job ? 'edit' : 'plus-circle'; ?> me-2"></i>
                        <?php echo $edit_job ? 'Cập nhật tin tuyển dụng' : 'Thêm tin tuyển dụng mới'; ?>
                    </h5>
                    <?php if ($edit_job): ?>
                        <a href="recruitments.php" class="btn-close" aria-label="Đóng"></a>
                    <?php else: ?>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                        <input type="hidden" name="action" value="<?php echo $edit_job ? 'edit' : 'add'; ?>">
                        <?php if ($edit_job): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_job['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Chức danh (Tiêu đề) *</label>
                            <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($edit_job['title'] ?? ''); ?>" required placeholder="VD: Nhân viên Marketing">
                        </div>

                        <h6 class="mt-4 mb-3 text-primary border-bottom pb-2">Thông tin chung</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nơi làm việc (Chi nhánh)</label>
                                <input type="text" class="form-control" name="work_location" value="<?php echo htmlspecialchars($edit_job['branch'] ?? ''); ?>" placeholder="VD: TP. Hồ Chí Minh">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Cấp bậc</label>
                                <input type="text" class="form-control" name="level" value="<?php echo htmlspecialchars($edit_job['parsed_details']['level'] ?? ''); ?>" placeholder="VD: Nhân viên">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hình thức làm việc</label>
                                <input type="text" class="form-control" name="type" value="<?php echo htmlspecialchars($edit_job['parsed_details']['type'] ?? ''); ?>" placeholder="VD: Toàn thời gian">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kinh nghiệm</label>
                                <input type="text" class="form-control" name="experience" value="<?php echo htmlspecialchars($edit_job['parsed_details']['experience'] ?? ''); ?>" placeholder="VD: 1 năm">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ngành nghề</label>
                                <input type="text" class="form-control" name="industry" value="<?php echo htmlspecialchars($edit_job['parsed_details']['industry'] ?? ''); ?>" placeholder="VD: Vận Tải, Kho Vận">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mức lương</label>
                                <input type="text" class="form-control" name="salary" value="<?php echo htmlspecialchars($edit_job['parsed_details']['salary'] ?? ''); ?>" placeholder="VD: 15 - 20 triệu hoặc Thỏa thuận">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Số lượng</label>
                                <input type="number" class="form-control" name="quantity" value="<?php echo htmlspecialchars($edit_job['parsed_details']['quantity'] ?? '1'); ?>" min="1">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Hạn chót nhận hồ sơ</label>
                                <input type="date" class="form-control" name="deadline" value="<?php echo htmlspecialchars($edit_job['parsed_details']['deadline'] ?? ''); ?>">
                            </div>
                        </div>

                        <h6 class="mt-4 mb-3 text-primary border-bottom pb-2">Nội dung chi tiết</h6>
                        <?php
                        $default_req = "- Tốt nghiệp THPT;\n\n- Biết sử dụng máy tính;\n\n- 18 – 40 tuổi;\n\n- Sức khỏe tốt;";
                        $default_docs = "- Đơn xin việc;\n\n- Sơ yếu lý lịch;\n\n- Hình 3 x 4;\n\n- CMND/ CCCD/ Giấy Thông Báo Mã Định Danh Cá Nhân;\n\n- Bằng Cấp 3\n\n- Giấy Khám Sức Khoẻ;";
                        ?>
                        <div class="mb-3">
                            <label class="form-label">Mô tả công việc (chi tiết)</label>
                            <textarea class="form-control" name="description" rows="4" placeholder="- Gạch đầu dòng các mô tả..."><?php echo htmlspecialchars($edit_job['parsed_details']['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Yêu cầu công việc</label>
                            <textarea class="form-control" name="requirements" rows="6"><?php echo htmlspecialchars($edit_job ? ($edit_job['parsed_details']['requirements'] ?? '') : $default_req); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quyền lợi</label>
                            <textarea class="form-control" name="benefits" rows="4" placeholder="Mỗi dòng 1 quyền lợi (VD: Bảo hiểm theo quy định)"><?php echo htmlspecialchars($edit_job['parsed_details']['benefits'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Danh sách hồ sơ xin việc</label>
                            <textarea class="form-control" name="documents" rows="8"><?php echo htmlspecialchars($edit_job ? ($edit_job['parsed_details']['documents'] ?? '') : $default_docs); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Trạng thái</label>
                            <select class="form-select" name="status">
                                <option value="published" <?php echo ($edit_job['status'] ?? 'open') === 'open' ? 'selected' : ''; ?>>Đang tuyển (Published)</option>
                                <option value="draft" <?php echo ($edit_job['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Đã đóng (Draft)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer" style="border-top: 1px solid #e5e7eb; padding: 16px 24px;">
                        <?php if ($edit_job): ?>
                            <a href="recruitments.php" class="btn btn-secondary">Đóng</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-<?php echo $edit_job ? 'save' : 'plus'; ?> me-1"></i>
                            <?php echo $edit_job ? 'Cập nhật' : 'Thêm mới'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

        <!-- Form ẩn phục vụ xóa tin tuyển dụng qua popup xác nhận chung -->
        <form method="POST" id="deleteForm" class="d-none">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteJobId">
        </form>

        <script src="js/recruitments.js?v=<?php echo time(); ?>"></script>
</body>
</html>
