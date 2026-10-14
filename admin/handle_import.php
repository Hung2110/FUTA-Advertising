<?php

// Import autoloader của Composer
require_once __DIR__ . '/../vendor/autoload.php';
require_once 'auth_check.php'; // Đã bao gồm db.php và session_start()

// Hàm ghi log hoạt động
function log_import_activity($conn, $action, $module) {
    if (isset($_SESSION['admin_id'])) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, module, ip) VALUES (?, ?, ?, ?)");
        $log_stmt->bind_param("isss", $_SESSION['admin_id'], $action, $module, $ip);
        $log_stmt->execute();
    }
}

function create_slug_from_import($string) {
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

/**
 * Trích xuất file word/document.xml từ file .docx bằng PHP thuần
 * Hoạt động 100% không cần bất kỳ extension nào (kể cả khi tắt ZipArchive)
 */
function extract_docx_xml_pure_php($filePath) {
    $fileSize = @filesize($filePath);
    if (!$fileSize || $fileSize < 22) {
        return false;
    }

    $fp = @fopen($filePath, 'rb');
    if (!$fp) {
        return false;
    }

    // 1. Tìm End of Central Directory (EOCD) signature PK\x05\x06 ở cuối file
    $seekPos = max(0, $fileSize - 65557);
    fseek($fp, $seekPos);
    $tail = fread($fp, $fileSize - $seekPos);

    $eocdPosInTail = strrpos($tail, "PK\x05\x06");
    if ($eocdPosInTail === false) {
        fclose($fp);
        return extract_docx_from_local_headers($filePath);
    }

    $eocdData = substr($tail, $eocdPosInTail + 4, 18);
    if (strlen($eocdData) < 16) {
        fclose($fp);
        return extract_docx_from_local_headers($filePath);
    }

    $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset', $eocdData);
    $cdOffset = $eocd['cdOffset'];
    $totalEntries = $eocd['totalEntries'];

    if ($cdOffset < 0 || $cdOffset > $fileSize) {
        fclose($fp);
        return extract_docx_from_local_headers($filePath);
    }

    fseek($fp, $cdOffset);

    $targetEntry = 'word/document.xml';
    $found = false;
    $targetCompression = 0;
    $targetCompSize = 0;
    $targetLocalOffset = 0;

    for ($i = 0; $i < $totalEntries; $i++) {
        $cdSig = fread($fp, 4);
        if ($cdSig !== "PK\x01\x02") {
            break;
        }

        $cdHeader = fread($fp, 42);
        if (strlen($cdHeader) < 42) break;

        $cdUnpacked = unpack(
            'vversion/vversionNeeded/vflag/vcompression/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vinterAttr/VexterAttr/VlocalOffset',
            $cdHeader
        );

        $nameLen = $cdUnpacked['nameLen'];
        $extraLen = $cdUnpacked['extraLen'];
        $commentLen = $cdUnpacked['commentLen'];

        $filename = ($nameLen > 0) ? fread($fp, $nameLen) : '';
        if ($extraLen > 0) fseek($fp, $extraLen, SEEK_CUR);
        if ($commentLen > 0) fseek($fp, $commentLen, SEEK_CUR);

        if ($filename === $targetEntry) {
            $found = true;
            $targetCompression = $cdUnpacked['compression'];
            $targetCompSize = $cdUnpacked['compSize'];
            $targetLocalOffset = $cdUnpacked['localOffset'];
            break;
        }
    }

    if (!$found) {
        fclose($fp);
        return extract_docx_from_local_headers($filePath);
    }

    // 2. Đọc dữ liệu từ Local Header
    fseek($fp, $targetLocalOffset);
    $localSig = fread($fp, 4);
    if ($localSig !== "PK\x03\x04") {
        fclose($fp);
        return extract_docx_from_local_headers($filePath);
    }

    $localHeader = fread($fp, 26);
    if (strlen($localHeader) < 26) {
        fclose($fp);
        return false;
    }

    $localUnpacked = unpack('vversion/vflag/vcompression/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', $localHeader);
    $localNameLen = $localUnpacked['nameLen'];
    $localExtraLen = $localUnpacked['extraLen'];

    // Bỏ qua local filename và extra field
    fseek($fp, $targetLocalOffset + 30 + $localNameLen + $localExtraLen);

    $compressedData = ($targetCompSize > 0) ? fread($fp, $targetCompSize) : '';
    fclose($fp);

    if (empty($compressedData)) {
        return '';
    }

    if ($targetCompression === 0) {
        return $compressedData; // Không nén
    } elseif ($targetCompression === 8) {
        if (function_exists('gzinflate')) {
            $unpacked = @gzinflate($compressedData);
            if ($unpacked !== false) return $unpacked;
        }
        if (function_exists('gzuncompress')) {
            $unpacked = @gzuncompress($compressedData);
            if ($unpacked !== false) return $unpacked;
        }
    }

    return false;
}

/**
 * Quét tuần tự Local File Headers trong trường hợp ZIP không có Central Directory chuẩn
 */
function extract_docx_from_local_headers($filePath) {
    $fp = @fopen($filePath, 'rb');
    if (!$fp) return false;

    while (!feof($fp)) {
        $sig = fread($fp, 4);
        if ($sig !== "PK\x03\x04") break;

        $header = fread($fp, 26);
        if (strlen($header) < 26) break;

        $unpacked = unpack('vversion/vflag/vcompression/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', $header);
        $compression = $unpacked['compression'];
        $compSize = $unpacked['compSize'];
        $nameLen = $unpacked['nameLen'];
        $extraLen = $unpacked['extraLen'];

        $filename = ($nameLen > 0) ? fread($fp, $nameLen) : '';
        if ($extraLen > 0) fseek($fp, $extraLen, SEEK_CUR);

        if ($filename === 'word/document.xml' && $compSize > 0) {
            $data = fread($fp, $compSize);
            fclose($fp);
            if ($compression === 0) return $data;
            if ($compression === 8 && function_exists('gzinflate')) {
                $unpacked = @gzinflate($data);
                if ($unpacked !== false) return $unpacked;
            }
            if ($compression === 8 && function_exists('gzuncompress')) {
                $unpacked = @gzuncompress($data);
                if ($unpacked !== false) return $unpacked;
            }
            return false;
        }

        if ($compSize > 0) {
            fseek($fp, $compSize, SEEK_CUR);
        } else {
            break;
        }
    }
    fclose($fp);
    return false;
}

/**
 * Trích xuất văn bản từ file Word (.docx)
 * Hỗ trợ đa tầng: PhpWord -> ZipArchive extension -> Pure PHP ZIP parser (không cần extension)
 */
function extract_text_from_docx($filePath) {
    // 1. Thử dùng PhpOffice\PhpWord nếu có cài đặt
    if (class_exists('\PhpOffice\PhpWord\IOFactory')) {
        try {
            $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
            $text = '';
            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if ($element instanceof \PhpOffice\PhpWord\Element\TextRun) {
                        foreach ($element->getElements() as $textElement) {
                            if ($textElement instanceof \PhpOffice\PhpWord\Element\Text) {
                                $text .= $textElement->getText() . ' ';
                            }
                        }
                    } elseif ($element instanceof \PhpOffice\PhpWord\Element\Text) {
                        $text .= $element->getText() . ' ';
                    }
                }
                $text .= "\n";
            }
            if (!empty(trim($text))) {
                return trim($text);
            }
        } catch (\Throwable $e) {
            // Tiếp tục fallback bên dưới
        }
    }

    $xmlData = '';

    // 2. Thử dùng ZipArchive nếu extension đã kích hoạt
    if (class_exists('ZipArchive')) {
        try {
            $zip = new ZipArchive();
            if ($zip->open($filePath) === true) {
                $xmlIndex = $zip->locateName('word/document.xml');
                if ($xmlIndex !== false) {
                    $xmlData = $zip->getFromIndex($xmlIndex);
                }
                $zip->close();
            }
        } catch (\Throwable $e) {
            $xmlData = '';
        }
    }

    // 3. Fallback: Đọc ZIP thuần bằng Pure PHP (Không cần extension ZipArchive!)
    if (empty($xmlData)) {
        $xmlData = extract_docx_xml_pure_php($filePath);
    }

    // 4. Nếu trích xuất được XML của document.xml
    if (!empty($xmlData)) {
        // Thay thế ngắt đoạn và xuống dòng trong Word XML
        $xmlData = preg_replace('/<\/w:p>/i', "\n", $xmlData);
        $xmlData = preg_replace('/<w:br[^>]*>/i', "\n", $xmlData);
        $xmlData = preg_replace('/<w:tab[^>]*>/i', "\t", $xmlData);

        // Bỏ tất cả các tag XML và giải mã thực thể HTML/XML
        $text = strip_tags($xmlData);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $trimmed = trim($text);
        if (!empty($trimmed)) {
            return $trimmed;
        }
    }

    throw new Exception("Không thể đọc nội dung file .docx. Vui lòng đảm bảo file không bị đặt mật khẩu bảo vệ.");
}

/**
 * Trích xuất văn bản từ file PDF
 * Hỗ trợ Smalot\PdfParser (nếu cài đặt) và trích xuất native từ text streams
 */
function extract_text_from_pdf($filePath) {
    // 1. Thử dùng Smalot\PdfParser nếu có cài đặt
    if (class_exists('\Smalot\PdfParser\Parser')) {
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            $content = $pdf->getText();
            if (!empty(trim($content))) {
                return trim($content);
            }
        } catch (\Throwable $e) {
            // Tiếp tục fallback
        }
    }

    // 2. Trích xuất text native từ file PDF
    $pdfData = @file_get_contents($filePath);
    if (empty($pdfData)) {
        throw new Exception("Không thể đọc nội dung file PDF.");
    }

    $resultText = '';
    
    // Tìm các luồng stream trong PDF
    if (preg_match_all('#stream[\r\n]+(.*?)[\r\n]+endstream#s', $pdfData, $streams)) {
        foreach ($streams[1] as $stream) {
            // Giải nén FlateDecode (zlib/gzuncompress) nếu stream bị nén
            $uncompressed = @gzuncompress($stream);
            $data = ($uncompressed !== false) ? $uncompressed : $stream;

            // Tìm các khối text lệnh BT ... ET
            if (preg_match_all('#BT[\r\n\s]+(.*?)[\r\n\s]+ET#s', $data, $textBlocks)) {
                foreach ($textBlocks[1] as $block) {
                    // Trích xuất text từ lệnh Tj: (Text) Tj
                    if (preg_match_all('#\((.*?)\)\s*Tj#s', $block, $matches)) {
                        foreach ($matches[1] as $m) {
                            $resultText .= stripcslashes($m) . ' ';
                        }
                        $resultText .= "\n";
                    }
                    // Trích xuất text từ mảng TJ: [(Text) 120 (Text2)] TJ
                    elseif (preg_match_all('#\[(.*?)\]\s*TJ#s', $block, $matches)) {
                        foreach ($matches[1] as $m) {
                            if (preg_match_all('#\((.*?)\)#s', $m, $parts)) {
                                foreach ($parts[1] as $p) {
                                    $resultText .= stripcslashes($p);
                                }
                                $resultText .= ' ';
                            }
                        }
                        $resultText .= "\n";
                    }
                }
            }
        }
    }

    // Fallback nếu không có khối BT/ET (PDF dạng text stream đơn giản)
    if (empty(trim($resultText))) {
        if (preg_match_all('#\((.*?)\)#s', $pdfData, $matches)) {
            foreach ($matches[1] as $m) {
                $cleaned = trim(stripcslashes($m));
                if (strlen($cleaned) > 1 && !preg_match('#^[0-9a-f]{8,}$#i', $cleaned)) {
                    $resultText .= $cleaned . "\n";
                }
            }
        }
    }

    $resultText = trim($resultText);
    if (empty($resultText)) {
        throw new Exception("Không thể trích xuất nội dung văn bản từ file PDF (có thể là file scan hoặc tài liệu dạng hình ảnh).");
    }

    return $resultText;
}

function parse_content_with_tags($content) {
    $data = [];
    // Tách nội dung dựa trên các tag [TAG]
    $parts = preg_split('/\[([A-Z_]+)\]/', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

    if (count($parts) < 2) { // Nếu không có tag nào, dùng quy ước cũ
        $lines = explode("\n", trim($content));
        $data['TITLE'] = array_shift($lines);
        $data['CONTENT'] = implode("\n", $lines);
        return $data;
    }

    for ($i = 0; $i < count($parts); $i += 2) {
        $data[strtoupper($parts[$i])] = trim($parts[$i + 1] ?? '');
    }
    return $data;
}

if (isset($_POST["submit"])) {
    $importType = $_POST['import_type'] ?? 'project'; // 'project' hoặc 'posts'

    // 1. Kiểm tra file có được tải lên không
    if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['import_message'] = "Lỗi khi tải file lên. Vui lòng thử lại. Mã lỗi: " . ($_FILES['fileToUpload']['error'] ?? 'unknown');
        $_SESSION['import_message_type'] = 'danger';
        header('Location: import.php?type=' . $importType); exit();
    }

    $file = $_FILES['fileToUpload'];
    $filePath = $file["tmp_name"];
    $fileName = basename($file["name"]);
    $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // --- 2. Kiểm tra bảo mật file ---
    $allowed_extensions = ['docx', 'pdf'];
    $allowed_mime_types = [
        'pdf' => [
            'application/pdf',
            'application/x-pdf',
            'application/acrobat',
            'applications/vnd.pdf',
            'text/pdf',
            'text/x-pdf'
        ],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip',
            'application/octet-stream',
            'application/x-zip-compressed'
        ]
    ];

    // Kiểm tra extension
    if (!in_array($fileType, $allowed_extensions)) {
        $_SESSION['import_message'] = "Lỗi: Chỉ chấp nhận file .docx hoặc .pdf.";
        $_SESSION['import_message_type'] = 'danger';
        header('Location: import.php?type=' . $importType); exit();
    }

    // Kiểm tra MIME type thực tế của file (tương thích PHP 8.5+ không báo lỗi finfo_close)
    $mime_type = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $filePath);
        if (PHP_VERSION_ID < 80500) {
            finfo_close($finfo);
        }
    } elseif (function_exists('mime_content_type')) {
        $mime_type = mime_content_type($filePath);
    }

    $valid_mimes = $allowed_mime_types[$fileType] ?? [];
    if (!empty($mime_type) && !in_array($mime_type, $valid_mimes, true)) {
        $_SESSION['import_message'] = "Lỗi: Loại file không hợp lệ hoặc file bị hỏng (MIME: " . htmlspecialchars($mime_type) . "). Vui lòng chỉ tải lên file .docx hoặc .pdf chuẩn.";
        $_SESSION['import_message_type'] = 'danger';
        header('Location: import.php?type=' . $importType); exit();
    }

    $content = '';

    try {
        // Xử lý trích xuất file PDF
        if ($fileType === "pdf") {
            $content = extract_text_from_pdf($filePath);
        }
        // Xử lý trích xuất file Word (.docx)
        elseif ($fileType === "docx") {
            $content = extract_text_from_docx($filePath);
        }

        // --- Phân tích nội dung ---
        // Sử dụng hàm phân tích mới dựa trên tag [TAG]
        $parsed_data = parse_content_with_tags($content);

        $title = $parsed_data['TITLE'] ?? '';
        $body = $parsed_data['CONTENT'] ?? '';

        if (empty($title)) {
            $_SESSION['import_message'] = "Không thể trích xuất được tiêu đề từ file. Vui lòng kiểm tra lại định dạng file.";
            $_SESSION['import_message_type'] = 'danger';
            header('Location: import.php?type=' . $importType); exit();
        }
        
        // --- Lưu vào cơ sở dữ liệu ---
        $tableName = ($importType === 'project') ? 'projects' : 'posts';
        $admin_id = $_SESSION['admin_id'];

        if ($tableName === 'projects') {
            $client = $parsed_data['CLIENT'] ?? 'Chưa xác định'; // Lấy thông tin client
            $stmt = $conn->prepare("INSERT INTO projects (title, client, description, status, created_by, created_at) VALUES (?, ?, ?, 'draft', ?, NOW())");
            $stmt->bind_param("sssi", $title, $client, $body, $admin_id);
        } elseif ($tableName === 'posts') {
            $slug = create_slug_from_import($title);
            $excerpt = $parsed_data['EXCERPT'] ?? ''; // Lấy thông tin excerpt
            
            // Nếu excerpt trống, tự tạo từ 150 ký tự đầu của content
            if (empty($excerpt) && !empty($body)) {
                $excerpt = mb_substr($body, 0, 150) . '...';
            }

            $stmt = $conn->prepare("INSERT INTO posts (title, slug, excerpt, content, status, created_by, created_at) VALUES (?, ?, ?, ?, 'draft', ?, NOW())");
            $stmt->bind_param("ssssi", $title, $slug, $excerpt, $body, $admin_id);
        } else {
            $_SESSION['import_message'] = "Loại import không hợp lệ.";
            $_SESSION['import_message_type'] = 'danger';
            header('Location: import.php?type=' . $importType); exit();
        }

        if ($stmt->execute()) {
            // Ghi log hoạt động
            $log_action = "Import file '" . basename($_FILES["fileToUpload"]["name"]) . "' với tiêu đề: " . $title;
            log_import_activity($conn, $log_action, ucfirst($importType));

            $_SESSION['import_message'] = "Import thành công file <strong>" . htmlspecialchars(basename($_FILES["fileToUpload"]["name"])) . "</strong> với tiêu đề: <strong>" . htmlspecialchars($title) . "</strong>.";
            $_SESSION['import_message_type'] = 'success';
        } else {
            $_SESSION['import_message'] = "Lỗi khi lưu vào CSDL: " . $stmt->error;
            $_SESSION['import_message_type'] = 'danger';
        }

        $stmt->close();
        $conn->close();
        header('Location: import.php?type=' . $importType); exit();

    } catch (Exception $e) {
        $_SESSION['import_message'] = "Đã xảy ra lỗi khi xử lý file: " . $e->getMessage();
        $_SESSION['import_message_type'] = 'danger';
        header('Location: import.php?type=' . $importType); exit();
    }
} else {
    header('Location: import.php'); // Redirect nếu truy cập trực tiếp
    exit();
}
