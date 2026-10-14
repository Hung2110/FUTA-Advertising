<?php
require_once 'auth_check.php';
$pageTitle = 'Quản Lý Tin Tức';

// --- Thông báo ---
$message = '';
$message_type = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') $message = 'Thêm bài viết thành công!';
    if ($_GET['success'] === 'updated') $message = 'Cập nhật bài viết thành công!';
    if ($_GET['success'] === 'deleted') $message = 'Xóa bài viết thành công!';
    $message_type = 'success';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'notfound') $message = 'Không tìm thấy bài viết.';
    $message_type = 'danger';
}

// --- Filter by Status ---
$filter = isset($_GET['filter']) && in_array($_GET['filter'], ['published', 'draft']) ? $_GET['filter'] : 'all';

// Lấy số lượng theo từng trạng thái để hiển thị badge
$status_counts_result = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as count_published,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as count_draft
    FROM posts
");
$status_counts = $status_counts_result ? $status_counts_result->fetch_assoc() : ['total' => 0, 'count_published' => 0, 'count_draft' => 0];

// --- Pagination Logic ---
$limit = 10; // Số bài viết trên mỗi trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$count_sql = "SELECT COUNT(*) as total FROM posts";
if ($filter !== 'all') {
    $count_sql .= " WHERE status = '" . $conn->real_escape_string($filter) . "'";
}
$total_posts_result = $conn->query($count_sql);
$total_posts_row = $total_posts_result ? $total_posts_result->fetch_assoc() : null;
$total_posts = $total_posts_row['total'] ?? 0;
$total_pages = max(1, ceil($total_posts / $limit));

// Lấy bài viết cho trang hiện tại
$posts_query = "SELECT p.*, u.fullname as author FROM posts p LEFT JOIN users u ON p.created_by = u.id";
if ($filter !== 'all') {
    $posts_query .= " WHERE p.status = '" . $conn->real_escape_string($filter) . "'";
}
$posts_query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$stmt_posts = $conn->prepare($posts_query);
$stmt_posts->bind_param("ii", $limit, $offset);
$stmt_posts->execute();
$posts = $stmt_posts->get_result();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | FUTA Advertising' : 'FUTA Advertising'; ?></title>
    <link rel="icon" href="../assets/images/logo/futa.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">

    <link rel="stylesheet" href="css/news.css?v=<?php echo time(); ?>">
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <div class="page-header">
        <div class="page-header-title">
            <h1><i class="fas fa-newspaper text-primary me-2"></i><span class="title-text">Quản Lý Tin Tức</span></h1>
            <p class="mb-0 text-muted">Quản lý, biên tập và xuất bản bài viết tin tức.</p>
        </div>
        <div class="page-header-actions">
            <a href="post-edit.php" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> <span>Thêm<span class="btn-back-text-full"> bài viết mới</span></span>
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
            <a href="news.php" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                Tất cả <span class="badge <?php echo $filter === 'all' ? 'bg-white text-primary' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['total'] ?? 0); ?></span>
            </a>
            <a href="news.php?filter=published" class="btn <?php echo $filter === 'published' ? 'btn-success fw-semibold' : 'btn-outline-secondary'; ?>">
                <i class="far fa-check-circle me-1"></i>Đã xuất bản <span class="badge <?php echo $filter === 'published' ? 'bg-white text-success' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['count_published'] ?? 0); ?></span>
            </a>
            <a href="news.php?filter=draft" class="btn <?php echo $filter === 'draft' ? 'btn-secondary text-white fw-semibold' : 'btn-outline-secondary'; ?>">
                <i class="far fa-file-alt me-1"></i>Bản nháp <span class="badge <?php echo $filter === 'draft' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo (int)($status_counts['count_draft'] ?? 0); ?></span>
            </a>
        </div>
        <div class="text-muted small filter-count-info">
            <i class="fas fa-newspaper me-1 text-primary"></i> Tổng số: <strong><?php echo number_format($status_counts['total'] ?? 0); ?></strong> bài viết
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
                            <th class="col-main text-start ps-2"><i class="far fa-newspaper me-1 text-muted"></i>Bài viết</th>
                            <th class="col-author text-center d-none d-md-table-cell"><i class="far fa-user me-1 text-muted"></i>Tác giả</th>
                            <th class="col-status text-center d-none d-md-table-cell"><i class="fas fa-toggle-on me-1 text-muted"></i>Trạng thái</th>
                            <th class="col-date text-center d-none d-md-table-cell"><i class="far fa-calendar-alt me-1 text-muted"></i>Ngày tạo</th>
                            <th class="col-actions text-end pe-3"><i class="fas fa-cog me-1 text-muted"></i>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($posts && $posts->num_rows): while($post = $posts->fetch_assoc()): 
                            // Xử lý ảnh đại diện: nếu có ảnh thì lấy đường dẫn, không có thì để trống
                            $post_img = '';
                            if (!empty($post['image'])) {
                                $img_val = trim($post['image']);
                                if (preg_match('/^https?:\/\//i', $img_val) || strpos($img_val, '../') === 0 || strpos($img_val, '/') === 0) {
                                    $post_img = $img_val;
                                } else {
                                    $post_img = '../' . $img_val;
                                }
                            }
                            $summary_text = !empty($post['excerpt']) ? trim(strip_tags($post['excerpt'])) : trim(strip_tags($post['content'] ?? ''));
                            $summary_text = preg_replace('/\s+/', ' ', $summary_text);
                            $preview_content = $post['content'] ?? '';
                            if (!empty($post['image'])) {
                                $clean_img = preg_quote(ltrim($post['image'], '/'), '/');
                                $preview_content = preg_replace('/^\s*(?:<p[^>]*>)?\s*<img[^>]+src=["\'](?:(?:\.\.\/)+|\/)?' . $clean_img . '["\'][^>]*>\s*(?:<\/p>)?/is', '', $preview_content);
                            }
                        ?>
                        <tr>
                            <td class="col-id text-center d-none d-md-table-cell">
                                <span class="badge-id">#<?php echo $post['id']; ?></span>
                            </td>
                            <td class="col-thumb text-center">
                                <?php if (!empty($post_img)): ?>
                                    <a href="javascript:void(0)" class="btn-view d-inline-block"
                                        data-bs-toggle="modal" data-bs-target="#viewPostModal"
                                        data-title="<?php echo htmlspecialchars($post['title']); ?>"
                                        data-author="<?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?>"
                                        data-created_at="<?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>"
                                        data-image="<?php echo htmlspecialchars($post_img); ?>"
                                        data-content="<?php echo htmlspecialchars($preview_content, ENT_QUOTES, 'UTF-8'); ?>"
                                        title="Xem ảnh & bài viết">
                                        <img src="<?php echo htmlspecialchars($post_img); ?>" alt="Ảnh bài viết" class="post-table-img" onerror="this.parentElement.outerHTML='<div class=\'post-table-img-placeholder\'><i class=\'far fa-image\'></i></div>';">
                                    </a>
                                <?php else: ?>
                                    <div class="post-table-img-placeholder" title="Không có ảnh">
                                        <i class="far fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="col-main ps-2 text-start">
                                <div class="min-w-0">
                                    <div class="post-title-text" title="<?php echo htmlspecialchars($post['title']); ?>"><?php echo htmlspecialchars($post['title']); ?></div>
                                    <?php $blog_url = "../news_single.php?slug=" . htmlspecialchars($post['slug']); ?>
                                    <div class="d-none d-md-flex align-items-center gap-2 mt-1 flex-wrap">
                                        <a href="<?php echo $blog_url; ?>" target="_blank" class="post-link-pill" title="/news/<?php echo htmlspecialchars($post['slug']); ?>">
                                            <i class="fas fa-link fa-xs text-primary"></i>
                                            <span class="text-truncate" style="max-width: 260px;">/news/<?php echo htmlspecialchars($post['slug']); ?></span>
                                            <i class="fas fa-external-link-alt fa-xs opacity-75"></i>
                                        </a>
                                        <?php if (!empty($summary_text)): ?>
                                            <span class="post-excerpt-snippet text-muted d-none d-xl-inline-block text-truncate" style="max-width: 320px;" title="<?php echo htmlspecialchars($summary_text); ?>">
                                                — <?php echo htmlspecialchars($summary_text); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <!-- Dòng thông tin bài post đầy đủ trên màn hình nhỏ (< 768px) -->
                                    <div class="d-md-none mt-1 d-flex align-items-center gap-2 flex-wrap post-mobile-meta">
                                        <span class="badge-id">#<?php echo $post['id']; ?></span>
                                        <span class="status-pill <?php echo $post['status']=='published' ? 'status-published' : 'status-draft'; ?>">
                                            <span class="status-dot"></span><?php echo $post['status']=='published' ? 'Đã xuất bản' : 'Bản nháp'; ?>
                                        </span>
                                        <span class="author-badge-sm">
                                            <i class="far fa-user me-1 text-primary"></i><?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?>
                                        </span>
                                        <span class="text-muted small" style="white-space: nowrap;">
                                            <i class="far fa-calendar-alt me-1"></i><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>
                                        </span>
                                        <div class="w-100 mt-1">
                                            <a href="<?php echo $blog_url; ?>" target="_blank" class="post-link-pill w-100" style="word-break: break-all;">
                                                <i class="fas fa-link fa-xs text-primary"></i>
                                                <span class="text-truncate">/news/<?php echo htmlspecialchars($post['slug']); ?></span>
                                                <i class="fas fa-external-link-alt fa-xs ms-auto opacity-75"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-author d-none d-md-table-cell text-center">
                                <span class="author-badge" title="Tác giả: <?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?>">
                                    <i class="far fa-user text-primary"></i>
                                    <span class="text-truncate"><?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?></span>
                                </span>
                            </td>
                            <td class="col-status d-none d-md-table-cell text-center">
                                <span class="status-pill <?php echo $post['status']=='published' ? 'status-published' : 'status-draft'; ?>">
                                    <span class="status-dot"></span>
                                    <span><?php echo $post['status']=='published' ? 'Đã xuất bản' : 'Bản nháp'; ?></span>
                                </span>
                            </td>
                            <td class="col-date d-none d-md-table-cell text-center">
                                <div class="table-date-cell">
                                    <div class="date-main"><i class="far fa-calendar-alt me-1 text-secondary opacity-75"></i><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></div>
                                    <div class="date-sub"><i class="far fa-clock me-1 text-muted opacity-75"></i><?php echo date('H:i', strtotime($post['created_at'])); ?></div>
                                </div>
                            </td>
                            <td class="col-actions text-end pe-3">
                                <div class="d-inline-flex gap-1 justify-content-end">
                                    <button type="button" class="action-btn btn-view" title="Xem trước"
                                        data-bs-toggle="modal" data-bs-target="#viewPostModal"
                                        data-title="<?php echo htmlspecialchars($post['title']); ?>"
                                        data-author="<?php echo htmlspecialchars($post['author'] ?? 'Admin'); ?>"
                                        data-created_at="<?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?>"
                                        data-image="<?php echo !empty($post_img) ? htmlspecialchars($post_img) : ''; ?>"
                                        data-content="<?php echo htmlspecialchars($preview_content, ENT_QUOTES, 'UTF-8'); ?>"
                                    ><i class="fas fa-eye"></i></button>
                                    <a href="post-edit.php?id=<?php echo $post['id']; ?>" class="action-btn btn-edit" title="Sửa"><i class="fas fa-edit"></i></a>
                                    <form method="POST" action="post-edit.php" class="d-inline delete-form m-0" data-item-type="bài viết" data-item-title="<?php echo htmlspecialchars($post['title']); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <button type="submit" formaction="post-edit.php" class="action-btn btn-delete" title="Xóa"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?> 
                        <tr>
                            <td colspan="7" class="p-0 border-0 text-center">
                                <div class="empty-state-box">
                                    <div class="empty-icon">
                                        <i class="fas fa-newspaper"></i>
                                    </div>
                                    <div class="empty-title">Chưa có bài viết nào</div>
                                    <div class="empty-desc">Hiện tại chưa có bài viết nào trong danh mục hoặc trạng thái này.</div>
                                    <div class="mt-3">
                                        <a href="post-edit.php" class="btn btn-sm btn-primary">
                                            <i class="fas fa-plus me-1"></i>Viết bài mới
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

    <!-- Modal Xem trước bài viết -->
    <div class="modal fade" id="viewPostModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalTitle">Xem trước bài viết</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h2 id="viewTitle" class="mb-3"></h2>
                    <p class="text-muted">
                        <span id="viewAuthor"></span> — <span id="viewCreatedAt"></span>
                    </p>
                    <div id="viewContent" class="ql-editor" style="min-height: 300px; padding: 0;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/news.js?v=<?php echo time(); ?>"></script>
</body>
</html>