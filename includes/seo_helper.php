<?php
/**
 * SEO Helper - Quản lý URL thân thiện (Friendly URLs), Meta Tags, Open Graph,
 * Twitter Card, Canonical & JSON-LD Structured Data cho FUTA Advertising
 */

if (!defined('FUTA_BASE_PATH')) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $scriptDir = preg_replace('#/(admin|includes|api)(/.*)?$#i', '', $scriptDir);
    define('FUTA_BASE_PATH', ($scriptDir === '' || $scriptDir === '.') ? '/' : $scriptDir . '/');
}

if (!defined('FUTA_SITE_URL')) {
    $envSiteUrl = getenv('SITE_URL');
    if (!empty($envSiteUrl)) {
        define('FUTA_SITE_URL', rtrim($envSiteUrl, '/'));
    } else {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $isLocal = empty($host)
            || stripos($host, 'localhost') !== false
            || strpos($host, '127.0.0.1') === 0
            || strpos($host, '192.168.') === 0
            || strpos($host, '10.') === 0;

        if ($isLocal) {
            define('FUTA_SITE_URL', 'https://futaadvertising.vn');
        } else {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            define('FUTA_SITE_URL', $scheme . '://' . $host);
        }
    }
}

if (!function_exists('futa_slugify')) {
    /**
     * Chuyển tiêu đề tiếng Việt thành slug URL thân thiện không dấu.
     */
    function futa_slugify($text) {
        $text = html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'đ' => 'd',
            'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim($text, '-');
        return $text;
    }
}

if (!function_exists('futa_url')) {
    /**
     * Tạo đường dẫn nội bộ có hỗ trợ cả root domain lẫn thư mục con (VD: /FUTA_Advertising/).
     */
    function futa_url($path = '') {
        $path = trim((string)$path);
        if ($path === '' || $path === '/' || $path === 'index.php') {
            return FUTA_BASE_PATH;
        }
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }
        return FUTA_BASE_PATH . ltrim($path, '/');
    }
}

if (!function_exists('futa_post_url')) {
    function futa_post_url($slug) {
        return 'tin-tuc/' . rawurlencode(trim((string)$slug));
    }
}

if (!function_exists('futa_project_url')) {
    function futa_project_url($id, $title = '') {
        $id = intval($id);
        $slug = futa_slugify($title);
        return $slug !== '' ? ('du-an/' . $id . '-' . $slug) : ('du-an/' . $id);
    }
}

if (!function_exists('futa_job_url')) {
    function futa_job_url($id, $title = '') {
        $id = intval($id);
        $slug = futa_slugify($title);
        return $slug !== '' ? ('tuyen-dung/' . $id . '-' . $slug) : ('tuyen-dung/' . $id);
    }
}

if (!function_exists('futa_absolute_url')) {
    /**
     * Chuyển đổi đường dẫn tương đối thành URL tuyệt đối chuẩn SEO.
     */
    function futa_absolute_url($path = '') {
        $path = trim((string)$path);
        if ($path === '' || $path === '/' || $path === 'index.php') {
            return FUTA_SITE_URL . '/';
        }
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }
        return FUTA_SITE_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('futa_clean_meta_text')) {
    /**
     * Làm sạch HTML và rút gọn chuỗi cho thẻ meta description (mặc định tối đa 160 ký tự).
     */
    function futa_clean_meta_text($text, $maxLength = 160) {
        $clean = html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = preg_replace('/\s+/u', ' ', trim($clean));
        if (mb_strlen($clean, 'UTF-8') > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength - 3, 'UTF-8');
            $lastSpace = mb_strrpos($clean, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > ($maxLength * 0.6)) {
                $clean = mb_substr($clean, 0, $lastSpace, 'UTF-8');
            }
            $clean = rtrim($clean, " \t\n\r\0\x0B.,;:-") . '...';
        }
        return $clean;
    }
}

if (!function_exists('futa_get_clean_path_for_script')) {
    /**
     * Ánh xạ tên file PHP sang đường dẫn URL thân thiện mặc định.
     */
    function futa_get_clean_path_for_script($scriptName) {
        $map = [
            'index.php'              => '/',
            'about.php'              => 'gioi-thieu',
            'ads-car.php'            => 'quang-cao-tren-xe',
            'xe-tuyen.php'           => 'xe-tuyen-lien-tinh',
            'xe-buyt.php'            => 'xe-buyt-noi-o',
            'xe-trung-chuyen.php'    => 'xe-trung-chuyen',
            'QC-tram-dung.php'       => 'quang-cao-tram-dung',
            'QC-ky-thuat-so.php'     => 'quang-cao-ky-thuat-so',
            'news.php'               => 'tin-tuc',
            'recruitment.php'        => 'tuyen-dung',
            'contact.php'            => 'lien-he',
        ];
        return $map[$scriptName] ?? null;
    }
}

if (!function_exists('futa_redirect_legacy_php_url')) {
    /**
     * Tự động chuyển hướng 301 nếu người dùng hoặc công cụ tìm kiếm truy cập vào URL chứa đuôi .php
     * sang URL thân thiện hiển thị tên trang (không chạy cho POST hoặc chế độ preview từ admin).
     */
    function futa_redirect_legacy_php_url($canonicalPath = null) {
        if (headers_sent()) {
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        if (isset($_GET['preview']) && $_GET['preview'] == 1) {
            return;
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '';
        if (!preg_match('/\.php$/i', $requestPath)) {
            return;
        }

        $scriptName = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $targetClean = $canonicalPath;
        if ($targetClean === null || $targetClean === '') {
            $targetClean = futa_get_clean_path_for_script($scriptName);
        }
        if ($targetClean === null) {
            return;
        }

        // Tránh vòng lặp nếu đích vẫn có .php
        if (preg_match('/\.php(\?|$)/i', $targetClean)) {
            return;
        }

        $targetUrl = futa_url($targetClean);

        // Giữ lại các tham số truy vấn không phải tham số định tuyến (VD: success=1, search=...)
        $queryParams = $_GET;
        if ($scriptName === 'news_single.php') {
            unset($queryParams['slug'], $queryParams['id']);
        } elseif ($scriptName === 'project-detail.php' || $scriptName === 'recruitment-detail.php') {
            unset($queryParams['id']);
        } elseif ($scriptName === 'news.php') {
            // Nếu đích đã là /du-an thì bỏ type=project thừa
            if (trim($targetClean, '/') === 'du-an' && ($queryParams['type'] ?? '') === 'project') {
                unset($queryParams['type']);
            }
            if (strpos($targetClean, '?') !== false) {
                $existingQuery = parse_url($targetClean, PHP_URL_QUERY);
                parse_str($existingQuery ?: '', $existingParams);
                foreach (array_keys($existingParams) as $k) {
                    unset($queryParams[$k]);
                }
            }
        }

        if (!empty($queryParams)) {
            $separator = (strpos($targetUrl, '?') === false) ? '?' : '&';
            $targetUrl .= $separator . http_build_query($queryParams);
        }

        header('Location: ' . $targetUrl, true, 301);
        exit;
    }
}

if (!function_exists('futa_detect_canonical_url')) {
    /**
     * Xác định URL Canonical chuẩn cho trang hiện tại.
     */
    function futa_detect_canonical_url($canonicalPath = null) {
        if ($canonicalPath !== null && $canonicalPath !== '') {
            return futa_absolute_url($canonicalPath);
        }

        $scriptName = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $clean = futa_get_clean_path_for_script($scriptName);
        if ($clean !== null) {
            return futa_absolute_url($clean);
        }

        if ($scriptName === 'news_single.php' && !empty($_GET['slug'])) {
            return futa_absolute_url(futa_post_url($_GET['slug']));
        }
        if ($scriptName === 'project-detail.php' && !empty($_GET['id'])) {
            return futa_absolute_url(futa_project_url($_GET['id']));
        }
        if ($scriptName === 'recruitment-detail.php' && !empty($_GET['id'])) {
            return futa_absolute_url(futa_job_url($_GET['id']));
        }

        return FUTA_SITE_URL . '/';
    }
}

if (!function_exists('futa_build_seo_graph')) {
    /**
     * Tạo JSON-LD @graph chuẩn Schema.org (Organization/LocalBusiness, WebSite, WebPage, BreadcrumbList, và schema riêng của trang).
     */
    function futa_build_seo_graph($seoTitle, $seoDescription, $canonicalUrl, $seoImageUrl, $breadcrumbs = [], $pageSchemas = []) {
        $siteUrl = FUTA_SITE_URL . '/';
        $orgId = FUTA_SITE_URL . '/#organization';
        $websiteId = FUTA_SITE_URL . '/#website';
        $pageId = $canonicalUrl . '#webpage';

        $graph = [
            [
                '@type' => ['Organization', 'LocalBusiness'],
                '@id' => $orgId,
                'name' => 'CÔNG TY CP QUẢNG CÁO FUTA PHƯƠNG TRANG VIỆT NAM',
                'alternateName' => [
                    'FUTA Advertising',
                    'FUTA ADS',
                    'Quảng Cáo Phương Trang',
                    'Quảng Cáo FUTA'
                ],
                'url' => $siteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    '@id' => FUTA_SITE_URL . '/#logo',
                    'url' => futa_absolute_url('assets/images/logo/Advertising.png'),
                    'width' => 250,
                    'height' => 65,
                    'caption' => 'FUTA Advertising Logo'
                ],
                'image' => futa_absolute_url('assets/images/slideshow/TONG-HOP.png'),
                'description' => 'Đơn vị độc quyền khai thác quảng cáo trên toàn bộ hệ sinh thái Tập đoàn Phương Trang (FUTA Bus Lines, FUTA City Bus, FUTA Express, trạm dừng chân, phòng vé và màn hình kỹ thuật số toàn quốc).',
                'telephone' => '+84-1900-6912',
                'email' => 'futaadvertising@futa.vn',
                'priceRange' => '$$',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => '218 Đề Thám, Phường Bến Thành',
                    'addressLocality' => 'Thành phố Hồ Chí Minh',
                    'addressRegion' => 'Hồ Chí Minh',
                    'postalCode' => '700000',
                    'addressCountry' => 'VN'
                ],
                'geo' => [
                    '@type' => 'GeoCoordinates',
                    'latitude' => 10.767650,
                    'longitude' => 106.691540
                ],
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Vietnam'
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => '+84-1900-6912',
                    'contactType' => 'customer service',
                    'email' => 'futaadvertising@futa.vn',
                    'areaServed' => 'VN',
                    'availableLanguage' => ['Vietnamese', 'English', 'Chinese']
                ],
                'sameAs' => [
                    'https://www.youtube.com/@futaadvertisingofficial3494',
                    'https://www.linkedin.com/company/futa-advertising/',
                    'https://m.me/231050773432578'
                ]
            ],
            [
                '@type' => 'WebSite',
                '@id' => $websiteId,
                'url' => $siteUrl,
                'name' => 'FUTA Advertising',
                'alternateName' => 'FUTA ADS - Quảng Cáo Phương Trang',
                'publisher' => ['@id' => $orgId],
                'inLanguage' => 'vi-VN',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => FUTA_SITE_URL . '/tin-tuc?search={search_term_string}'
                    ],
                    'query-input' => 'required name=search_term_string'
                ]
            ],
            [
                '@type' => 'WebPage',
                '@id' => $pageId,
                'url' => $canonicalUrl,
                'name' => $seoTitle,
                'description' => $seoDescription,
                'isPartOf' => ['@id' => $websiteId],
                'about' => ['@id' => $orgId],
                'primaryImageOfPage' => [
                    '@type' => 'ImageObject',
                    'url' => $seoImageUrl
                ],
                'inLanguage' => 'vi-VN'
            ]
        ];

        if (!empty($breadcrumbs) && is_array($breadcrumbs)) {
            $itemListElement = [];
            $pos = 1;
            foreach ($breadcrumbs as $crumb) {
                if (empty($crumb['name'])) continue;
                $item = [
                    '@type' => 'ListItem',
                    'position' => $pos++,
                    'name' => $crumb['name']
                ];
                if (!empty($crumb['url'])) {
                    $item['item'] = futa_absolute_url($crumb['url']);
                }
                $itemListElement[] = $item;
            }
            if (!empty($itemListElement)) {
                $graph[] = [
                    '@type' => 'BreadcrumbList',
                    '@id' => $canonicalUrl . '#breadcrumb',
                    'itemListElement' => $itemListElement
                ];
            }
        }

        if (!empty($pageSchemas) && is_array($pageSchemas)) {
            foreach ($pageSchemas as $schema) {
                if (is_array($schema) && !empty($schema['@type'])) {
                    $graph[] = $schema;
                }
            }
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph
        ];
    }
}
