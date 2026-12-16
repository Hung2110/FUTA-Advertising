<?php
/**
 * Dynamic XML Sitemap Generator for FUTA Advertising
 * Được ánh xạ tại /sitemap.xml thông qua .htaccess (Apache) và web.config (IIS)
 * Toàn bộ URL sử dụng đường dẫn thân thiện hiển thị tên trang (không hiện đuôi .php).
 */
header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow', true);

require_once __DIR__ . '/includes/seo_helper.php';

$xmlEscape = function ($str) {
    return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

$formatDate = function ($dateStr = null, $filePath = null) {
    if (!empty($dateStr)) {
        $ts = strtotime($dateStr);
        if ($ts !== false) {
            return date('Y-m-d', $ts);
        }
    }
    if (!empty($filePath) && file_exists($filePath)) {
        return date('Y-m-d', filemtime($filePath));
    }
    return date('Y-m-d');
};

$staticPages = [
    ['path' => '',                     'file' => 'index.php',            'changefreq' => 'daily',   'priority' => '1.0'],
    ['path' => 'gioi-thieu',           'file' => 'about.php',            'changefreq' => 'monthly', 'priority' => '0.8'],
    ['path' => 'quang-cao-tren-xe',    'file' => 'ads-car.php',          'changefreq' => 'weekly',  'priority' => '0.9'],
    ['path' => 'xe-tuyen-lien-tinh',   'file' => 'xe-tuyen.php',         'changefreq' => 'weekly',  'priority' => '0.85'],
    ['path' => 'xe-buyt-noi-o',        'file' => 'xe-buyt.php',          'changefreq' => 'weekly',  'priority' => '0.85'],
    ['path' => 'xe-trung-chuyen',      'file' => 'xe-trung-chuyen.php',  'changefreq' => 'weekly',  'priority' => '0.85'],
    ['path' => 'quang-cao-tram-dung',  'file' => 'QC-tram-dung.php',     'changefreq' => 'weekly',  'priority' => '0.9'],
    ['path' => 'quang-cao-ky-thuat-so','file' => 'QC-ky-thuat-so.php',   'changefreq' => 'weekly',  'priority' => '0.9'],
    ['path' => 'tin-tuc',              'file' => 'news.php',             'changefreq' => 'daily',   'priority' => '0.85'],
    ['path' => 'du-an',                'file' => 'news.php',             'changefreq' => 'daily',   'priority' => '0.85'],
    ['path' => 'tuyen-dung',           'file' => 'recruitment.php',      'changefreq' => 'daily',   'priority' => '0.8'],
    ['path' => 'lien-he',              'file' => 'contact.php',          'changefreq' => 'monthly', 'priority' => '0.8'],
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

// 1. Các trang tĩnh chính
foreach ($staticPages as $page) {
    $loc = futa_absolute_url($page['path']);
    $lastmod = $formatDate(null, __DIR__ . '/' . $page['file']);
    echo "  <url>\n";
    echo "    <loc>" . $xmlEscape($loc) . "</loc>\n";
    echo "    <lastmod>" . $lastmod . "</lastmod>\n";
    echo "    <changefreq>" . $page['changefreq'] . "</changefreq>\n";
    echo "    <priority>" . $page['priority'] . "</priority>\n";
    echo "  </url>\n";
}

// 2. Các trang động từ cơ sở dữ liệu (Tin tức, Dự án, Tuyển dụng)
try {
    $dbFile = __DIR__ . '/db.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
    }

    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_errno) {
        // Bài viết tin tức đã xuất bản
        $postsResult = $conn->query("SELECT slug, title, image, created_at FROM posts WHERE status = 'published' AND slug IS NOT NULL AND slug != '' ORDER BY created_at DESC LIMIT 500");
        if ($postsResult) {
            while ($post = $postsResult->fetch_assoc()) {
                $loc = futa_absolute_url(futa_post_url($post['slug']));
                $lastmod = $formatDate($post['created_at']);
                echo "  <url>\n";
                echo "    <loc>" . $xmlEscape($loc) . "</loc>\n";
                echo "    <lastmod>" . $lastmod . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.75</priority>\n";
                if (!empty($post['image'])) {
                    echo "    <image:image>\n";
                    echo "      <image:loc>" . $xmlEscape(futa_absolute_url($post['image'])) . "</image:loc>\n";
                    if (!empty($post['title'])) {
                        echo "      <image:title>" . $xmlEscape($post['title']) . "</image:title>\n";
                    }
                    echo "    </image:image>\n";
                }
                echo "  </url>\n";
            }
        }

        // Dự án đã xuất bản
        $projectsResult = $conn->query("SELECT id, title, preview_image, created_at FROM projects WHERE status = 'published' ORDER BY created_at DESC LIMIT 500");
        if ($projectsResult) {
            while ($project = $projectsResult->fetch_assoc()) {
                $loc = futa_absolute_url(futa_project_url($project['id'], $project['title'] ?? ''));
                $lastmod = $formatDate($project['created_at']);
                echo "  <url>\n";
                echo "    <loc>" . $xmlEscape($loc) . "</loc>\n";
                echo "    <lastmod>" . $lastmod . "</lastmod>\n";
                echo "    <changefreq>monthly</changefreq>\n";
                echo "    <priority>0.75</priority>\n";
                if (!empty($project['preview_image'])) {
                    echo "    <image:image>\n";
                    echo "      <image:loc>" . $xmlEscape(futa_absolute_url($project['preview_image'])) . "</image:loc>\n";
                    if (!empty($project['title'])) {
                        echo "      <image:title>" . $xmlEscape($project['title']) . "</image:title>\n";
                    }
                    echo "    </image:image>\n";
                }
                echo "  </url>\n";
            }
        }

        // Tin tuyển dụng đang mở
        $jobsResult = $conn->query("SELECT id, title, created_at FROM jobs WHERE status = 'open' ORDER BY created_at DESC LIMIT 200");
        if ($jobsResult) {
            while ($job = $jobsResult->fetch_assoc()) {
                $loc = futa_absolute_url(futa_job_url($job['id'], $job['title'] ?? ''));
                $lastmod = $formatDate($job['created_at']);
                echo "  <url>\n";
                echo "    <loc>" . $xmlEscape($loc) . "</loc>\n";
                echo "    <lastmod>" . $lastmod . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.7</priority>\n";
                echo "  </url>\n";
            }
        }
    }
} catch (Throwable $e) {
    // Bỏ qua lỗi CSDL để sitemap tĩnh vẫn hợp lệ
}

echo "</urlset>\n";
