<?php

declare(strict_types=1);

// Force Full Error Display & Shutdown Error Capture for Live Server Debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

set_exception_handler(function (Throwable $e) {
    if (!headers_sent()) {
        header('HTTP/1.1 200 OK');
    }
    echo "<div style='font-family:sans-serif; padding:20px; background:#fef2f2; border:2px solid #ef4444; color:#991b1b; border-radius:12px; margin:20px; z-index:999999; position:relative;'>";
    echo "<h2 style='margin-top:0;'>⚠️ Admin Server Exception</h2>";
    echo "<p><strong>Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . " (Line " . $e->getLine() . ")</p>";
    echo "<pre style='background:#fff; padding:10px; border-radius:6px; overflow:auto; max-height:300px; font-size:13px; color:#333;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
    exit;
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            header('HTTP/1.1 200 OK');
        }
        echo "<div style='font-family:sans-serif; padding:20px; background:#fef2f2; border:2px solid #ef4444; color:#991b1b; border-radius:12px; margin:20px; z-index:999999; position:relative;'>";
        echo "<h2 style='margin-top:0;'>⚠️ Admin Server Fatal Error</h2>";
        echo "<p><strong>Message:</strong> " . htmlspecialchars($error['message']) . "</p>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($error['file']) . " (Line " . $error['line'] . ")</p>";
        echo "</div>";
    }
});

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../models/ContentModel.php';
require_once __DIR__ . '/../models/Blog.php';
require_once __DIR__ . '/../models/BlogCategory.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/PersonalPhotoModel.php';

session_start();

// Initialize models early so they are available for request handling logic
$content = new ContentModel();
$blogModel = new Blog();
$categoryModel = new BlogCategory();
$userModel = new UserModel();
$photoModel = new PersonalPhotoModel();

$loggedIn = $_SESSION['admin_logged_in'] ?? false;
$module = $_GET['module'] ?? 'dashboard';

if ($loggedIn) {
    $userRole = $_SESSION['user_role'] ?? 'author';
    if ($module !== 'dashboard' && !$userModel->isModuleAllowed($userRole, $module)) {
        flash('admin_error', 'Access Restricted: Your role (' . ucfirst(str_replace('_', ' ', $userRole)) . ') does not have permission to access the ' . ucfirst(str_replace('_', ' ', $module)) . ' module.');
        redirect('/admin/index.php?module=dashboard');
    }
}

if ($loggedIn && $module === 'seminar' && isset($_GET['export'])) {
    $seminarId = max(1, (int)($_GET['seminar_id'] ?? 1));
    $seminarExport = $content->getSeminarById($seminarId);
    if (!$seminarExport) {
        http_response_code(404);
        exit('Seminar not found.');
    }
    $registrationRows = $content->allSeminarRegistrations($seminarId);
    $headers = ['Registration Code', 'Full Name', 'Mobile', 'Email', 'City / State', 'Occupation', 'Fee', 'Transaction ID', 'Status', 'Registered At', 'Notes', 'Payment Screenshot'];
    $exportRows = [$headers];
    foreach ($registrationRows as $row) {
        $exportRows[] = [
            (string)($row['registration_code'] ?? ''), (string)($row['full_name'] ?? ''), (string)($row['phone'] ?? ''),
            (string)($row['email'] ?? ''), (string)($row['city_state'] ?? ''), (string)($row['occupation'] ?? ''),
            number_format((float)($row['amount'] ?? 0), 2, '.', ''), (string)($row['transaction_id'] ?? ''),
            (string)($row['status'] ?? ''), (string)($row['created_at'] ?? ''),
            (string)($row['notes'] ?? ''), (string)($row['payment_screenshot'] ?? ''),
        ];
    }

    if ($_GET['export'] === 'xlsx') {
        if (!class_exists(ZipArchive::class)) {
            http_response_code(500);
            exit('XLSX export requires the PHP Zip extension.');
        }
        $xmlEscape = static fn($value) => htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $columnName = static function (int $number): string {
            $name = '';
            while ($number > 0) { $number--; $name = chr(65 + ($number % 26)) . $name; $number = intdiv($number, 26); }
            return $name;
        };
        $sheetRows = '';
        foreach ($exportRows as $rowIndex => $rowValues) {
            $cells = '';
            foreach ($rowValues as $columnIndex => $value) {
                $reference = $columnName($columnIndex + 1) . ($rowIndex + 1);
                $cells .= '<c r="' . $reference . '" t="inlineStr"><is><t xml:space="preserve">' . $xmlEscape($value) . '</t></is></c>';
            }
            $sheetRows .= '<row r="' . ($rowIndex + 1) . '">' . $cells . '</row>';
        }
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheetRows . '</sheetData></worksheet>';
        $bookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Registrations" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $typesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $bookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>';
        $tempXlsx = tempnam(sys_get_temp_dir(), 'seminar-xlsx-');
        $zip = new ZipArchive();
        if ($tempXlsx === false || $zip->open($tempXlsx, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            http_response_code(500);
            exit('Could not build the Excel file.');
        }
        $zip->addFromString('[Content_Types].xml', $typesXml);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $bookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $bookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
        $filename = 'seminar-' . $seminarId . '-registrations.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tempXlsx));
        readfile($tempXlsx);
        unlink($tempXlsx);
        exit;
    }

    if ($_GET['export'] === 'pdf') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Seminar registrations</title><style>@page{size:landscape;margin:10mm}body{font:11px Arial,sans-serif;color:#183b30;margin:24px}h1{font-size:22px}p{color:#555}.actions{margin:16px 0}button{padding:9px 16px;background:#176b50;color:white;border:0;border-radius:5px;font-weight:bold}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccd5ce;padding:7px;text-align:left;vertical-align:top}th{background:#e9f0e9}@media print{.actions{display:none}body{margin:10mm}tr{break-inside:avoid}}</style>';
        echo '<h1>' . e($seminarExport['title'] ?? 'Seminar') . '</h1><p>' . e(($seminarExport['seminar_date'] ?? '') . ' ' . ($seminarExport['seminar_time'] ?? '')) . ' · ' . count($registrationRows) . ' registrations</p><div class="actions"><button onclick="window.print()">Print / Save as PDF</button></div><table><thead><tr>';
        foreach ($headers as $headerText) echo '<th>' . e($headerText) . '</th>';
        echo '</tr></thead><tbody>';
        foreach (array_slice($exportRows, 1) as $rowValues) {
            echo '<tr>';
            foreach ($rowValues as $value) echo '<td>' . e($value) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table><script>window.addEventListener("load",()=>window.print());</script></html>';
        exit;
    }
}

if (is_post()) {
    // Check if POST data was wiped due to exceeding post_max_size
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Uploaded file is too large for the server (exceeds PHP post_max_size limit). Please choose an image under 10MB or compress it.'
            ]);
            exit;
        } else {
            flash('admin_error', 'Uploaded file exceeds server post_max_size limit. Please choose a smaller image.');
            redirect('/admin/index.php?module=' . urlencode($module));
        }
    }

    verify_csrf();
    
    // AJAX Upload Media (Blogs, Events, Campaigns)
    if ($loggedIn && (($_POST['action'] ?? '') === 'upload_blog_media' || ($_POST['action'] ?? '') === 'upload_media')) {
        @ini_set('display_errors', '0');
        while (ob_get_level()) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_FILES['media_file']) || $_FILES['media_file']['error'] === UPLOAD_ERR_NO_FILE) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
            exit;
        }
        $subfolder = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['folder'] ?? 'blogs'))) ?: 'blogs';
        $err = '';
        $uploaded = upload_file($_FILES['media_file'], $err, $subfolder, 1200, 630);
        if ($uploaded) {
            $root = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
            $fullPath = $root . '/' . ltrim($uploaded, '/');
            $size = file_exists($fullPath) ? format_bytes((int)filesize($fullPath)) : '';
            echo json_encode([
                'success' => true,
                'path' => $uploaded,
                'url' => base_url($uploaded),
                'filename' => basename($uploaded),
                'folder' => $subfolder,
                'size' => $size,
                'date' => date('d M Y, H:i')
            ]);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => $err ?: 'Upload failed.']);
            exit;
        }
    }

    // Login Handling
    if (($_POST['action'] ?? '') === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $user = $userModel->findByEmail($email);
        
        if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            
            $userModel->updateLastLogin((int)$user['id']);
            $userModel->logAudit((int)$user['id'], 'User Login', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
            redirect('/admin/index.php');
        }
        flash('admin_error', 'Invalid login credentials or inactive account.');
        redirect('/admin/index.php');
    }
    
    // Logout Handling
    if (($_POST['action'] ?? '') === 'logout') {
        if (isset($_SESSION['user_id'])) {
            $userModel->logAudit((int)$_SESSION['user_id'], 'User Logout', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
        }
        unset($_SESSION['admin_logged_in']);
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
        unset($_SESSION['user_name']);
        session_destroy();
        redirect('/admin/index.php');
    }

    // Archive Visitor Logs Action (Super Admin & Admin)
    if ($loggedIn && ($_POST['action'] ?? '') === 'archive_visitor_logs') {
        if (!is_role('admin') && !is_role('super_admin')) {
            flash('admin_error', 'Access Restricted: Only Admin / Super Admin can archive visitor logs.');
            redirect('/admin/index.php?module=settings');
        }
        $res = $content->archiveAndResetVisitors();
        if (!empty($res['status'])) {
            if (isset($_SESSION['user_id'])) {
                $userModel->logAudit((int)$_SESSION['user_id'], 'Archived Visitor Logs (' . ($res['archived_count'] ?? 0) . ' rows)', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
            }
            flash('admin_success', $res['message'] ?? 'Visitor logs archived successfully.');
        } else {
            flash('admin_error', $res['message'] ?? 'Failed to archive visitor logs.');
        }
        redirect('/admin/index.php?module=settings');
    }

    // Delete Contact Action
    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_contact') {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $content->deleteContact($id)) {
            flash('admin_success', 'Contact inquiry deleted successfully.');
        } else {
            flash('admin_error', 'Failed to delete contact inquiry.');
        }
        redirect('/admin/index.php?module=contacts');
    }

    // Video Management Actions (Admin & Super Admin)
    if ($loggedIn && (($_POST['action'] ?? '') === 'save_video' || ($_POST['action'] ?? '') === 'delete_video')) {
        verify_csrf();
        require_once __DIR__ . '/../models/VideoModel.php';
        $videoModel = new VideoModel();
        
        if ($_POST['action'] === 'save_video') {
            $id = (int)($_POST['id'] ?? 0);
            $videoData = [
                'title' => trim($_POST['title'] ?? ''),
                'youtube_url' => trim($_POST['youtube_url'] ?? ''),
                'category' => trim($_POST['category'] ?? 'General'),
                'description' => trim($_POST['description'] ?? ''),
                'duration' => trim($_POST['duration'] ?? '05:00'),
                'thumbnail' => trim($_POST['thumbnail'] ?? ''),
                'is_featured' => !empty($_POST['is_featured']) ? 1 : 0,
                'status' => $_POST['status'] ?? 'active',
            ];
            if (!empty($videoData['title']) && !empty($videoData['youtube_url'])) {
                if ($id > 0) {
                    $videoModel->update($id, $videoData);
                    flash('admin_success', 'Video updated successfully.');
                } else {
                    $videoModel->create($videoData);
                    flash('admin_success', 'New YouTube video added successfully.');
                }
            } else {
                flash('admin_error', 'Title and YouTube URL are required.');
            }
        } elseif ($_POST['action'] === 'delete_video') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $videoModel->delete($id);
                flash('admin_success', 'Video deleted successfully.');
            }
        }
        redirect('/admin/index.php?module=videos');
    }

    // Blog CRUD (Role and Ownership Aware)
    if ($loggedIn && (($_POST['action'] ?? '') === 'create_blog' || ($_POST['action'] ?? '') === 'update_blog')) {
        $isEdit = $_POST['action'] === 'update_blog';
        $rawId = $_POST['id'] ?? 0;
        $id = is_numeric($rawId) ? (int)$rawId : trim((string)$rawId);
        
        $existing = null;
        if ($isEdit) {
            $existing = $blogModel->find($id);
            if (!$existing && !empty($id)) {
                $existing = $blogModel->find((string)$id);
            }
            if (!$existing) {
                flash('admin_error', 'Blog post not found.');
                redirect('/admin/index.php?module=blogs');
            }
            // Authors can only edit their own blogs
            if (!is_role('admin', 'super_admin') && is_role('author') && !empty($existing['author_id']) && (int)$existing['author_id'] !== (int)$_SESSION['user_id']) {
                http_response_code(403);
                exit('Unauthorized access: You do not own this blog post.');
            }
        }

        $rawCat = trim((string)($_POST['category_id'] ?? ''));
        $catId = 0;
        if ($rawCat !== '') {
            if (is_numeric($rawCat) && (int)$rawCat > 0) {
                $catId = (int)$rawCat;
            } else {
                $foundCat = $categoryModel->find($rawCat);
                if ($foundCat && !empty($foundCat['id']) && is_numeric($foundCat['id']) && (int)$foundCat['id'] > 0) {
                    $catId = (int)$foundCat['id'];
                } else {
                    $catId = $rawCat;
                }
            }
        }

        $blogData = [
            'title' => trim($_POST['title'] ?? ''),
            'category_id' => $catId,
            'is_doha_book' => (int)(($_POST['is_doha_book'] ?? '') === '1'),
            'excerpt' => clean_plain_text($_POST['excerpt'] ?? ''),
            'en_title' => trim($_POST['en_title'] ?? ''),
            'content' => $_POST['content'] ?? '',
            'author' => trim($_POST['author'] ?? $_SESSION['user_name']),
            'seo_title' => clean_plain_text($_POST['seo_title'] ?? ''),
            'meta_description' => clean_plain_text($_POST['meta_description'] ?? ''),
            'meta_keywords' => clean_plain_text($_POST['meta_keywords'] ?? ''),
            'canonical_url' => trim($_POST['canonical_url'] ?? ''),
        ];

        // Auto-generate English Title from Hindi title if left blank
        if (empty($blogData['en_title']) && !empty($blogData['title'])) {
            $blogData['en_title'] = transliterate_devanagari($blogData['title']);
        }

        $errors = [];
        if (empty($blogData['title'])) $errors[] = 'Title (Hindi) is required.';
        if (empty($blogData['content'])) $errors[] = 'Full Content is required.';
        if (empty($blogData['category_id']) && $blogData['category_id'] !== 0 && $blogData['category_id'] !== '0') $errors[] = 'Category is required. Please select a valid category from the dropdown.';
        $requestedBlogStatus = $_POST['status'] ?? 'pending';
        $hasFeaturedImage = !empty($_POST['existing_banner']) || !empty($_POST['featured_image']) || (!empty($_FILES['banner_image']) && ($_FILES['banner_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK);
        if (is_role('admin') && $requestedBlogStatus === 'published' && !$hasFeaturedImage) {
            $errors[] = 'A featured image is required before publishing a blog story.';
        }
        if ($isEdit && empty($id) && $id !== 0 && $id !== '0') $errors[] = 'Invalid blog ID.';

        if (empty($errors)) {
            $blogData['title'] = ps_decode_entities($blogData['title']);
            $blogData['en_title'] = ps_decode_entities($blogData['en_title']);
            $blogData['excerpt'] = ps_decode_entities($blogData['excerpt']);
            $blogData['content'] = ps_decode_entities($blogData['content']);
            $blogData['author'] = ps_decode_entities($blogData['author']);
            
            // Generate or manually set slug
            $slugInput = trim($_POST['slug'] ?? '');
            if (!empty($slugInput)) {
                $blogData['slug'] = $blogModel->normalizeSlug($slugInput, $isEdit ? $id : null);
            } else {
                $slugBase = !empty($blogData['en_title']) ? $blogData['en_title'] : transliterate_devanagari($blogData['title']);
                $blogData['slug'] = $blogModel->normalizeSlug($slugBase, $isEdit ? $id : null);
            }

            // Keep an explicitly entered display name even when no user profile exists.
            $authorInput = trim($_POST['author'] ?? '');
            if ($authorInput !== '' && $authorInput !== 'Super Admin') {
                $blogData['author'] = ps_decode_entities($authorInput);
            } elseif (is_role('super_admin') || ($_SESSION['user_role'] ?? '') === 'super_admin' || $authorInput === 'Super Admin') {
                $blogData['author'] = 'डॉ. प्रदीप सारंग';
            } elseif ($isEdit && !empty($existing['author']) && $existing['author'] !== 'Super Admin') {
                $blogData['author'] = $existing['author'];
            } else {
                $blogData['author'] = $_SESSION['user_name'] ?? 'डॉ. प्रदीप सारंग';
                if ($blogData['author'] === 'Super Admin') {
                    $blogData['author'] = 'डॉ. प्रदीप सारंग';
                }
            }
            $requestedStatus = $_POST['status'] ?? 'pending';

            if (is_role('admin')) {
                // Admin (Pradeep Sarang) can directly approve and publish
                $blogData['status'] = in_array($requestedStatus, ['draft', 'pending', 'published', 'rejected', 'archived'], true) ? $requestedStatus : 'published';
                $blogData['published_at'] = ($blogData['status'] === 'published') ? (!empty($_POST['published_at']) ? $_POST['published_at'] : date('Y-m-d H:i:s')) : null;
                $blogData['author_id'] = $isEdit ? ($existing['author_id'] ?: (int)$_SESSION['user_id']) : (int)$_SESSION['user_id'];
            } else {
                // Non-admin roles (including Super Admin and Authors):
                // Submitting as published automatically converts to pending for Admin (Pradeep Sarang) approval
                if ($requestedStatus === 'draft') {
                    $blogData['status'] = 'draft';
                    $blogData['published_at'] = null;
                } else {
                    $blogData['status'] = 'pending';
                    $blogData['published_at'] = null;
                }
                $blogData['author_id'] = $isEdit ? ($existing['author_id'] ?: (int)$_SESSION['user_id']) : (int)$_SESSION['user_id'];
            }

            if ($isEdit) {
                $blogData['updated_by'] = (int)$_SESSION['user_id'];
            } else {
                $blogData['created_by'] = (int)$_SESSION['user_id'];
                $blogData['updated_by'] = (int)$_SESSION['user_id'];
            }

            // File uploading for banner image & featured image (max 1200x630 responsive WebP)
            $bannerPath = trim((string)($_POST['existing_banner'] ?? ($_POST['featured_image'] ?? '')));
            if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['banner_image'], $errorUpload, 'blogs', 1200, 630);
                if ($uploaded) {
                    $bannerPath = $uploaded;
                } else {
                    flash('admin_error', 'Featured image upload failed: ' . $errorUpload);
                }
            }
            $blogData['banner_image'] = $bannerPath;
            $blogData['featured_image'] = $bannerPath;
            $blogData['og_image'] = !empty($blogData['og_image']) ? $blogData['og_image'] : $bannerPath;

            // Optional explicit OG Image (max 1200x630)
            if (isset($_FILES['og_image_file']) && $_FILES['og_image_file']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['og_image_file'], $errorUpload, 'seo', 1200, 630);
                if ($uploaded) {
                    $blogData['og_image'] = $uploaded;
                }
            }

            // Auto-generate SEO metadata if left blank
            $blogData = $blogModel->autoGenerateSeoMeta($blogData, $categoryModel);

            try {
                if ($isEdit) {
                    $blogModel->update($id, $blogData);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'Blog Updated: ' . $id, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    
                    // Trigger notification if submitted for review
                    if ($blogData['status'] === 'pending' && ($existing['status'] ?? '') !== 'pending') {
                        $admins = $userModel->all();
                        foreach ($admins as $adm) {
                            if ($adm['role'] === 'admin') {
                                $userModel->addNotification((int)$adm['id'], 'Blog Submission', 'Blog "' . $blogData['title'] . '" was submitted by ' . $_SESSION['user_name'] . ' for Admin approval.');
                            }
                        }
                    }

                    if ($blogData['status'] === 'pending') {
                        flash('admin_success', 'Blog article saved & submitted for Admin (Pradeep Sarang) approval.');
                    } else {
                        flash('admin_success', 'Blog article updated successfully.');
                    }
                } else {
                    $newBlogId = $blogModel->create($blogData);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'Blog Created: ' . $newBlogId, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    
                    if ($blogData['status'] === 'pending') {
                        $admins = $userModel->all();
                        foreach ($admins as $adm) {
                            if ($adm['role'] === 'admin') {
                                $userModel->addNotification((int)$adm['id'], 'Blog Submission', 'Blog "' . $blogData['title'] . '" was submitted by ' . $_SESSION['user_name'] . ' for Admin approval.');
                            }
                        }
                        flash('admin_success', 'Blog article created & submitted for Admin (Pradeep Sarang) approval.');
                    } else {
                        flash('admin_success', 'Blog article created and published by Admin.');
                    }
                    // Auto update sitemap.xml
                    ps_generate_sitemap($blogModel, $content);
                }
                if (is_role('admin', 'super_admin')) {
                    $settingsForAds = $content->getSettings();
                    $disabledArticleIds = array_values(array_filter(array_map('intval', explode(',', (string)($settingsForAds['ads_article_disabled_ids'] ?? '')))));
                    $articleLanguages = json_decode((string)($settingsForAds['ads_article_languages'] ?? '{}'), true);
                    if (!is_array($articleLanguages)) $articleLanguages = [];
                    $savedBlogId = (int)($isEdit ? $id : ($newBlogId ?? 0));
                    if ($savedBlogId > 0) {
                        $disabledArticleIds = array_values(array_diff($disabledArticleIds, [$savedBlogId]));
                        if (($_POST['article_ads_enabled'] ?? '1') !== '1') $disabledArticleIds[] = $savedBlogId;
                        $articleLanguage = in_array($_POST['ad_content_language'] ?? '', ['Hindi', 'Awadhi', 'Other'], true) ? $_POST['ad_content_language'] : (!empty($blogData['is_doha_book']) ? 'Awadhi' : 'Hindi');
                        $articleLanguages[(string)$savedBlogId] = $articleLanguage;
                        $content->updateSettings([
                            'ads_article_disabled_ids' => implode(',', array_unique($disabledArticleIds)),
                            'ads_article_languages' => json_encode($articleLanguages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ]);
                    }
                }
            } catch (Throwable $e) {
                $_SESSION['blog_form_draft'] = $_POST;
                flash('admin_error', 'Database error: ' . $e->getMessage());
                redirect('/admin/index.php?module=blogs&action=' . ($isEdit ? 'edit&edit_id=' . urlencode((string)$id) : 'create'));
            }
            redirect('/admin/index.php?module=blogs' . ($isEdit ? '&edit_id=' . urlencode((string)$id) : ''));
        } else {
            $_SESSION['blog_form_draft'] = $_POST;
            flash('admin_error', implode(' ', $errors));
            redirect('/admin/index.php?module=blogs&action=' . ($isEdit ? 'edit&edit_id=' . urlencode((string)$id) : 'create'));
        }
    }

    // Blog Deletion (Role and Ownership Aware)
    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_blog') {
        $id = (int)($_POST['id'] ?? 0);
        $existing = $blogModel->find($id);
        if ($existing) {
            if (is_role('author')) {
                if ((int)$existing['author_id'] !== (int)$_SESSION['user_id']) {
                    http_response_code(403);
                    exit('Unauthorized access: You do not own this blog post.');
                }
                if ($existing['status'] === 'published') {
                    flash('admin_error', 'Authors cannot delete published blog posts.');
                    redirect('/admin/index.php?module=blogs');
                }
            }
            try {
                $blogModel->delete($id);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Blog Deleted: ' . $id, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                ps_generate_sitemap($blogModel, $content);
                flash('admin_success', 'Blog deleted successfully.');
            } catch (Throwable $e) {
                flash('admin_error', 'Delete failed: ' . $e->getMessage());
            }
        }
        redirect('/admin/index.php?module=blogs');
    }

    // Category Creation / Update
    if ($loggedIn && (($_POST['action'] ?? '') === 'save_category' || ($_POST['action'] ?? '') === 'create_category' || ($_POST['action'] ?? '') === 'update_category')) {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if (empty($name)) {
            flash('admin_error', 'Category name is required.');
        } else {
            $finalSlug = $categoryModel->normalizeSlug(!empty($slug) ? $slug : $name, $id > 0 ? $id : null);
            try {
                if ($id > 0) {
                    $categoryModel->update($id, [
                        'name' => $name,
                        'slug' => $finalSlug,
                    ]);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'Category Updated: ' . $name . ' (ID: ' . $id . ')', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    flash('admin_success', 'Category "' . e($name) . '" updated successfully.');
                } else {
                    $newId = $categoryModel->create([
                        'name' => $name,
                        'slug' => $finalSlug,
                    ]);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'Category Created: ' . $name . ' (ID: ' . $newId . ')', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    flash('admin_success', 'Category "' . e($name) . '" created successfully.');
                }
            } catch (Throwable $e) {
                flash('admin_error', 'Database error: ' . $e->getMessage());
            }
        }
        redirect('/admin/index.php?module=categories');
    }

    // Category Deletion
    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_category') {
        verify_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $cat = $categoryModel->find($id);
        if ($cat) {
            try {
                $categoryModel->delete($id);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Category Deleted: ' . ($cat['name'] ?? $id), $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Category "' . e($cat['name']) . '" deleted successfully.');
            } catch (Throwable $e) {
                flash('admin_error', 'Delete failed: ' . $e->getMessage());
            }
        }
        redirect('/admin/index.php?module=categories');
    }

    if ($loggedIn && (($_POST['action'] ?? '') === 'create_timeline' || ($_POST['action'] ?? '') === 'update_timeline')) {
        $isEdit = $_POST['action'] === 'update_timeline';
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'entry_type' => trim($_POST['entry_type'] ?? 'yatra'),
            'category' => trim($_POST['category'] ?? 'social'),
            'year' => trim($_POST['year'] ?? ''),
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
        ];

        $imagePath = $_POST['existing_image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $errorUpload = '';
            $uploaded = upload_file($_FILES['image'], $errorUpload);
            if ($uploaded) {
                $imagePath = $uploaded;
            } else {
                flash('admin_error', 'Image upload failed: ' . $errorUpload);
            }
        }
        $data['image'] = $imagePath;

        if (empty($data['year']) || empty($data['title'])) {
            flash('admin_error', 'Year and Title are required.');
        } else {
            try {
                if ($isEdit) {
                    $content->updateTimeline($id, $data);
                    flash('admin_success', ($data['entry_type'] === 'award' ? 'Samman / Puraskar' : 'Seva Yatra') . ' entry updated successfully.');
                } else {
                    $content->createTimeline($data);
                    flash('admin_success', ($data['entry_type'] === 'award' ? 'Samman / Puraskar' : 'Seva Yatra') . ' entry added successfully.');
                }
            } catch (Throwable $e) {
                flash('admin_error', 'Entry error: ' . $e->getMessage());
            }
            redirect('/admin/index.php?module=timeline&filter_type=' . urlencode($data['entry_type']));
        }
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_timeline') {
        $id = (int)($_POST['id'] ?? 0);
        $filterType = trim($_POST['filter_type'] ?? 'all');
        try {
            $content->deleteTimeline($id);
            flash('admin_success', 'Entry deleted successfully.');
        } catch (Throwable $e) {
            flash('admin_error', 'Delete failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=timeline&filter_type=' . urlencode($filterType));
    }

    if ($loggedIn && (($_POST['action'] ?? '') === 'create_campaign' || ($_POST['action'] ?? '') === 'update_campaign')) {
        $isEdit = $_POST['action'] === 'update_campaign';
        $id = (int)($_POST['id'] ?? 0);
        $campaignData = [
            'title' => trim($_POST['title'] ?? ''),
            'en_title' => trim($_POST['en_title'] ?? ''),
            'excerpt' => trim($_POST['excerpt'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'goal_amount' => (float)($_POST['goal_amount'] ?? 0),
            'raised_amount' => (float)($_POST['raised_amount'] ?? 0),
            'status' => $_POST['status'] ?? 'active',
            'is_primary' => isset($_POST['is_primary']) && $_POST['is_primary'] == '1' ? 1 : 0,
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'category' => trim($_POST['category'] ?? 'unity'),
        ];

        if (empty($campaignData['title'])) {
            flash('admin_error', 'Title is required.');
        } else {
            $campaignData['slug'] = $content->normalizeCampaignSlug($campaignData['en_title'], $isEdit ? $id : null);
            $imagePath = $_POST['existing_image'] ?? '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['image'], $errorUpload);
                if ($uploaded) {
                    $imagePath = $uploaded;
                } else {
                    flash('admin_error', 'Image upload failed: ' . $errorUpload);
                }
            }
            $campaignData['image'] = $imagePath;

            try {
                if ($isEdit) {
                    $content->updateCampaign($id, $campaignData);
                    flash('admin_success', 'Campaign updated successfully.');
                } else {
                    $content->createCampaign($campaignData);
                    flash('admin_success', 'Campaign created successfully.');
                }
            } catch (Throwable $e) {
                flash('admin_error', 'Campaign error: ' . $e->getMessage());
            }
            redirect('/admin/index.php?module=campaigns');
        }
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'set_primary_campaign') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $content->setPrimaryCampaign($id);
            flash('admin_success', 'Campaign set as Primary Flagship Campaign.');
        } catch (Throwable $e) {
            flash('admin_error', 'Failed to set primary campaign: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=campaigns');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_campaign') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $content->deleteCampaign($id);
            flash('admin_success', 'Campaign deleted.');
        } catch (Throwable $e) {
            flash('admin_error', 'Delete failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=campaigns');
    }

    if ($loggedIn && (($_POST['action'] ?? '') === 'create_page' || ($_POST['action'] ?? '') === 'update_page')) {
        $isEdit = $_POST['action'] === 'update_page';
        $id = (int)($_POST['id'] ?? 0);
        $pageData = [
            'title' => trim($_POST['title'] ?? ''),
            'content' => $_POST['content'] ?? '',
            'meta_title' => trim($_POST['meta_title'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'language_code' => $_POST['language_code'] ?? 'en',
        ];

        if (empty($pageData['title'])) {
            flash('admin_error', 'Title is required.');
        } else {
            $pageData['slug'] = $content->normalizePageSlug($pageData['title'], $isEdit ? $id : null);
            try {
                if ($isEdit) {
                    $content->updatePage($id, $pageData);
                    flash('admin_success', 'Page updated successfully.');
                } else {
                    $content->createPage($pageData);
                    flash('admin_success', 'Page created successfully.');
                }
            } catch (Throwable $e) {
                flash('admin_error', 'Page CMS error: ' . $e->getMessage());
            }
            redirect('/admin/index.php?module=pages');
        }
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_page') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $content->deletePage($id);
            flash('admin_success', 'Page deleted.');
        } catch (Throwable $e) {
            flash('admin_error', 'Delete failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=pages');
    }

    if ($loggedIn && (($_POST['action'] ?? '') === 'create_event' || ($_POST['action'] ?? '') === 'update_event')) {
        $isEdit = $_POST['action'] === 'update_event';
        $id = (int)($_POST['id'] ?? 0);
        $eventData = [
            'title' => trim($_POST['title'] ?? ''),
            'event_date' => $_POST['event_date'] ?? date('Y-m-d'),
            'location' => trim($_POST['location'] ?? ''),
            'excerpt' => trim($_POST['excerpt'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'status' => $_POST['status'] ?? 'upcoming',
        ];
        $eventData['slug'] = $content->normalizeEventSlug($eventData['title'], $isEdit ? $id : null);
        $existingImage = $_POST['existing_image'] ?? '';
        $imagePath = $existingImage;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['image'], $errorUpload, 'events');
                if ($uploaded) {
                    $imagePath = $uploaded;
                } else {
                    flash('admin_error', 'Event image upload failed: ' . $errorUpload);
                }
            } else {
                $errCode = $_FILES['image']['error'];
                $errMsgs = [
                    1 => 'Selected image file is too large (exceeds server upload_max_filesize). Please choose a smaller image (under 2MB) or compress it.',
                    2 => 'Selected image file exceeds max form size limit.',
                    3 => 'File was only partially uploaded. Please try again.',
                    6 => 'Missing temporary upload folder on server.',
                    7 => 'Failed to write file to disk.',
                    8 => 'A PHP extension stopped the file upload.'
                ];
                flash('admin_error', $errMsgs[$errCode] ?? ('File upload error code ' . $errCode));
            }
        } elseif (isset($_POST['image_url']) && trim($_POST['image_url']) !== '' && trim($_POST['image_url']) !== $existingImage) {
            $imagePath = trim($_POST['image_url']);
        }

        $eventData['image'] = $imagePath;

        try {
            if ($isEdit) {
                $content->updateEvent($id, $eventData);
                flash('admin_success', 'Event updated successfully.');
                redirect('/admin/index.php?module=events&edit_id=' . $id);
            } else {
                $content->createEvent($eventData);
                flash('admin_success', 'Event created successfully.');
                redirect('/admin/index.php?module=events');
            }
        } catch (Throwable $e) {
            flash('admin_error', 'Event error: ' . $e->getMessage());
            redirect('/admin/index.php?module=events' . ($isEdit ? '&edit_id=' . $id : ''));
        }
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_event') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $content->deleteEvent($id);
            flash('admin_success', 'Event deleted.');
        } catch (Throwable $e) {
            flash('admin_error', 'Delete failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=events');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'create_gallery') {
        if (!empty($_FILES['images']['name'][0])) {
            $successCount = 0;
            $errors = [];
            $title = trim($_POST['title'] ?? '');

            foreach ($_FILES['images']['name'] as $i => $name) {
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];

                $errorUpload = '';
                $uploaded = upload_file($file, $errorUpload);
                if ($uploaded) {
                    try {
                        $content->createGallery(['title' => $title, 'image' => $uploaded]);
                        $successCount++;
                    } catch (Throwable $e) {
                        $errors[] = "Error saving $name: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Upload failed for $name: $errorUpload";
                }
            }

            if ($successCount > 0) flash('admin_success', "$successCount images successfully added to Gallery Bank.");
            if (!empty($errors)) flash('admin_error', implode(' ', $errors));
        } else {
            flash('admin_error', 'Please select one or more valid image files.');
        }
        redirect('/admin/index.php?module=gallery');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'update_donation_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'pending';
        try {
            $content->updateDonationStatus($id, $status);
            flash('admin_success', 'Donation status updated.');
        } catch (Throwable $e) {
            flash('admin_error', 'Update failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=donations');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'update_donation_settings') {
        $data = [
            'org_name' => trim($_POST['org_name'] ?? ''),
            'account_name' => trim($_POST['account_name'] ?? ''),
            'bank_name' => trim($_POST['bank_name'] ?? ''),
            'account_number' => trim($_POST['account_number'] ?? ''),
            'ifsc' => trim($_POST['ifsc'] ?? ''),
            'upi_id' => trim($_POST['upi_id'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'thank_you_msg' => trim($_POST['thank_you_msg'] ?? ''),
        ];

        $qrPath = $_POST['existing_qr'] ?? '';
        if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
            $errorUpload = '';
            $uploaded = upload_file($_FILES['qr_code'], $errorUpload, 'donations', 1000, 1000);
            if ($uploaded) {
                $qrPath = $uploaded;
            } else {
                flash('admin_error', 'QR upload failed: ' . $errorUpload);
            }
        }
        $data['qr_code'] = $qrPath;

        try {
            $content->updateDonationSettings($data);
            flash('admin_success', 'Donation settings updated.');
        } catch (Throwable $e) {
            flash('admin_error', 'Update failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=donation_settings');
    }

    if ($loggedIn && in_array(($_POST['action'] ?? ''), ['update_seminar_settings', 'save_seminar'], true)) {
        $qrPath = $_POST['existing_seminar_qr'] ?? '';
        if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
            $errorUpload = '';
            $uploaded = upload_file($_FILES['qr_code'], $errorUpload, 'seminars', 1000, 1000);
            if ($uploaded) {
                $qrPath = $uploaded;
            } else {
                flash('admin_error', 'QR upload failed: ' . $errorUpload);
            }
        }

        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'subtitle' => trim($_POST['subtitle'] ?? ''),
            'seminar_date' => trim($_POST['seminar_date'] ?? ''),
            'seminar_time' => trim($_POST['seminar_time'] ?? ''),
            'fee_amount' => (float)($_POST['fee_amount'] ?? 0),
            'meeting_link' => trim($_POST['meeting_link'] ?? ''),
            'meeting_platform' => trim($_POST['meeting_platform'] ?? 'Google Meet / Zoom'),
            'upi_id' => trim($_POST['upi_id'] ?? ''),
            'qr_code' => $qrPath,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        try {
            $seminarId = (int)($_POST['seminar_id'] ?? 0);
            $savedId = $content->saveSeminar($data, $seminarId > 0 ? $seminarId : null);
            if ($savedId === false) throw new RuntimeException('Could not save seminar.');
            flash('admin_success', $seminarId > 0 ? 'Seminar updated.' : 'Seminar created.');
        } catch (Throwable $e) {
            flash('admin_error', 'Update failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=seminar' . (!empty($savedId) ? '&seminar_id=' . (int)$savedId : ''));
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'update_seminar_registration_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? 'Pending');
        if ($id > 0 && $content->updateSeminarRegistrationStatus($id, $status)) {
            flash('admin_success', 'Registration status updated.');
        } else {
            flash('admin_error', 'Could not update registration status.');
        }
        redirect('/admin/index.php?module=seminar&seminar_id=' . (int)($_POST['seminar_id'] ?? 1));
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_seminar_registration') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $content->deleteSeminarRegistration($id)) {
            flash('admin_success', 'Registration deleted.');
        } else {
            flash('admin_error', 'Could not delete registration.');
        }
        redirect('/admin/index.php?module=seminar&seminar_id=' . (int)($_POST['seminar_id'] ?? 1));
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'update_settings') {
        if (!is_role('super_admin', 'admin')) {
            http_response_code(403);
            exit('Unauthorized access.');
        }

        $data = [
            'site_tagline' => trim($_POST['site_tagline'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'facebook' => trim($_POST['facebook'] ?? ''),
            'twitter' => trim($_POST['twitter'] ?? ''),
            'whatsapp' => trim($_POST['whatsapp'] ?? ''),
            'linkedin' => trim($_POST['linkedin'] ?? ''),
            'telegram' => trim($_POST['telegram'] ?? ''),
            'instagram' => trim($_POST['instagram'] ?? ''),
            'youtube' => trim($_POST['youtube'] ?? ''),
            'social_hashtags' => trim($_POST['social_hashtags'] ?? '#PradeepSarang #AwadhiLiterature #GreenGang'),
            'footer_text' => trim($_POST['footer_text'] ?? ''),

            // AUTHOR PROFILE & BIO CARD FIELDS
            'author_name' => trim($_POST['author_name'] ?? 'डॉ. प्रदीप सारंग'),
            'author_role' => trim($_POST['author_role'] ?? 'वरिष्ठ साहित्यकार एवं पर्यावरण कार्यकर्ता'),
            'author_location' => trim($_POST['author_location'] ?? 'ग्राम कमरावां, जिला बाराबंकी, उत्तर प्रदेश, भारत'),
            'author_badge' => trim($_POST['author_badge'] ?? 'साहित्यिक व जमीनी सरोकार'),
            'author_bio' => trim($_POST['author_bio'] ?? ''),
            'author_quote' => trim($_POST['author_quote'] ?? ''),
            'author_badges_list' => trim($_POST['author_badges_list'] ?? '40+ वर्ष साहित्य सेवा, ग्रीन गैंग संस्थापक'),
        ];
        foreach (['ads_enabled','ads_page_home','ads_page_literature_listing','ads_page_hindi_articles','ads_page_campaign_detail','ads_page_book_reader','ads_page_gallery','ads_page_video_details','ads_header_enabled','ads_footer_enabled','ads_left_gutter_enabled','ads_right_gutter_enabled','ads_in_article_enabled','ads_mobile_enabled','ads_sensitive_exclusion'] as $adToggle) {
            $data[$adToggle] = (($_POST[$adToggle] ?? '0') === '1') ? '1' : '0';
        }
        foreach (['ads_publisher_id','ads_header_slot','ads_footer_slot','ads_left_slot','ads_right_slot','ads_in_article_slot'] as $adText) {
            $data[$adText] = trim((string)($_POST[$adText] ?? ''));
        }
        $data['ads_publisher_id'] = preg_replace('/^ca-/', '', $data['ads_publisher_id']);
        $adsTxtContent = trim((string)($_POST['ads_txt_content'] ?? ''));
        $data['ads_txt_content'] = $adsTxtContent;

        $logoPath = $_POST['existing_logo'] ?? '';
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $errorUpload = '';
            $uploaded = upload_file($_FILES['logo'], $errorUpload, 'logo');
            if ($uploaded) {
                $logoPath = $uploaded;
            } else {
                flash('admin_error', 'Logo upload failed: ' . $errorUpload);
            }
        }
        $data['logo'] = $logoPath;

        $authorImgPath = $_POST['existing_author_image'] ?? '';
        if (isset($_FILES['author_image']) && $_FILES['author_image']['error'] === UPLOAD_ERR_OK) {
            $errorUpload = '';
            $uploaded = upload_file($_FILES['author_image'], $errorUpload, 'author');
            if ($uploaded) {
                $authorImgPath = $uploaded;
            } else {
                flash('admin_error', 'Author image upload failed: ' . $errorUpload);
            }
        }
        $data['author_image'] = $authorImgPath;

        try {
            if (!preg_match('/^pub-\d{10,30}$/', $data['ads_publisher_id'])) {
                throw new RuntimeException('AdSense publisher ID must look like pub-1234567890123456.');
            }
            $content->updateSettings($data);
            if (preg_match('/[<>]/', $adsTxtContent)) throw new RuntimeException('ads.txt may contain plain text lines only.');
            if (file_put_contents(__DIR__ . '/../ads.txt', $adsTxtContent === '' ? '' : rtrim($adsTxtContent) . "\n", LOCK_EX) === false) throw new RuntimeException('Could not write ads.txt; check file permissions.');
            flash('admin_success', 'Website settings updated successfully.');
        } catch (Throwable $e) {
            flash('admin_error', 'Update failed: ' . $e->getMessage());
        }
        redirect('/admin/index.php?module=settings');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'generate_sitemap') {
        if (!is_role('super_admin')) {
            http_response_code(403);
            exit('Unauthorized access.');
        }

        if (ps_generate_sitemap($blogModel, $content)) {
            flash('admin_success', 'sitemap.xml generated successfully at ' . date('Y-m-d H:i:s'));
        } else {
            flash('admin_error', 'Failed to write sitemap.xml to root folder. Please check file permissions.');
        }
        redirect('/admin/index.php?module=settings');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'create_newspaper') {
        if (!empty($_FILES['images']['name'][0])) {
            $successCount = 0;
            $errors = [];
            $title = trim($_POST['title'] ?? '');

            foreach ($_FILES['images']['name'] as $i => $name) {
                $file = [
                    'name'     => $_FILES['images']['name'][$i],
                    'type'     => $_FILES['images']['type'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error'    => $_FILES['images']['error'][$i],
                    'size'     => $_FILES['images']['size'][$i],
                ];

                $errorUpload = '';
                $uploaded = upload_file($file, $errorUpload, 'newspaper');
                if ($uploaded) {
                    try {
                        $content->createNewspaperCutting(['title' => $title, 'image' => $uploaded]);
                        $successCount++;
                    } catch (Throwable $e) {
                        $errors[] = "Error saving $name: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Upload failed for $name: $errorUpload";
                }
            }

            if ($successCount > 0) flash('admin_success', "$successCount newspaper cuttings added.");
            if (!empty($errors)) flash('admin_error', implode(' ', $errors));
        } else {
            flash('admin_error', 'Please select one or more valid files.');
        }
        redirect('/admin/index.php?module=newspaper');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_newspaper') {
        $id = (int)($_POST['id'] ?? 0);
        $item = $content->findNewspaperCutting($id);
        if ($item) {
            @unlink(__DIR__ . '/../' . $item['image']);
            try {
                $content->deleteNewspaperCutting($id);
                flash('admin_success', 'Cutting removed.');
            } catch (Throwable $e) { flash('admin_error', 'Delete failed: ' . $e->getMessage()); }
        }
        redirect('/admin/index.php?module=newspaper');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_gallery') {
        $id = (int)($_POST['id'] ?? 0);
        $item = $content->findGallery($id);
        if ($item) {
            @unlink(__DIR__ . '/../' . $item['image']);
            $content->deleteGallery($id);
            try {
                flash('admin_success', 'Image removed.');
            } catch (Throwable $e) {
                flash('admin_error', 'Remove failed: ' . $e->getMessage());
            }
        }
        redirect('/admin/index.php?module=gallery');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'create_green_gang_sticker') {
        $title = trim($_POST['title'] ?? '');
        $tagline = trim($_POST['tagline'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $status = $_POST['status'] ?? 'active';

        $files = [];
        if (!empty($_FILES['sticker_images']['name'])) {
            if (is_array($_FILES['sticker_images']['name'])) {
                foreach ($_FILES['sticker_images']['name'] as $i => $name) {
                    if (!empty($name)) {
                        $files[] = [
                            'name'     => $_FILES['sticker_images']['name'][$i],
                            'type'     => $_FILES['sticker_images']['type'][$i],
                            'tmp_name' => $_FILES['sticker_images']['tmp_name'][$i],
                            'error'    => $_FILES['sticker_images']['error'][$i],
                            'size'     => $_FILES['sticker_images']['size'][$i],
                        ];
                    }
                }
            } elseif (!empty($_FILES['sticker_images']['name'])) {
                $files[] = $_FILES['sticker_images'];
            }
        } elseif (!empty($_FILES['sticker_image']['name'])) {
            $files[] = $_FILES['sticker_image'];
        }

        if (empty($files)) {
            flash('admin_error', 'Please select one or more sticker image files to upload.');
            redirect('/admin/index.php?module=green_gang_stickers');
        }

        $successCount = 0;
        $errors = [];
        $totalFiles = count($files);

        foreach ($files as $idx => $file) {
            $errorUpload = '';
            $uploaded = upload_file($file, $errorUpload, 'stickers');
            if ($uploaded) {
                $currentTitle = $title;
                if (empty($currentTitle)) {
                    $origName = pathinfo($file['name'], PATHINFO_FILENAME);
                    $currentTitle = ucwords(str_replace(['_', '-'], ' ', $origName));
                } elseif ($totalFiles > 1) {
                    $currentTitle = $title . ' #' . ($idx + 1);
                }

                try {
                    $content->createGreenGangSticker([
                        'title' => $currentTitle,
                        'tagline' => $tagline,
                        'image' => $uploaded,
                        'sort_order' => $sortOrder + $idx,
                        'status' => $status
                    ]);
                    $successCount++;
                } catch (Throwable $e) {
                    $errors[] = "Error saving {$file['name']}: " . $e->getMessage();
                }
            } else {
                $errors[] = "Upload failed for {$file['name']}: " . ($errorUpload ?: 'Unknown error');
            }
        }

        if ($successCount > 0) {
            flash('admin_success', "$successCount Green Gang Sticker(s) successfully uploaded and published.");
        }
        if (!empty($errors)) {
            flash('admin_error', implode(' ', $errors));
        }

        redirect('/admin/index.php?module=green_gang_stickers');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_green_gang_sticker') {
        $id = (int)($_POST['id'] ?? 0);
        $item = $content->findGreenGangSticker($id);
        if ($item) {
            if (!empty($item['image']) && strpos($item['image'], 'uploads/') !== false) {
                @unlink(__DIR__ . '/../' . $item['image']);
            }
            try {
                $content->deleteGreenGangSticker($id);
                flash('admin_success', 'Sticker successfully removed.');
            } catch (Throwable $e) {
                flash('admin_error', 'Delete failed: ' . $e->getMessage());
            }
        } else {
            flash('admin_error', 'Sticker not found or already deleted.');
        }
        redirect('/admin/index.php?module=green_gang_stickers');
    }

    // Blog Status Updates (Approval / Rejection workflow - Restricted to Admin Pradeep Sarang)
    if ($loggedIn && ($_POST['action'] ?? '') === 'update_blog_status') {
        if (is_role('admin')) {
            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';
            $reason = trim($_POST['rejection_reason'] ?? '');
            
            $blog = $blogModel->find($id);
            if ($blog && in_array($status, ['published', 'rejected', 'archived', 'draft'], true)) {
                $updateData = $blog;
                $updateData['status'] = $status;
                $updateData['author'] = 'डॉ. प्रदीप सारंग';
                if ($status === 'published') {
                    $updateData['published_at'] = date('Y-m-d H:i:s');
                }
                $blogModel->update($id, $updateData);
                ps_generate_sitemap($blogModel, $content);
                
                $userModel->logAudit((int)$_SESSION['user_id'], 'Blog status updated by Admin (Pradeep Sarang) to ' . $status . ': ' . $id, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                
                // Notify the author/creator
                if (!empty($blog['author_id'])) {
                    if ($status === 'published') {
                        $userModel->addNotification((int)$blog['author_id'], 'Blog Approved & Published', 'Your blog "' . $blog['title'] . '" has been approved and published by Admin (Pradeep Sarang).');
                    } elseif ($status === 'rejected') {
                        $msg = 'Your blog "' . $blog['title'] . '" was rejected.';
                        if (!empty($reason)) {
                            $msg .= ' Reason: ' . $reason;
                        }
                        $userModel->addNotification((int)$blog['author_id'], 'Blog Rejected', $msg);
                    }
                }
                flash('admin_success', 'Blog article approved and marked as ' . ucfirst($status) . ' by Admin (Pradeep Sarang).');
            } else {
                flash('admin_error', 'Invalid blog or status.');
            }
        } else {
            flash('admin_error', 'Unauthorized: Only Admin (Pradeep Sarang) can approve or publish blog articles.');
        }
        redirect('/admin/index.php?module=blogs');
    }

    // User CRUD actions (Role management)
    if ($loggedIn && (($_POST['action'] ?? '') === 'create_user' || ($_POST['action'] ?? '') === 'update_user')) {
        $isEdit = $_POST['action'] === 'update_user';
        $id = (int)($_POST['id'] ?? 0);
        
        $role = $_POST['role'] ?? 'author';
        $status = $_POST['status'] ?? 'active';
        
        if (!is_role('admin', 'super_admin')) {
            http_response_code(403);
            exit('Unauthorized');
        }

        $userData = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'role' => $role,
            'status' => $status,
            'biography' => trim($_POST['biography'] ?? ''),
            'designation' => trim($_POST['designation'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'section_badge' => trim($_POST['section_badge'] ?? ''),
            'inspiring_quote' => trim($_POST['inspiring_quote'] ?? ''),
            'stat_badges' => trim($_POST['stat_badges'] ?? ''),
            'facebook_link' => trim($_POST['facebook_link'] ?? ''),
            'twitter_link' => trim($_POST['twitter_link'] ?? ''),
            'linkedin_link' => trim($_POST['linkedin_link'] ?? ''),
            'whatsapp_link' => trim($_POST['whatsapp_link'] ?? ''),
            'youtube_link' => trim($_POST['youtube_link'] ?? ''),
            'instagram_link' => trim($_POST['instagram_link'] ?? ''),
        ];

        $errors = [];
        if (empty($userData['name'])) $errors[] = 'Name is required.';
        if (empty($userData['email'])) $errors[] = 'Email is required.';
        if (!$isEdit && empty($_POST['password'])) $errors[] = 'Password is required for new users.';
        
        $existingUser = $userModel->findByEmail($userData['email']);
        if ($existingUser && (!$isEdit || (int)$existingUser['id'] !== $id)) {
            $errors[] = 'Email is already in use.';
        }

        if (empty($errors)) {
            if (!empty($_POST['password'])) {
                $userData['password'] = $_POST['password'];
            }
            
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['profile_photo'], $errorUpload, 'profiles');
                if ($uploaded) {
                    $userData['profile_photo'] = $uploaded;
                }
            }

            try {
                if ($isEdit) {
                    $userModel->update($id, $userData);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'User Updated: ' . $id, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    flash('admin_success', 'User updated successfully.');
                } else {
                    $userData['password'] = $_POST['password'];
                    $newUserId = $userModel->create($userData);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'User Created: ' . $newUserId, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    flash('admin_success', 'User created successfully.');
                }
            } catch (Throwable $e) {
                flash('admin_error', 'Error: ' . $e->getMessage());
            }
            redirect('/admin/index.php?module=authors');
        } else {
            flash('admin_error', implode(' ', $errors));
            redirect('/admin/index.php?module=authors');
        }
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        $targetUser = $userModel->find($id);
        
        if ($targetUser) {
            if (is_role('admin') && $targetUser['role'] !== 'author') {
                flash('admin_error', 'Admins can only delete Authors.');
            } elseif ($targetUser['role'] === 'super_admin' && $id === (int)$_SESSION['user_id']) {
                flash('admin_error', 'You cannot delete your own Super Admin account.');
            } elseif (!is_role('super_admin', 'admin')) {
                flash('admin_error', 'Unauthorized.');
            } else {
                try {
                    $userModel->delete($id);
                    $userModel->logAudit((int)$_SESSION['user_id'], 'User Deleted: ' . $id, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                    flash('admin_success', 'User deleted successfully.');
                } catch (Throwable $e) {
                    flash('admin_error', 'Error: ' . $e->getMessage());
                }
            }
        }
        redirect('/admin/index.php?module=authors');
    }

    // Profile updates and password changes
    if ($loggedIn && ($_POST['action'] ?? '') === 'update_profile') {
        $id = (int)$_SESSION['user_id'];
        $userData = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'biography' => trim($_POST['biography'] ?? ''),
            'facebook_link' => trim($_POST['facebook_link'] ?? ''),
            'twitter_link' => trim($_POST['twitter_link'] ?? ''),
            'linkedin_link' => trim($_POST['linkedin_link'] ?? ''),
            'role' => $_SESSION['user_role'],
            'status' => 'active',
        ];
        
        $errors = [];
        if (empty($userData['name'])) $errors[] = 'Name is required.';
        if (empty($userData['email'])) $errors[] = 'Email is required.';
        
        $existingUser = $userModel->findByEmail($userData['email']);
        if ($existingUser && (int)$existingUser['id'] !== $id) {
            $errors[] = 'Email is already in use.';
        }
        
        if (empty($errors)) {
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $errorUpload = '';
                $uploaded = upload_file($_FILES['profile_photo'], $errorUpload, 'profiles');
                if ($uploaded) {
                    $userData['profile_photo'] = $uploaded;
                }
            }
            try {
                $userModel->update($id, $userData);
                $_SESSION['user_name'] = $userData['name'];
                $userModel->logAudit($id, 'Profile Updated', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Profile updated successfully.');
            } catch (Throwable $e) {
                flash('admin_error', 'Profile error: ' . $e->getMessage());
            }
        } else {
            flash('admin_error', implode(' ', $errors));
        }
        redirect('/admin/index.php?module=profile');
    }

    if ($loggedIn && ($_POST['action'] ?? '') === 'change_password') {
        $id = (int)$_SESSION['user_id'];
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        $user = $userModel->find($id);
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Incorrect current password.';
        }
        if (strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }
        
        if (empty($errors)) {
            try {
                $userModel->changePassword($id, $newPassword);
                $userModel->logAudit($id, 'Password Changed', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Password changed successfully.');
            } catch (Throwable $e) {
                flash('admin_error', 'Error: ' . $e->getMessage());
            }
        } else {
            flash('admin_error', implode(' ', $errors));
        }
        redirect('/admin/index.php?module=change_password');
    }

    // Role-based Module Access Update (Super Admin)
    if ($loggedIn && ($_POST['action'] ?? '') === 'update_role_permissions') {
        if (!is_role('super_admin')) {
            http_response_code(403);
            exit('Unauthorized access: Only Super Admins can manage role permissions.');
        }

        $permissions = [
            'super_admin' => ['dashboard', 'authors', 'timeline', 'blogs', 'events', 'campaigns', 'donations', 'donation_settings', 'seminar', 'gallery', 'newspaper', 'volunteers', 'role_access', 'settings', 'audit_logs'],
            'admin'       => $_POST['perm_admin'] ?? [],
            'author'      => $_POST['perm_author'] ?? [],
        ];

        if (!in_array('dashboard', $permissions['admin'], true)) $permissions['admin'][] = 'dashboard';
        if (!in_array('dashboard', $permissions['author'], true)) $permissions['author'][] = 'dashboard';
        if (!in_array('profile', $permissions['author'], true)) $permissions['author'][] = 'profile';
        if (!in_array('change_password', $permissions['author'], true)) $permissions['author'][] = 'change_password';

        $userModel->updateRolePermissions($permissions);
        $userModel->logAudit((int)$_SESSION['user_id'], 'Role Permissions Updated', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
        flash('admin_success', 'Role-based module access settings updated successfully.');
        redirect('/admin/index.php?module=role_access');
    }

    // Ajax notifications read handler
    if ($loggedIn && ($_POST['action'] ?? '') === 'mark_notifications_read') {
        $userModel->markNotificationsRead((int)$_SESSION['user_id']);
        json_response(['status' => 'success']);
    }

    // Ajax social accounts config handler
    if ($loggedIn && ($_POST['action'] ?? '') === 'update_social_config') {
        $socialData = [
            'facebook' => trim($_POST['facebook'] ?? ''),
            'twitter' => trim($_POST['twitter'] ?? ''),
            'whatsapp' => trim($_POST['whatsapp'] ?? ''),
            'linkedin' => trim($_POST['linkedin'] ?? ''),
            'telegram' => trim($_POST['telegram'] ?? ''),
            'social_hashtags' => trim($_POST['social_hashtags'] ?? '#PradeepSarang #AwadhiLiterature #GreenGang'),
        ];
        $content->updateSettings($socialData);
        $userModel->logAudit((int)$_SESSION['user_id'], 'Social Accounts Configured', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    }

    // --- About Personal Photos Action Handlers ---
    if ($loggedIn && in_array(($_POST['action'] ?? ''), ['save_personal_photo', 'delete_personal_photo', 'toggle_personal_photo_status', 'reorder_personal_photos'], true)) {
        if (!is_role('super_admin', 'admin')) {
            http_response_code(403);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                json_response(['status' => 'error', 'message' => 'Unauthorized access.'], 403);
            }
            flash('admin_error', 'Access Restricted: You do not have permission to manage personal photographs.');
            redirect('/admin/index.php?module=about_photos');
        }

        $act = $_POST['action'];

        if ($act === 'save_personal_photo') {
            $id = (int)($_POST['id'] ?? 0);
            $isEdit = ($id > 0);
            $existing = $isEdit ? $photoModel->find($id) : null;

            if ($isEdit && !$existing) {
                flash('admin_error', 'Photo not found.');
                redirect('/admin/index.php?module=about_photos');
            }

            $title = trim($_POST['title'] ?? '');
            $caption = trim($_POST['caption'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $photoDate = trim($_POST['photo_date'] ?? '');
            $photoYear = trim($_POST['photo_year'] ?? '');
            if (empty($photoYear) && !empty($photoDate)) {
                $photoYear = substr($photoDate, 0, 4);
            }
            $altText = trim($_POST['alt_text'] ?? '');
            $displayOrder = isset($_POST['display_order']) && is_numeric($_POST['display_order']) ? (int)$_POST['display_order'] : ($isEdit ? (int)($existing['display_order'] ?? 0) : $photoModel->getNextOrder());
            $status = in_array($_POST['status'] ?? 'published', ['published', 'hidden'], true) ? $_POST['status'] : 'published';

            $photoPath = $existing['photo_path'] ?? null;
            $thumbPath = $existing['thumbnail_path'] ?? null;

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $uploadErr = '';
                    $processed = $photoModel->processUploadedPhoto($_FILES['photo'], $uploadErr);
                    if ($processed) {
                        // If replacing an existing photo, delete the previous image files so old files don't linger
                        if ($isEdit && $existing) {
                            $photoModel->deletePhysicalFiles($existing['photo_path'] ?? null, $existing['thumbnail_path'] ?? null);
                        }
                        $photoPath = $processed['photo_path'];
                        $thumbPath = $processed['thumbnail_path'];
                    } else {
                        flash('admin_error', 'Image processing failed: ' . $uploadErr);
                        redirect('/admin/index.php?module=about_photos' . ($isEdit ? "&edit_id=$id" : ''));
                    }
                } else {
                    flash('admin_error', 'File upload error code: ' . $_FILES['photo']['error']);
                    redirect('/admin/index.php?module=about_photos' . ($isEdit ? "&edit_id=$id" : ''));
                }
            }

            if (!$isEdit && empty($photoPath)) {
                flash('admin_error', 'Please select a photo file (JPG, JPEG, PNG, or WebP) to upload.');
                redirect('/admin/index.php?module=about_photos');
            }

            $photoData = [
                'title'          => $title,
                'caption'        => $caption,
                'location'       => $location,
                'photo_date'     => $photoDate ?: null,
                'photo_year'     => $photoYear ?: null,
                'alt_text'       => $altText ?: ($title ?: 'Pradeep Sarang Photograph'),
                'display_order'  => $displayOrder,
                'status'         => $status,
                'photo_path'     => $photoPath,
                'thumbnail_path' => $thumbPath,
                'uploaded_by'    => (int)$_SESSION['user_id']
            ];

            if ($isEdit) {
                $photoModel->update($id, $photoData);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Updated personal photo #' . $id . ($title ? " ($title)" : ''), $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Photograph details updated successfully.');
            } else {
                $newId = $photoModel->create($photoData);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Uploaded personal photo #' . $newId . ($title ? " ($title)" : ''), $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Personal photograph uploaded and added to the gallery.');
            }

            redirect('/admin/index.php?module=about_photos');
        }

        if ($act === 'delete_personal_photo') {
            $id = (int)($_POST['id'] ?? 0);
            $photo = $photoModel->find($id);
            if ($photo) {
                $photoModel->delete($id);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Deleted personal photo #' . $id . (!empty($photo['title']) ? " ({$photo['title']})" : ''), $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                flash('admin_success', 'Photograph permanently deleted.');
            } else {
                flash('admin_error', 'Photograph not found.');
            }
            redirect('/admin/index.php?module=about_photos');
        }

        if ($act === 'toggle_personal_photo_status') {
            $id = (int)($_POST['id'] ?? 0);
            $newStatus = $photoModel->toggleStatus($id);
            if ($newStatus) {
                $userModel->logAudit((int)$_SESSION['user_id'], 'Toggled personal photo #' . $id . ' status to ' . $newStatus, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    json_response(['status' => 'success', 'new_status' => $newStatus]);
                }
                flash('admin_success', 'Photo status changed to ' . ucfirst($newStatus) . '.');
            } else {
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    json_response(['status' => 'error', 'message' => 'Photo not found.'], 404);
                }
                flash('admin_error', 'Photo not found.');
            }
            redirect('/admin/index.php?module=about_photos');
        }

        if ($act === 'reorder_personal_photos') {
            $orderMap = [];
            if (!empty($_POST['orders']) && is_array($_POST['orders'])) {
                $orderMap = $_POST['orders'];
            } elseif (!empty($_POST['order_data'])) {
                $decoded = json_decode($_POST['order_data'], true);
                if (is_array($decoded)) {
                    $orderMap = $decoded;
                }
            }

            if (!empty($orderMap)) {
                $photoModel->updateOrders($orderMap);
                $userModel->logAudit((int)$_SESSION['user_id'], 'Reordered personal photos (' . count($orderMap) . ' items)', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    json_response(['status' => 'success', 'message' => 'Display orders updated.']);
                }
                flash('admin_success', 'Display orders updated successfully.');
            } else {
                flash('admin_error', 'No order data received.');
            }
            redirect('/admin/index.php?module=about_photos');
        }
    }
}

// AJAX Get Media Gallery (Blogs, Events, Campaigns)
if ($loggedIn && (($_GET['action'] ?? '') === 'get_blog_media' || ($_POST['action'] ?? '') === 'get_blog_media' || ($_GET['action'] ?? '') === 'get_media')) {
    @ini_set('display_errors', '0');
    while (ob_get_level()) { @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    $root = realpath(__DIR__ . '/..') ?: dirname(__DIR__);

    // Ensure all standard upload subdirectories exist
    foreach (['blogs', 'events', 'campaigns', 'about', 'volunteers'] as $sub) {
        $subPath = $root . '/uploads/' . $sub;
        if (!is_dir($subPath)) {
            @mkdir($subPath, 0775, true);
        }
    }

    $dirs = [
        'campaigns' => [$root . '/uploads/campaigns', 'uploads/campaigns/'],
        'blogs' => [$root . '/uploads/blogs', 'uploads/blogs/'],
        'events' => [$root . '/uploads/events', 'uploads/events/'],
        'about' => [$root . '/uploads/about', 'uploads/about/'],
        'volunteers' => [$root . '/uploads/volunteers', 'uploads/volunteers/'],
        'uploads' => [$root . '/uploads', 'uploads/'],
        'assets' => [$root . '/assets/images', 'assets/images/'],
    ];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    $images = [];
    $seenPaths = [];

    foreach ($dirs as $folderKey => [$dir, $prefix]) {
        if (is_dir($dir)) {
            $files = scandir($dir);
            if ($files) {
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..' || is_dir($dir . '/' . $file)) continue;
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExts, true)) {
                        $relPath = $prefix . $file;
                        if (!isset($seenPaths[$relPath])) {
                            $filePath = $dir . '/' . $file;
                            if (file_exists($filePath) && is_file($filePath)) {
                                $seenPaths[$relPath] = true;
                                $images[] = [
                                    'path' => $relPath,
                                    'url' => base_url($relPath),
                                    'filename' => $file,
                                    'folder' => $folderKey,
                                    'size' => format_bytes((int)filesize($filePath)),
                                    'timestamp' => (int)filemtime($filePath),
                                    'date' => date('d M Y, H:i', (int)filemtime($filePath)),
                                ];
                            }
                        }
                    }
                }
            }
        }
    }

    // Include unique images from blogs table
    try {
        $dbBlogs = $blogModel->all(300);
        foreach ($dbBlogs as $b) {
            foreach (['featured_image', 'banner_image', 'og_image'] as $col) {
                $p = trim((string)($b[$col] ?? ''));
                if ($p !== '' && !preg_match('#^https?://#i', $p)) {
                    $clean = ltrim($p, '/');
                    if (!isset($seenPaths[$clean])) {
                        $full = $root . '/' . $clean;
                        if (file_exists($full) && is_file($full)) {
                            $seenPaths[$clean] = true;
                            $images[] = [
                                'path' => $clean,
                                'url' => base_url($clean),
                                'filename' => basename($clean),
                                'folder' => 'blogs',
                                'size' => format_bytes((int)filesize($full)),
                                'timestamp' => (int)filemtime($full),
                                'date' => date('d M Y, H:i', (int)filemtime($full)),
                            ];
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {}

    // Include unique images from events table
    try {
        $dbEvents = $content->allEvents();
        foreach ($dbEvents as $ev) {
            $p = trim((string)($ev['image'] ?? ''));
            if ($p !== '' && !preg_match('#^https?://#i', $p)) {
                $clean = ltrim($p, '/');
                if (!isset($seenPaths[$clean])) {
                    $full = $root . '/' . $clean;
                    if (file_exists($full) && is_file($full)) {
                        $seenPaths[$clean] = true;
                        $images[] = [
                            'path' => $clean,
                            'url' => base_url($clean),
                            'filename' => basename($clean),
                            'folder' => 'events',
                            'size' => format_bytes((int)filesize($full)),
                            'timestamp' => (int)filemtime($full),
                            'date' => date('d M Y, H:i', (int)filemtime($full)),
                        ];
                    }
                }
            }
        }
    } catch (Throwable $e) {}

    // Include unique images from campaigns table
    try {
        $dbCampaigns = $content->allCampaigns();
        foreach ($dbCampaigns as $cp) {
            $p = trim((string)($cp['image'] ?? ''));
            if ($p !== '' && !preg_match('#^https?://#i', $p)) {
                $clean = ltrim($p, '/');
                if (!isset($seenPaths[$clean])) {
                    $full = $root . '/' . $clean;
                    if (file_exists($full) && is_file($full)) {
                        $seenPaths[$clean] = true;
                        $images[] = [
                            'path' => $clean,
                            'url' => base_url($clean),
                            'filename' => basename($clean),
                            'folder' => 'campaigns',
                            'size' => format_bytes((int)filesize($full)),
                            'timestamp' => (int)filemtime($full),
                            'date' => date('d M Y, H:i', (int)filemtime($full)),
                        ];
                    }
                }
            }
        }
    } catch (Throwable $e) {}

    // Sort newest first
    usort($images, fn($a, $b) => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));

    echo json_encode(['success' => true, 'images' => $images]);
    exit;
}

// Full-page Admin Article Preview Handler
if ($loggedIn && ($_GET['module'] ?? '') === 'blogs' && ($_GET['action'] ?? '') === 'preview') {
    $rawEditId = $_GET['edit_id'] ?? ($_GET['id'] ?? null);
    $editId = is_numeric($rawEditId) ? (int)$rawEditId : $rawEditId;
    $previewBlog = !empty($editId) ? $blogModel->find($editId) : null;
    if ($previewBlog) {
        if (!is_role('admin', 'super_admin') && is_role('author') && !empty($previewBlog['author_id']) && (int)$previewBlog['author_id'] !== (int)$_SESSION['user_id']) {
            flash('admin_error', 'Unauthorized access to preview this article.');
            redirect('/admin/index.php?module=blogs');
        }
        require_once __DIR__ . '/../controllers/PageController.php';
        $pageController = new PageController($content, $blogModel, $categoryModel);
        $related = $blogModel->allPublished(3, 0, '', null);
        $related = array_filter($related, fn ($b) => (int)($b['id'] ?? 0) !== (int)($previewBlog['id'] ?? 0));

        $data = [
            'title' => '[PREVIEW] ' . ($previewBlog['title'] ?? 'Article Preview'),
            'post' => $previewBlog,
            'related' => array_slice(array_values($related), 0, 3),
            'isAdminPreview' => true,
        ];

        $pageController->render('blog-detail', $data);
        exit;
    } else {
        flash('admin_error', 'Blog article not found for preview.');
        redirect('/admin/index.php?module=blogs');
    }
}

$error = flash('admin_error');
$module = $_GET['module'] ?? 'dashboard';
$metrics = $content->metrics();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | <?= e(app_config('name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php if (!$loggedIn): ?>
    <div class="admin-login-shell">
        <form method="post" class="admin-login-card">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <span class="admin-kicker">Secure CMS</span>
            <h1>Admin Login</h1>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <input class="form-control mb-3" type="email" name="email" placeholder="admin@example.com" required>
            <input class="form-control mb-3" type="password" name="password" placeholder="password" required>
            <button class="btn btn-dark w-100" type="submit">Login</button>
        </form>
    </div>
<?php else: ?>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="admin-brand"> CMS</div>
            <nav>
                <?php if (is_role('super_admin', 'admin')): ?>
                    <a href="?module=dashboard" class="<?= $module === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                    <a href="?module=authors" class="<?= $module === 'authors' ? 'active' : '' ?>"><i class="fa-solid fa-user-pen me-1"></i> Authors & Writers</a>
                    <a href="?module=timeline&filter_type=yatra" class="<?= $module === 'timeline' && ($_GET['filter_type'] ?? '') === 'yatra' ? 'active' : '' ?>"><i class="fa-solid fa-route me-1"></i> Seva Yatra</a>
                    <a href="?module=timeline&filter_type=award" class="<?= $module === 'timeline' && ($_GET['filter_type'] ?? '') === 'award' ? 'active' : '' ?>"><i class="fa-solid fa-award me-1"></i> Samman & Puraskar</a>
                    <a href="?module=timeline" class="<?= $module === 'timeline' && !isset($_GET['filter_type']) ? 'active' : '' ?>">All Timeline Entries</a>
                    <a href="?module=blogs" class="<?= $module === 'blogs' ? 'active' : '' ?>">Blogs</a>
                    <a href="?module=categories" class="<?= $module === 'categories' ? 'active' : '' ?>"><i class="fa-solid fa-folder-tree me-1"></i> Categories</a>
                    <a href="?module=events" class="<?= $module === 'events' ? 'active' : '' ?>">Events</a>
                    <a href="?module=campaigns" class="<?= $module === 'campaigns' ? 'active' : '' ?>">Campaigns</a>
                    <a href="?module=donations" class="<?= $module === 'donations' ? 'active' : '' ?>">Donations</a>
                    <a href="?module=donation_settings" class="<?= $module === 'donation_settings' ? 'active' : '' ?>">Donation Settings</a>
                    <a href="?module=seminar" class="<?= $module === 'seminar' ? 'active' : '' ?>"><i class="fa-solid fa-video text-success me-1"></i> Online Seminar</a>
                    <a href="?module=gallery" class="<?= $module === 'gallery' ? 'active' : '' ?>">Gallery Bank</a>
                    <a href="?module=newspaper" class="<?= $module === 'newspaper' ? 'active' : '' ?>">Newspaper Cuttings</a>
                    <a href="?module=green_gang_stickers" class="<?= $module === 'green_gang_stickers' ? 'active' : '' ?>"><i class="fa-solid fa-note-sticky text-success me-1"></i> Green Gang Stickers</a>
                    <a href="?module=about_photos" class="<?= $module === 'about_photos' ? 'active' : '' ?>"><i class="fa-solid fa-camera-retro text-warning me-1"></i> About: Personal Photos</a>
                    <a href="?module=videos" class="<?= $module === 'videos' ? 'active' : '' ?>"><i class="fa-solid fa-play-circle text-danger me-1"></i> YouTube Videos</a>
                    <a href="?module=volunteers" class="<?= $module === 'volunteers' ? 'active' : '' ?>">Volunteers</a>
                    <a href="?module=contacts" class="<?= $module === 'contacts' ? 'active' : '' ?>"><i class="fa-solid fa-envelope me-1"></i> Contact Inquiries</a>
                    <a href="?module=authors" class="<?= $module === 'authors' ? 'active' : '' ?>"><i class="fa-solid fa-users-gear me-1"></i> Manage Users / Roles</a>
                    <?php if (is_role('super_admin')): ?>
                        <a href="?module=role_access" class="<?= $module === 'role_access' ? 'active' : '' ?>"><i class="fa-solid fa-user-shield me-1"></i> Role Access Control</a>
                        <a href="?module=settings" class="<?= $module === 'settings' ? 'active' : '' ?>">SEO & Settings</a>
                        <a href="?module=audit_logs" class="<?= $module === 'audit_logs' ? 'active' : '' ?>">Audit Logs</a>
                    <?php endif; ?>
                <?php elseif (is_role('author')): ?>
                    <a href="?module=dashboard" class="<?= $module === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                    <a href="?module=blogs" class="<?= $module === 'blogs' ? 'active' : '' ?>">My Blogs</a>
                    <a href="?module=profile" class="<?= $module === 'profile' ? 'active' : '' ?>">My Profile</a>
                    <a href="?module=change_password" class="<?= $module === 'change_password' ? 'active' : '' ?>">Change Password</a>
                <?php endif; ?>
            </nav>
            <form method="post" class="mt-auto">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="btn btn-outline-light w-100" type="submit">Logout</button>
            </form>
        </aside>
        <main class="admin-main">
            <div class="admin-topbar d-flex justify-content-between align-items-center py-2 px-4 bg-white border-bottom shadow-sm">
                <h1 class="h4 mb-0"><?= e(ucfirst(str_replace('_', ' ', $module))) ?></h1>
                
                <div class="d-flex align-items-center gap-3">
                    <!-- Website Home Link -->
                    <a href="<?= e(base_url('/')) ?>" target="_blank" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1.5 font-semibold shadow-xs" title="View Public Website">
                        <i class="fa-solid fa-globe"></i>
                        <span>Website Home</span>
                    </a>

                    <!-- Notifications Dropdown -->
                    <?php 
                    $sessUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
                    $sessUserName = $_SESSION['user_name'] ?? 'Admin';
                    $sessUserRole = $_SESSION['user_role'] ?? 'super_admin';
                    
                    $unreadCount = $sessUserId > 0 ? $userModel->getUnreadNotificationsCount($sessUserId) : 0;
                    $notifications = $sessUserId > 0 ? $userModel->getNotifications($sessUserId, false) : [];
                    ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-dark position-relative py-1 px-2 border-0" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="markAllRead()">
                            <i class="fa-solid fa-bell fs-5"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge" style="margin-top: 3px; margin-left: -5px;">
                                    <?= $unreadCount ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-0 shadow-lg border-0" aria-labelledby="notifDropdown" style="width: 320px; max-height: 400px; overflow-y: auto; z-index: 1050;">
                            <div class="bg-dark text-white p-3 d-flex justify-content-between align-items-center rounded-top">
                                <h6 class="mb-0">Notifications</h6>
                                <?php if ($unreadCount > 0): ?>
                                    <button class="btn btn-sm btn-link text-white-50 p-0 text-decoration-none" id="markAllReadBtn" onclick="markAllRead()">Mark all read</button>
                                <?php endif; ?>
                            </div>
                            <div class="list-group list-group-flush" id="notifList">
                                <?php if (empty($notifications)): ?>
                                    <div class="list-group-item text-center text-muted py-3">No notifications.</div>
                                <?php else: ?>
                                    <?php foreach (array_slice($notifications, 0, 10) as $notif): ?>
                                        <div class="list-group-item p-3 <?= !$notif['is_read'] ? 'bg-light' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <strong class="small"><?= e($notif['title']) ?></strong>
                                                <span class="text-muted" style="font-size: 10px;"><?= date('H:i, d M', strtotime($notif['created_at'])) ?></span>
                                            </div>
                                            <p class="mb-0 text-muted small"><?= e($notif['message']) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- User Account Badge -->
                    <div class="d-flex align-items-center gap-2">
                        <div class="text-end">
                            <div class="fw-bold small text-dark"><?= e($sessUserName) ?></div>
                            <div class="text-muted text-uppercase" style="font-size: 10px; font-weight: 700;"><?= e(str_replace('_', ' ', $sessUserRole)) ?></div>
                        </div>
                        <?php 
                        $curUser = $sessUserId > 0 ? $userModel->find($sessUserId) : null;
                        $avatarUrl = ($curUser && $curUser['profile_photo']) ? base_url($curUser['profile_photo']) : 'https://ui-avatars.com/api/?name=' . urlencode($sessUserName) . '&background=random';
                        ?>
                        <img src="<?= $avatarUrl ?>" class="rounded-circle border" style="width: 36px; height: 36px; object-fit: cover;">
                    </div>

                    <!-- Topbar Logout Button -->
                    <form method="post" class="d-inline m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="logout">
                        <button class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1.5 font-semibold shadow-xs" type="submit" title="Logout from Admin Panel">
                            <i class="fa-solid fa-right-from-bracket"></i>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>

            <?php if ($module === 'dashboard'): ?>
                <?php if (is_role('author')): ?>
                    <?php 
                    $authorId = (int)$_SESSION['user_id'];
                    $tBlogs = $blogModel->count($authorId);
                    $pBlogs = $blogModel->count($authorId, 'published');
                    $dBlogs = $blogModel->count($authorId, 'draft');
                    $penBlogs = $blogModel->count($authorId, 'pending');
                    $rBlogs = $blogModel->count($authorId, 'rejected');
                    $recentLogs = $userModel->getAuditLogs($authorId, 10);
                    ?>
                    <div class="row g-4 mb-4">
                        <div class="col-md-4 col-xl-2">
                            <div class="metric-card bg-primary text-white border-0 shadow-sm">
                                <strong><?= $tBlogs ?></strong>
                                <span>Total Blogs</span>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-2">
                            <div class="metric-card bg-success text-white border-0 shadow-sm">
                                <strong><?= $pBlogs ?></strong>
                                <span>Published</span>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-2">
                            <div class="metric-card bg-secondary text-white border-0 shadow-sm">
                                <strong><?= $dBlogs ?></strong>
                                <span>Drafts</span>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-2">
                            <div class="metric-card bg-warning text-dark border-0 shadow-sm">
                                <strong><?= $penBlogs ?></strong>
                                <span>Pending Review</span>
                            </div>
                        </div>
                        <div class="col-md-4 col-xl-2">
                            <div class="metric-card bg-danger text-white border-0 shadow-sm">
                                <strong><?= $rBlogs ?></strong>
                                <span>Rejected</span>
                            </div>
                        </div>
                    </div>
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="admin-card">
                                <h2>Author Quick Actions</h2>
                                <div class="d-flex flex-wrap gap-2 mt-3 mb-4">
                                    <a href="?module=blogs#createBlogForm" class="btn btn-dark"><i class="fa-solid fa-plus me-2"></i>Create New Blog</a>
                                    <a href="?module=profile" class="btn btn-outline-dark"><i class="fa-solid fa-user me-2"></i>Update Profile</a>
                                    <a href="?module=change_password" class="btn btn-outline-secondary"><i class="fa-solid fa-key me-2"></i>Change Password</a>
                                </div>
                                <h3 class="h5 mt-4">Getting Started</h3>
                                <p class="text-muted small">You can manage your own drafts, submit them for review to the administrators, and check notification status updates on your dashboard.</p>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="admin-card">
                                <h2>Recent Activities</h2>
                                <div class="list-group list-group-flush mt-3" style="max-height: 250px; overflow-y: auto;">
                                    <?php if (empty($recentLogs)): ?>
                                        <div class="text-muted text-center py-3">No recent activities.</div>
                                    <?php else: ?>
                                        <?php foreach ($recentLogs as $log): ?>
                                            <div class="list-group-item px-0 py-2">
                                                <div class="d-flex justify-content-between">
                                                    <span class="fw-bold small text-dark"><?= e($log['action']) ?></span>
                                                    <span class="text-muted" style="font-size: 10px;"><?= date('H:i, d M', strtotime($log['created_at'])) ?></span>
                                                </div>
                                                <div class="text-muted" style="font-size: 11px;">IP: <?= e($log['ip_address']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-4 mb-4">
                        <?php foreach ($metrics as $label => $value): ?>
                            <div class="col-md-4 col-xl-2">
                                <a href="<?= $label === 'visitors' ? '#visitor-analytics' : '?module=' . e($label) ?>" class="text-decoration-none">
                                    <div class="metric-card">
                                    <strong><?= is_numeric($value) ? number_format((int)$value) : e((string) $value) ?></strong>
                                    <span><?= e(ucwords(str_replace('_', ' ', $label))) ?></span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="admin-card">
                                <h2>Quick Actions</h2>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <a href="?module=campaigns" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Create New Campaign</a>
                                    <a href="?module=blogs" class="btn btn-dark"><i class="fa-solid fa-plus me-2"></i>Create New Blog</a>
                                    <a href="?module=timeline" class="btn btn-outline-dark"><i class="fa-solid fa-plus me-2"></i>Add Timeline Entry</a>
                                </div>
                                <p class="mt-4">Use this dashboard to manage blogs, events, causes, portfolio items, and other site content.</p>
                            </div>
                        </div>
                        <div class="col-lg-5"><div class="admin-card"><h2>Website Settings</h2><p>Logo, footer, social links, contact details, SEO meta, and sitemap generation are all represented in this CMS structure.</p></div></div>
                    </div>

                    <!-- Super Admin Visitor Analytics & Archiving Card -->
                    <?php if (is_role('super_admin', 'admin')): ?>
                    <div class="admin-card mt-4 border-start border-4 border-success" id="visitor-analytics">
                        <?php $vStats = $content->getVisitorStats(); ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="text-success mb-0"><i class="fa-solid fa-chart-pie me-2"></i>Visitor Analytics & Monthly Database Archival</h3>
                            <span class="badge bg-success">Super Admin Tool</span>
                        </div>
                        <p class="text-muted mb-4">Real-time unique visits are logged in Table 1 (<code>visitors</code>). At the end of each month, click the button below to archive Table 1 counts into Table 2 (<code>settings: visitor_historical_total</code>) and reset Table 1 to 0 rows.</p>
                        
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="text-muted small font-bold text-uppercase">Table 2: Historical Total</div>
                                    <div class="fs-3 fw-bold text-dark mt-1"><?= number_format($vStats['historical_total']) ?></div>
                                    <small class="text-muted">Archived Cumulative Sum</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="text-muted small font-bold text-uppercase">Table 1: Active Month Logs</div>
                                    <div class="fs-3 fw-bold text-primary mt-1"><?= number_format($vStats['live_count']) ?></div>
                                    <small class="text-muted">Live Rows in <code>visitors</code> Table</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="text-muted small font-bold text-uppercase">Combined Displayed Total</div>
                                    <div class="fs-3 fw-bold text-success mt-1"><?= number_format($vStats['total']) ?></div>
                                    <small class="text-muted">Live Public Total (Footer)</small>
                                </div>
                            </div>
                        </div>

                        <form method="post" onsubmit="return confirm('Are you sure you want to archive current month logs? This will add <?= number_format($vStats['live_count']) ?> logs to the historical baseline and reset Table 1 (visitors) to 0 rows.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive_visitor_logs">
                            <button type="submit" class="btn btn-success font-semibold px-4">
                                <i class="fa-solid fa-box-archive me-2"></i>Archive & Reset Current Month Visitor Logs
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php elseif ($module === 'pages'): ?>
                <?php
                $pages = $content->allPages();
                $success = flash('admin_success');
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editPage = $editId > 0 ? $content->findPage($editId) : null;
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Pages CMS</h2>
                        <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#pageForm"><?= $editPage ? 'Editing Page' : 'Add New' ?></button>
                    </div>
                    <div class="collapse mb-3 <?= $editPage ? 'show' : '' ?>" id="pageForm">
                        <div class="card card-body">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $editPage ? 'update_page' : 'create_page' ?>">
                                <?php if ($editPage): ?><input type="hidden" name="id" value="<?= $editPage['id'] ?>"><?php endif; ?>
                                <div class="row g-3">
                                    <div class="col-md-9">
                                        <label class="form-label">Title *</label>
                                        <input type="text" name="title" class="form-control" value="<?= e($editPage['title'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Language</label>
                                        <select name="language_code" class="form-select">
                                            <option value="en" <?= ($editPage['language_code'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                                            <option value="hi" <?= ($editPage['language_code'] ?? '') === 'hi' ? 'selected' : '' ?>>Hindi</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Content</label>
                                        <textarea name="content" id="pageContentEditor" class="form-control" rows="10"><?= e($editPage['content'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Meta Title</label>
                                        <input type="text" name="meta_title" class="form-control" value="<?= e($editPage['meta_title'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Meta Description</label>
                                        <input type="text" name="meta_description" class="form-control" value="<?= e($editPage['meta_description'] ?? '') ?>">
                                    </div>
                                    <div class="col-12 text-muted small">
                                        Slug: <?= $editPage ? e($editPage['slug']) : 'Generated from title' ?>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary"><?= $editPage ? 'Update Page' : 'Create Page' ?></button>
                                        <?php if ($editPage): ?><a href="?module=pages" class="btn btn-outline-secondary">Cancel</a><?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Title</th><th>Slug</th><th>Language</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($pages as $p): ?>
                                    <tr>
                                        <td><?= e($p['title']) ?></td>
                                        <td><code>/<?= e($p['slug']) ?></code></td>
                                        <td><span class="badge text-bg-light"><?= strtoupper(e($p['language_code'])) ?></span></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?module=pages&edit_id=<?= $p['id'] ?>#pageForm" class="btn btn-sm btn-outline-dark">Edit</a>
                                                <form method="post" onsubmit="return confirm('Delete this page?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_page">
                                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($module === 'timeline'): ?>
                <?php
                $filterType = trim($_GET['filter_type'] ?? 'all');
                $timeline = $content->getTimeline($filterType);
                $success = flash('admin_success');
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editTimeline = $editId > 0 ? $content->findTimeline($editId) : null;
                $defaultType = $editTimeline['entry_type'] ?? ($filterType !== 'all' ? $filterType : 'yatra');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h2 class="mb-1">
                                <?php if ($filterType === 'yatra'): ?>
                                    <i class="fa-solid fa-route text-primary me-2"></i>Seva Yatra Details (सेवा यात्रा)
                                <?php elseif ($filterType === 'award'): ?>
                                    <i class="fa-solid fa-award text-warning me-2"></i>Samman & Puraskar (सम्मान व पुरस्कार)
                                <?php else: ?>
                                    Seva Yatra & Awards Management
                                <?php endif; ?>
                            </h2>
                            <p class="text-muted mb-0 small">Manage timeline milestones, Seva Yatra events, and honors/awards.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#timelineForm">
                                <i class="fa-solid <?= $editTimeline ? 'fa-pen-to-square' : 'fa-plus' ?> me-1"></i><?= $editTimeline ? 'Editing Entry' : 'Add New Entry' ?>
                            </button>
                        </div>
                    </div>

                    <ul class="nav nav-tabs mb-4">
                        <li class="nav-item">
                            <a class="nav-link <?= $filterType === 'all' ? 'active fw-bold' : '' ?>" href="?module=timeline&filter_type=all">
                                All Entries
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $filterType === 'yatra' ? 'active fw-bold' : '' ?>" href="?module=timeline&filter_type=yatra">
                                <i class="fa-solid fa-route me-1 text-primary"></i> Seva Yatra Details
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $filterType === 'award' ? 'active fw-bold' : '' ?>" href="?module=timeline&filter_type=award">
                                <i class="fa-solid fa-award me-1 text-warning"></i> Samman & Puraskar
                            </a>
                        </li>
                    </ul>

                    <div class="collapse mb-4 <?= $editTimeline ? 'show' : '' ?>" id="timelineForm">
                        <div class="card card-body shadow-sm">
                            <h5 class="card-title mb-3"><?= $editTimeline ? 'Edit Entry' : 'Create New Entry' ?></h5>
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $editTimeline ? 'update_timeline' : 'create_timeline' ?>">
                                <input type="hidden" name="filter_type" value="<?= e($filterType) ?>">
                                <?php if ($editTimeline): ?>
                                    <input type="hidden" name="id" value="<?= $editTimeline['id'] ?>">
                                    <input type="hidden" name="existing_image" value="<?= e($editTimeline['image'] ?? '') ?>">
                                <?php endif; ?>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Entry Type *</label>
                                        <select name="entry_type" class="form-select" required>
                                            <option value="yatra" <?= $defaultType === 'yatra' ? 'selected' : '' ?>>🚩 Seva Yatra Detail (सेवा यात्रा)</option>
                                            <option value="award" <?= $defaultType === 'award' ? 'selected' : '' ?>>🏆 Samman & Puraskar (सम्मान व पुरस्कार)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Category *</label>
                                        <select name="category" class="form-select">
                                            <option value="social" <?= ($editTimeline['category'] ?? 'social') === 'social' ? 'selected' : '' ?>>सामाजिक सेवा (Social Service)</option>
                                            <option value="national" <?= ($editTimeline['category'] ?? '') === 'national' ? 'selected' : '' ?>>राष्ट्रीय सम्मान (National Honor)</option>
                                            <option value="literary" <?= ($editTimeline['category'] ?? '') === 'literary' ? 'selected' : '' ?>>भाषा व साहित्य (Language & Literature)</option>
                                            <option value="environment" <?= ($editTimeline['category'] ?? '') === 'environment' ? 'selected' : '' ?>>पर्यावरण व जल (Environment & Nature)</option>
                                            <option value="yatra" <?= ($editTimeline['category'] ?? '') === 'yatra' ? 'selected' : '' ?>>सेवा यात्रा (Journey Milestone)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Year / Time Period *</label>
                                        <input type="text" name="year" class="form-control" value="<?= e($editTimeline['year'] ?? '') ?>" placeholder="e.g. 2024, 1987, 2020-2022" required>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label">Title / Honor Name *</label>
                                        <input type="text" name="title" class="form-control" value="<?= e($editTimeline['title'] ?? '') ?>" placeholder="e.g. राष्ट्रीय सेवा योजना सम्मान / जन-चेतना यात्रा" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Display Sort Order</label>
                                        <input type="number" name="sort_order" class="form-control" value="<?= e((string)($editTimeline['sort_order'] ?? 0)) ?>" placeholder="0">
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label">Image / Photo (Optional)</label>
                                        <input type="file" name="image" class="form-control" accept="image/*">
                                        <?php if (!empty($editTimeline['image'])): ?>
                                            <div class="form-text mt-1">Current: <?= e($editTimeline['image']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Description & Citation Details</label>
                                        <textarea name="description" class="form-control" rows="3" placeholder="Provide full details of the Seva Yatra milestone or Samman/Puraskar citation..."><?= e($editTimeline['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary"><?= $editTimeline ? 'Update Entry' : 'Add Entry' ?></button>
                                        <a href="?module=timeline&filter_type=<?= urlencode($filterType) ?>" class="btn btn-outline-secondary">Cancel</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Year</th>
                                    <th>Title & Category</th>
                                    <th>Image</th>
                                    <th>Order</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($timeline)): ?>
                                    <tr><td colspan="6" class="text-center py-4 text-muted">No entries found for this filter.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($timeline as $t): ?>
                                        <tr>
                                            <td>
                                                <?php if (($t['entry_type'] ?? 'yatra') === 'award'): ?>
                                                    <span class="badge text-bg-warning text-dark"><i class="fa-solid fa-award me-1"></i>Samman & Puraskar</span>
                                                <?php else: ?>
                                                    <span class="badge text-bg-primary"><i class="fa-solid fa-route me-1"></i>Seva Yatra</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?= e($t['year']) ?></strong></td>
                                            <td>
                                                <div class="fw-bold"><?= e($t['title']) ?></div>
                                                <small class="badge text-bg-light border text-secondary me-1"><?= e(ucfirst($t['category'] ?? 'social')) ?></small>
                                                <?php if (!empty($t['description'])): ?>
                                                    <small class="text-muted d-block text-truncate" style="max-width:300px;"><?= e($t['description']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($t['image'])): ?>
                                                    <img src="<?= e(base_url($t['image'])) ?>" alt="" class="img-thumbnail" style="height:40px; object-fit:cover;">
                                                <?php else: ?>
                                                    <span class="text-muted small">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e((string)$t['sort_order']) ?></td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="?module=timeline&filter_type=<?= urlencode($filterType) ?>&edit_id=<?= $t['id'] ?>#timelineForm" class="btn btn-sm btn-outline-dark">Edit</a>
                                                    <form method="post" onsubmit="return confirm('Delete this entry?')" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_timeline">
                                                        <input type="hidden" name="filter_type" value="<?= e($filterType) ?>">
                                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($module === 'blogs'): ?>
                <?php
                $action = $_GET['action'] ?? '';
                $rawEditId = $_GET['edit_id'] ?? ($_GET['id'] ?? null);
                $editId = is_numeric($rawEditId) ? (int)$rawEditId : $rawEditId;



                $isCreateOrEdit = ($action === 'create' || $action === 'edit' || (!empty($editId) && $action !== 'preview'));

                $blogs = (is_role('author') && !is_role('admin', 'super_admin'))
                    ? $blogModel->all(100, 0, (int)$_SESSION['user_id']) 
                    : $blogModel->all(100, 0);
                $categories = $categoryModel->all();
                $success = flash('admin_success');

                $editBlog = !empty($editId) ? $blogModel->find($editId) : null;
                
                // Restore form draft if validation failed or redirect occurred with error
                if (isset($_SESSION['blog_form_draft'])) {
                    $draft = $_SESSION['blog_form_draft'];
                    unset($_SESSION['blog_form_draft']);
                    $isCreateOrEdit = true;
                    if ($editBlog) {
                        $editBlog = array_merge($editBlog, $draft);
                    } else {
                        $editBlog = $draft;
                    }
                }

                // Enforce author edit restrictions for non-admin users
                if ($editBlog && !is_role('admin', 'super_admin') && is_role('author') && !empty($editBlog['author_id']) && (int)$editBlog['author_id'] !== (int)$_SESSION['user_id']) {
                    $editBlog = null;
                    flash('admin_error', 'Unauthorized access: You do not own this blog post.');
                    $isCreateOrEdit = false;
                }
                ?>

                <?php if ($isCreateOrEdit): ?>
                    <!-- DEDICATED FULL-PAGE CREATE / EDIT BLOG EDITOR -->
                    <div class="admin-card mb-4">
                        <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
                            <div>
                                <nav aria-label="breadcrumb">
                                    <ol class="breadcrumb mb-1 small">
                                        <li class="breadcrumb-item"><a href="?module=blogs" class="text-decoration-none">Blogs</a></li>
                                        <li class="breadcrumb-item active"><?= $editBlog ? 'Edit Post' : 'Create New Article' ?></li>
                                    </ol>
                                </nav>
                                <h2 class="mb-0 fw-bold"><i class="fa-solid <?= $editBlog ? 'fa-pen-to-square text-primary' : 'fa-plus-circle text-success' ?> me-2"></i><?= $editBlog ? 'Edit Blog Article' : 'Create New Blog Article' ?></h2>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="?module=blogs" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Back to Blogs List</a>
                            </div>
                        </div>

                        <form method="post" enctype="multipart/form-data" id="createBlogForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= ($editBlog && (!empty($editBlog['id']) || !empty($editBlog['slug']))) ? 'update_blog' : 'create_blog' ?>">
                            <?php 
                                $currentBlogBanner = !empty($editBlog['featured_image']) ? $editBlog['featured_image'] : (!empty($editBlog['banner_image']) ? $editBlog['banner_image'] : '');
                            ?>
                            <input type="hidden" name="existing_banner" id="existing_banner" value="<?= e($currentBlogBanner) ?>">
                            <?php if ($editBlog): ?>
                                <input type="hidden" name="id" value="<?= e($editBlog['id'] ?? ($editBlog['slug'] ?? '')) ?>">
                            <?php endif; ?>

                            <div class="row g-4">
                                <!-- Main Content (Left Column) -->
                                <div class="col-lg-8">
                                    <div class="card card-body border shadow-xs mb-4">
                                        <h5 class="card-title mb-3 text-primary"><i class="fa-solid fa-file-pen me-2"></i>Article Information</h5>
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="form-label font-semibold mb-0">Title (Hindi) *</label>
                                                    <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5" style="font-size: 12px;" onclick="translateHindiTitle(true)" id="btnManualTranslate">
                                                        <i class="fa-solid fa-language me-1"></i> 🪄 Translate to English
                                                    </button>
                                                </div>
                                                <input type="text" name="title" id="blogTitleHindi" class="form-control form-control-lg" value="<?= e($editBlog['title'] ?? '') ?>" required placeholder="e.g. हरियाली संकल्प और पर्यावरण संरक्षण..." onkeyup="updateLiveSEOPreview()" onblur="autoTranslateIfEmpty()">
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label class="form-label font-semibold mb-0">
                                                        English Title (For Slug Generation)
                                                        <span id="translateSpinner" class="spinner-border spinner-border-sm text-primary ms-1" style="display:none;" role="status"></span>
                                                    </label>
                                                </div>
                                                <div class="input-group">
                                                    <input type="text" name="en_title" id="blogTitleEn" class="form-control" value="<?= e($editBlog['en_title'] ?? '') ?>" placeholder="Auto-translated or type custom..." oninput="syncSlugFromEnTitle()">
                                                    <button class="btn btn-outline-primary" type="button" title="Translate Hindi Title to English" onclick="translateHindiTitle(true)">
                                                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                                                    </button>
                                                </div>
                                                <div class="form-text small text-muted">Auto-translates into English from Hindi title. You can also edit or customize it.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Category *</label>
                                                <select name="category_id" class="form-select" required onchange="autoGenerateSEOMetaFields()">
                                                    <option value="">Select Category</option>
                                                    <?php foreach ($categories as $cat): 
                                                        $catVal = !empty($cat['id']) ? $cat['id'] : ($cat['slug'] ?? $cat['name']);
                                                        $isSelected = ($editBlog && (
                                                            (string)($editBlog['category_id'] ?? '') === (string)$catVal ||
                                                            (string)($editBlog['category_id'] ?? '') === (string)($cat['id'] ?? '') ||
                                                            (string)($editBlog['category_id'] ?? '') === (string)($cat['slug'] ?? '') ||
                                                            (string)($editBlog['category_name'] ?? '') === (string)($cat['name'] ?? '')
                                                        ));
                                                    ?>
                                                        <option value="<?= e((string)$catVal) ?>" <?= $isSelected ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">URL Slug <small class="text-muted">(Auto-generated if left blank)</small></label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text"><?= e(base_url('/blog/')) ?></span>
                                                    <input type="text" name="slug" class="form-control" value="<?= e($editBlog['slug'] ?? '') ?>" placeholder="article-url-slug" onkeyup="updateLiveSEOPreview()">
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label font-semibold">Excerpt / Summary</label>
                                                <textarea name="excerpt" class="form-control" rows="3" placeholder="Brief 2-3 sentence overview of the article..." onkeyup="updateLiveSEOPreview()"><?= e($editBlog['excerpt'] ?? '') ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input type="hidden" name="is_doha_book" value="0">
                                                    <input class="form-check-input" type="checkbox" id="dohaBook" name="is_doha_book" value="1" aria-describedby="dohaBookHelp" onchange="const l=document.getElementById('adContentLanguage');if(l){l.value=this.checked?'Awadhi':'Hindi';l.dispatchEvent(new Event('change'))}" <?= !empty($editBlog['is_doha_book']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label fw-semibold" for="dohaBook">Display as an Awadhi doha book</label>
                                                </div>
                                                <small class="form-text" id="dohaBookHelp">For introductory pages, place a marker such as <code>===== पृष्ठ 3 =====</code> at the start of each supplied page. After the introduction, add <code>===== Main Content =====</code> on its own line. The doha-only section then starts on a new page and keeps the existing two-dohas-per-page layout. Number each doha as (1), (2), etc.</small>
                                            </div>
                                            <?php if (is_role('admin', 'super_admin')): $articleAdsSettings = $content->getSettings(); $disabledArticleAds = array_filter(array_map('intval', explode(',', (string)($articleAdsSettings['ads_article_disabled_ids'] ?? '')))); $articleLanguageMap = json_decode((string)($articleAdsSettings['ads_article_languages'] ?? '{}'), true); if (!is_array($articleLanguageMap)) $articleLanguageMap = []; $articleLanguage = !empty($editBlog['id']) ? ($articleLanguageMap[(string)$editBlog['id']] ?? (!empty($editBlog['is_doha_book']) ? 'Awadhi' : 'Hindi')) : (!empty($editBlog['is_doha_book']) ? 'Awadhi' : 'Hindi'); ?>
                                            <div class="col-md-6"><label class="form-label fw-semibold" for="adContentLanguage">Article language for ad eligibility</label><select class="form-select" id="adContentLanguage" name="ad_content_language" onchange="const a=document.getElementById('articleAdsEnabled');if(a){a.disabled=this.value==='Awadhi';if(a.disabled)a.checked=false;else a.checked=true}" ><option value="Hindi" <?= $articleLanguage === 'Hindi' ? 'selected' : '' ?>>Hindi commentary / explanation</option><option value="Awadhi" <?= $articleLanguage === 'Awadhi' ? 'selected' : '' ?>>Awadhi composition (ads disabled)</option><option value="Other" <?= $articleLanguage === 'Other' ? 'selected' : '' ?>>Other / review before enabling</option></select><small class="text-muted">Awadhi compositions remain ad-free. Select Hindi only for Hindi commentary or explanatory content.</small></div>
                                            <div class="col-12"><div class="form-check form-switch">
                                                <input type="hidden" name="article_ads_enabled" value="0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="articleAdsEnabled" name="article_ads_enabled" value="1" <?= $articleLanguage !== 'Awadhi' && (empty($editBlog['id']) || !in_array((int)$editBlog['id'], $disabledArticleAds, true)) ? 'checked' : '' ?> <?= $articleLanguage === 'Awadhi' ? 'disabled' : '' ?>>
                                                <label class="form-check-label fw-semibold" for="articleAdsEnabled">Allow advertisements on this article</label>
                                            </div></div>
                                            <?php endif; ?>
                                            <div class="col-12">
                                                <label class="form-label font-semibold">Full Content *</label>
                                                <textarea name="content" id="blogContentEditor" class="form-control" rows="12"><?= e($editBlog['content'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SEO & Meta Card -->
                                    <div class="card card-body border shadow-xs">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                            <div>
                                                <h5 class="card-title mb-0 text-secondary"><i class="fa-solid fa-searchengin me-2 text-primary"></i> SEO & Meta Information</h5>
                                                <small class="text-muted"><i class="fa-solid fa-wand-magic-sparkles me-1 text-success"></i> Auto-generated on save if left blank.</small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="autoGenerateSEOMetaFields()"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Auto-Fill SEO Meta Now</button>
                                        </div>

                                        <!-- Google Live Preview Widget -->
                                        <div class="bg-light border rounded p-3 mb-3" id="googleSeoPreview">
                                            <div class="small text-muted mb-1 font-monospace"><i class="fa-brands fa-google text-primary me-1"></i> Google Search Snippet Preview</div>
                                            <div class="text-primary fw-bold fs-6 text-truncate" id="pvSeoTitle">
                                                <?= e($editBlog['seo_title'] ?? (($editBlog['title'] ?? 'Article Title') . ' | ' . app_config('name'))) ?>
                                            </div>
                                            <div class="text-success small text-truncate" id="pvCanonical">
                                                <?= e($editBlog['canonical_url'] ?? base_url('/blog/' . ($editBlog['slug'] ?? 'post-slug'))) ?>
                                            </div>
                                            <div class="text-muted small" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" id="pvMetaDesc">
                                                <?= e(clean_plain_text($editBlog['meta_description'] ?? ($editBlog['excerpt'] ?? 'Brief search engine snippet preview will appear here as you write your post content.'))) ?>
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">SEO Title</label>
                                                <input type="text" name="seo_title" class="form-control" value="<?= e($editBlog['seo_title'] ?? '') ?>" placeholder="Auto-generated from Title if blank..." onkeyup="updateLiveSEOPreview()">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Canonical URL</label>
                                                <input type="url" name="canonical_url" class="form-control" value="<?= e($editBlog['canonical_url'] ?? '') ?>" placeholder="Auto-generated canonical link..." onkeyup="updateLiveSEOPreview()">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Meta Keywords</label>
                                                <input type="text" name="meta_keywords" class="form-control" value="<?= e($editBlog['meta_keywords'] ?? '') ?>" placeholder="key1, key2, key3...">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Custom Open Graph Image (Upload)</label>
                                                <input type="file" name="og_image_file" class="form-control" accept="image/*">
                                                <?php if ($editBlog && $editBlog['og_image']): ?>
                                                    <div class="form-text">Current: <?= e($editBlog['og_image']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Meta Description</label>
                                                <textarea name="meta_description" class="form-control" rows="2" placeholder="Auto-extracted search engine snippet if blank..." onkeyup="updateLiveSEOPreview()"><?= e($editBlog['meta_description'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sidebar Controls (Right Column) -->
                                <div class="col-lg-4">
                                    <!-- Publishing & Status Card -->
                                    <div class="card card-body border shadow-xs mb-4">
                                        <h5 class="card-title mb-3 text-secondary"><i class="fa-solid fa-paper-plane me-2"></i> Publish Settings</h5>
                                        <div class="mb-3">
                                            <label class="form-label font-semibold">Post Status *</label>
                                            <select name="status" class="form-select" required>
                                                <?php if (is_role('admin')): ?>
                                                    <option value="published" <?= ($editBlog && $editBlog['status'] === 'published') ? 'selected' : '' ?>>Approve & Publish (Admin)</option>
                                                    <option value="pending" <?= ($editBlog && $editBlog['status'] === 'pending') ? 'selected' : '' ?>>Pending Admin Approval</option>
                                                    <option value="draft" <?= ($editBlog && $editBlog['status'] === 'draft') ? 'selected' : '' ?>>Draft</option>
                                                    <option value="rejected" <?= ($editBlog && $editBlog['status'] === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                                                    <option value="archived" <?= ($editBlog && $editBlog['status'] === 'archived') ? 'selected' : '' ?>>Archived</option>
                                                <?php else: ?>
                                                    <option value="pending" <?= ($editBlog && $editBlog['status'] === 'pending') ? 'selected' : '' ?>>Submit for Admin Approval (Pending)</option>
                                                    <option value="draft" <?= ($editBlog && $editBlog['status'] === 'draft') ? 'selected' : '' ?>>Draft</option>
                                                <?php endif; ?>
                                            </select>
                                            <?php if (!is_role('admin')): ?>
                                                <div class="alert alert-info py-2 px-3 small mt-2 mb-0">
                                                    <i class="fa-solid fa-shield-halved me-1 text-primary"></i> <strong>Admin Approval Required:</strong> All articles (including Super Admin) are submitted to Admin <strong>Pradeep Sarang</strong> for approval before being published.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label font-semibold">Author Name</label>
                                            <input type="text" name="author" class="form-control" value="<?= e(($editBlog && !empty($editBlog['author']) && $editBlog['author'] !== 'Super Admin') ? $editBlog['author'] : 'डॉ. प्रदीप सारंग') ?>" placeholder="Author Name">
                                            <small class="text-muted">Display name of the author writing this article.</small>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary py-2 font-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> <?= $editBlog ? 'Update Blog Post' : 'Save Blog Post' ?></button>
                                            <a href="?module=blogs" class="btn btn-outline-secondary">Cancel</a>
                                        </div>
                                    </div>

                                    <!-- Featured Image / Banner Card -->
                                    <div class="card card-body border shadow-xs mb-4" id="featuredImageCard">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="card-title mb-0 text-secondary"><i class="fa-solid fa-image me-2"></i> Featured Image / Banner</h5>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2.5" onclick="openBlogMediaModal()" title="Browse Server Media Gallery">
                                                <i class="fa-solid fa-photo-film me-1"></i> Gallery
                                            </button>
                                        </div>

                                        <!-- Interactive Image Box -->
                                        <div id="featuredImgPreviewWrap" class="mb-3 <?= empty($currentBlogBanner) ? 'd-none' : '' ?>">
                                            <div class="position-relative rounded border overflow-hidden bg-light text-center" style="cursor: pointer;" onclick="openBlogMediaModal()" title="Click to choose from media gallery">
                                                <img id="featuredImgPreview" src="<?= !empty($currentBlogBanner) ? e(base_url($currentBlogBanner)) : '' ?>" class="img-fluid w-100" style="max-height: 180px; object-fit: cover;" onerror="this.onerror=null; this.src='<?= e(base_url('assets/images/slider_final_1.webp')) ?>';">
                                                <div class="position-absolute bottom-0 start-0 end-0 py-1 px-2 bg-dark bg-opacity-75 text-white small d-flex justify-content-between align-items-center">
                                                    <span class="text-truncate me-2" style="font-size: 11px;" id="featuredImgPathText"><?= e($currentBlogBanner) ?></span>
                                                    <span class="badge bg-primary" style="font-size: 10px;"><i class="fa-solid fa-pen me-1"></i> Change</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2 mt-2">
                                                <button type="button" class="btn btn-sm btn-outline-primary flex-fill" onclick="openBlogMediaModal()">
                                                    <i class="fa-solid fa-images me-1"></i> Choose from Gallery
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFeaturedImage()" title="Remove image">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Empty State Drop / Select Box -->
                                        <div id="featuredImgEmptyBox" class="mb-3 p-4 rounded border-2 border-dashed text-center bg-light <?= !empty($currentBlogBanner) ? 'd-none' : '' ?>" onclick="openBlogMediaModal()" style="cursor: pointer; transition: background-color 0.2s;" onmouseover="this.classList.add('bg-white')" onmouseout="this.classList.remove('bg-white')">
                                            <i class="fa-solid fa-cloud-arrow-up fa-2x text-primary mb-2 d-block"></i>
                                            <div class="fw-semibold text-secondary small">Click to Choose Featured Image</div>
                                            <div class="text-muted mt-1" style="font-size: 11px;">Select from server gallery or upload new</div>
                                            <button type="button" class="btn btn-sm btn-primary mt-2">
                                                <i class="fa-solid fa-photo-film me-1"></i> Open Media Gallery
                                            </button>
                                        </div>

                                        <!-- Direct File Upload (Alternative) -->
                                        <div class="pt-2 border-top">
                                            <label class="form-label small text-muted mb-1">Or direct file upload:</label>
                                            <input type="file" name="banner_image" id="direct_banner_image_input" class="form-control form-control-sm" accept="image/*" onchange="handleDirectBannerUpload(this)">
                                            <div class="form-text text-success" style="font-size: 11px;"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Auto-resized to max 1200x630 & mobile responsive (WebP)</div>
                                        </div>
                                    </div>

                                    <!-- Social Media Quick Publish Card -->
                                    <div class="card card-body border shadow-xs" id="socialPublishPanel">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="card-title mb-0 text-primary"><i class="fa-solid fa-share-nodes me-2"></i> Social Media Publishing</h5>
                                            <a href="index.php?module=settings#social-settings" class="btn btn-sm btn-outline-primary py-1 px-2" title="Configure accounts in Settings module"><i class="fa-solid fa-gear me-1"></i> Configure</a>
                                        </div>
                                        <p class="small text-muted mb-3">Publish and share this story directly to social media platforms:</p>
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-outline-primary text-start btn-sm d-flex justify-content-between align-items-center" onclick="triggerFormSocialPublish('facebook')">
                                                <span><i class="fa-brands fa-facebook me-2 text-primary"></i> Publish to Facebook</span>
                                                <span class="badge bg-light text-primary border font-monospace small" id="badge_fb_status"><?= !empty($settings['facebook']) ? 'Configured' : 'Setup' ?></span>
                                            </button>
                                            <button type="button" class="btn btn-outline-dark text-start btn-sm d-flex justify-content-between align-items-center" onclick="triggerFormSocialPublish('twitter')">
                                                <span><i class="fa-brands fa-x-twitter me-2"></i> Publish to Twitter / X</span>
                                                <span class="badge bg-light text-dark border font-monospace small" id="badge_tw_status"><?= !empty($settings['twitter']) ? e($settings['twitter']) : 'Setup' ?></span>
                                            </button>
                                            <button type="button" class="btn btn-outline-success text-start btn-sm d-flex justify-content-between align-items-center" onclick="triggerFormSocialPublish('whatsapp')">
                                                <span><i class="fa-brands fa-whatsapp me-2 text-success"></i> Share via WhatsApp</span>
                                                <span class="badge bg-light text-success border font-monospace small" id="badge_wa_status"><?= (!empty($settings['whatsapp']) || !empty($settings['phone'])) ? 'Configured' : 'Setup' ?></span>
                                            </button>
                                            <button type="button" class="btn btn-outline-info text-start btn-sm d-flex justify-content-between align-items-center" onclick="triggerFormSocialPublish('linkedin')">
                                                <span><i class="fa-brands fa-linkedin me-2 text-info"></i> Share to LinkedIn</span>
                                                <span class="badge bg-light text-info border font-monospace small" id="badge_ln_status"><?= !empty($settings['linkedin']) ? 'Configured' : 'Setup' ?></span>
                                            </button>
                                            <button type="button" class="btn btn-light border text-start btn-sm d-flex justify-content-between align-items-center" onclick="copyFormSocialCopy()">
                                                <span><i class="fa-solid fa-copy me-2 text-secondary"></i> Copy Post Text & Link</span>
                                                <span class="badge bg-white text-muted border font-monospace small">Clipboard</span>
                                            </button>
                                            <a href="index.php?module=settings#social-settings" class="btn btn-sm btn-link text-primary text-start mt-1 p-0 text-decoration-none"><i class="fa-solid fa-sliders me-1"></i> Configure Social Accounts in Settings Module</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- REDESIGNED LISTING VIEW FOR BLOGS -->
                    <?php
                    $totalBlogs = count($blogs);
                    $publishedCount = count(array_filter($blogs, fn($b) => $b['status'] === 'published'));
                    $draftCount = count(array_filter($blogs, fn($b) => in_array($b['status'], ['draft', 'pending'])));
                    $categoriesCount = count($categories ?? []);
                    ?>
                    
                    <!-- Stats Summary Grid -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-white rounded-3 border shadow-sm d-flex align-items-center gap-3">
                                <div class="rounded-2 p-3 bg-primary bg-opacity-10 text-primary">
                                    <i class="fa-solid fa-book-open fa-lg"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?= $totalBlogs ?></h4>
                                    <span class="text-muted small">Total Articles</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-white rounded-3 border shadow-sm d-flex align-items-center gap-3">
                                <div class="rounded-2 p-3 bg-success bg-opacity-10 text-success">
                                    <i class="fa-solid fa-circle-check fa-lg"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?= $publishedCount ?></h4>
                                    <span class="text-muted small">Published</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-white rounded-3 border shadow-sm d-flex align-items-center gap-3">
                                <div class="rounded-2 p-3 bg-warning bg-opacity-10 text-warning">
                                    <i class="fa-solid fa-pen-nib fa-lg"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?= $draftCount ?></h4>
                                    <span class="text-muted small">Drafts / Pending</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-white rounded-3 border shadow-sm d-flex align-items-center gap-3">
                                <div class="rounded-2 p-3 text-purple" style="color: #6f42c1; background-color: rgba(111, 66, 193, 0.1);">
                                    <i class="fa-solid fa-tags fa-lg"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold"><?= $categoriesCount ?></h4>
                                    <span class="text-muted small">Categories</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Blogs Table Card -->
                    <div class="admin-card border-0 shadow-sm rounded-4 bg-white p-4">
                        <?php if ($success): ?><div class="alert alert-success shadow-sm mb-3"><i class="fa-solid fa-circle-check me-2"></i><?= e($success) ?></div><?php endif; ?>
                        <?php if ($error): ?><div class="alert alert-danger shadow-sm mb-3"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>
                        
                        <!-- Header & Actions -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                            <div>
                                <h3 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2">
                                    <span class="p-2 rounded-2 bg-primary text-white d-inline-flex align-items-center justify-center" style="width:36px; height:36px;"><i class="fa-solid fa-newspaper fs-6"></i></span>
                                    Blogs & Writings Management
                                </h3>
                                <p class="text-muted small mb-0">Manage published articles, literature posts, drafts, and Admin approvals</p>
                            </div>
                            <a href="?module=blogs&action=create" class="btn btn-dark font-semibold px-4 py-2 rounded-3 shadow-sm text-nowrap"><i class="fa-solid fa-plus me-2"></i>Create New Blog</a>
                        </div>

                        <!-- Live Filter Bar -->
                        <div class="row g-2 mb-3 p-3 bg-light rounded-3 border">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <input type="text" id="blogSearchInput" class="form-control border-start-0" placeholder="Search by title, slug, or author..." onkeyup="filterBlogsTable()">
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <select id="blogCategoryFilter" class="form-select" onchange="filterBlogsTable()">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e(mb_strtolower($cat['name'])) ?>"><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 col-6">
                                <select id="blogStatusFilter" class="form-select" onchange="filterBlogsTable()">
                                    <option value="">All Statuses</option>
                                    <option value="published">Published</option>
                                    <option value="draft">Draft</option>
                                    <option value="pending">Pending Approval</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-outline-secondary w-100" onclick="resetBlogFilters()" title="Reset Filters"><i class="fa-solid fa-rotate-right"></i></button>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="blogsListTable">
                                <thead class="table-light text-uppercase small font-monospace">
                                    <tr>
                                        <th style="min-width: 280px;">Article Title</th>
                                        <th>Category</th>
                                        <th>Author</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th class="text-end" style="min-width: 220px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($blogs)): ?>
                                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-folder-open fa-2x mb-2 d-block opacity-50"></i>No blogs found in database.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($blogs as $b): 
                                            $coverImg = ps_resolve_img($b['featured_image'] ?: $b['banner_image'], 'assets/images/slider_final_1.webp');
                                            $catName = $b['category_name'] ?? 'Uncategorized';
                                            $authorName = $b['author'] ?: ($b['author_name'] ?: 'डॉ. प्रदीप सारंग');
                                            $blogKey = !empty($b['id']) ? $b['id'] : ($b['slug'] ?? '');
                                        ?>
                                            <tr class="blog-table-row" 
                                                data-title="<?= e(mb_strtolower($b['title'] . ' ' . $b['slug'])) ?>" 
                                                data-category="<?= e(mb_strtolower($catName)) ?>" 
                                                data-status="<?= e(mb_strtolower($b['status'])) ?>"
                                                data-author="<?= e(mb_strtolower($authorName)) ?>">
                                                
                                                <td>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <img src="<?= e($coverImg) ?>" alt="Cover" class="rounded-3 shadow-xs object-fit-cover" style="width: 52px; height: 52px; flex-shrink: 0;">
                                                        <div class="min-w-0">
                                                            <a href="<?= e(base_url('/blog/' . ($b['slug'] ?? ''))) ?>" target="_blank" class="fw-bold text-dark text-decoration-none hover-primary d-block text-truncate" style="max-width: 260px;" title="<?= e($b['title']) ?>">
                                                                <?= e($b['title']) ?> <i class="fa-solid fa-arrow-up-right-from-square ms-1 text-muted" style="font-size: 11px;"></i>
                                                            </a>
                                                            <?php if ($b['slug']): ?>
                                                                <span class="text-muted small font-monospace d-block text-truncate" style="max-width: 260px;">slug: <?= e($b['slug']) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td>
                                                    <span class="badge text-bg-light border shadow-xs px-2.5 py-1.5 fw-medium text-dark">
                                                        <?= e($catName) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="fw-semibold" style="color: #059669;">
                                                        <?= e($authorName) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <?php 
                                                    $badgeMap = [
                                                        'published' => ['bg' => 'bg-success-subtle text-success border-success-subtle', 'dot' => 'bg-success', 'label' => 'Published'],
                                                        'draft' => ['bg' => 'bg-secondary-subtle text-secondary border-secondary-subtle', 'dot' => 'bg-secondary', 'label' => 'Draft'],
                                                        'pending' => ['bg' => 'bg-warning-subtle text-warning border-warning-subtle', 'dot' => 'bg-warning', 'label' => 'Pending Approval'],
                                                        'rejected' => ['bg' => 'bg-danger-subtle text-danger border-danger-subtle', 'dot' => 'bg-danger', 'label' => 'Rejected'],
                                                        'archived' => ['bg' => 'bg-info-subtle text-info border-info-subtle', 'dot' => 'bg-info', 'label' => 'Archived']
                                                    ];
                                                    $st = $badgeMap[$b['status']] ?? ['bg' => 'bg-secondary-subtle text-secondary', 'dot' => 'bg-secondary', 'label' => ucfirst($b['status'])];
                                                    ?>
                                                    <span class="badge border rounded-pill px-2.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 <?= $st['bg'] ?>">
                                                        <span class="rounded-circle <?= $st['dot'] ?>" style="width: 6px; height: 6px;"></span>
                                                        <?= e($st['label']) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="small text-muted font-monospace"><i class="fa-regular fa-calendar me-1"></i><?= date('d M Y', strtotime($b['created_at'])) ?></span>
                                                </td>

                                                <td class="text-end">
                                                    <div class="d-flex justify-content-end gap-1.5 align-items-center">
                                                        <button type="button" class="btn btn-sm btn-outline-primary shadow-xs px-2.5 py-1" onclick="openSocialShareModal(<?= htmlspecialchars(json_encode([
                                                            'id' => $blogKey,
                                                            'title' => $b['title'],
                                                            'excerpt' => $b['excerpt'] ?: ps_excerpt($b['content'] ?? '', 120),
                                                            'url' => base_url('/blog/' . ($b['slug'] ?? ''))
                                                        ]), ENT_QUOTES, 'UTF-8') ?>)" title="Share to social media">
                                                            <i class="fa-solid fa-share-nodes me-1"></i> Share Social
                                                        </button>

                                                        <a href="?module=blogs&action=preview&id=<?= urlencode((string)$blogKey) ?>" class="btn btn-sm btn-outline-info px-2.5 py-1" title="Preview Article"><i class="fa-solid fa-eye me-1"></i> Preview</a>

                                                        <a href="?module=blogs&edit_id=<?= urlencode((string)$blogKey) ?>" class="btn btn-sm btn-outline-dark px-2.5 py-1" title="Edit Article"><i class="fa-solid fa-pen-to-square me-1"></i> Edit</a>

                                                        <?php if (is_role('admin') && $b['status'] !== 'published'): ?>
                                                            <form method="post" class="d-inline">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="update_blog_status">
                                                                <input type="hidden" name="id" value="<?= e($blogKey) ?>">
                                                                <input type="hidden" name="status" value="published">
                                                                <button type="submit" class="btn btn-sm btn-success px-2.5 py-1" title="Approve and publish by Admin"><i class="fa-solid fa-circle-check me-1"></i> Approve</button>
                                                            </form>
                                                        <?php endif; ?>

                                                        <?php if (is_role('admin') && $b['status'] === 'pending'): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-danger px-2.5 py-1" onclick="rejectBlog(<?= htmlspecialchars(json_encode((string)$blogKey), ENT_QUOTES, 'UTF-8') ?>)">Reject</button>
                                                        <?php endif; ?>

                                                        <?php if (!is_role('author') || $b['status'] !== 'published'): ?>
                                                            <form method="post" onsubmit="return confirm('Delete this blog post permanently?')" class="d-inline">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="delete_blog">
                                                                <input type="hidden" name="id" value="<?= e($blogKey) ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" title="Delete Blog"><i class="fa-solid fa-trash"></i></button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
                
                <script>
                /**
                 * Thoroughly strips HTML tags, script/style blocks, and decodes HTML entities
                 * to extract pure human-readable plain text for SEO titles, descriptions, and excerpts.
                 */
                function stripHtmlToCleanText(html) {
                    if (!html) return '';
                    try {
                        const tmp = document.createElement('div');
                        tmp.innerHTML = html;
                        // Remove script and style elements
                        const scripts = tmp.querySelectorAll('script, style');
                        scripts.forEach(el => el.remove());
                        let text = tmp.textContent || tmp.innerText || '';
                        // Additional regex cleanup for any nested/malformed HTML tags
                        text = text.replace(/<[^>]*>/g, ' ');
                        return text.replace(/\s+/g, ' ').trim();
                    } catch (e) {
                        return html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                    }
                }

                function autoGenerateSEOMetaFields() {
                    const form = document.querySelector('#createBlogForm');
                    if (!form) return;
                    
                    const titleElem = form.querySelector('input[name="title"]');
                    const slugElem = form.querySelector('input[name="slug"]');
                    const excerptElem = form.querySelector('textarea[name="excerpt"]');
                    const contentElem = form.querySelector('textarea[name="content"]');
                    const categoryElem = form.querySelector('select[name="category_id"]');

                    const seoTitleElem = form.querySelector('input[name="seo_title"]');
                    const canonicalElem = form.querySelector('input[name="canonical_url"]');
                    const metaKwElem = form.querySelector('input[name="meta_keywords"]');
                    const metaDescElem = form.querySelector('textarea[name="meta_description"]');

                    const titleVal = titleElem ? stripHtmlToCleanText(titleElem.value) : '';
                    const excerptVal = excerptElem ? stripHtmlToCleanText(excerptElem.value) : '';
                    
                    let contentVal = '';
                    if (typeof tinymce !== 'undefined' && tinymce.get('blogContentEditor')) {
                        contentVal = stripHtmlToCleanText(tinymce.get('blogContentEditor').getContent());
                    } else if (contentElem) {
                        contentVal = stripHtmlToCleanText(contentElem.value);
                    }

                    const catText = categoryElem && categoryElem.selectedIndex >= 0 ? categoryElem.options[categoryElem.selectedIndex].text : '';
                    const slugVal = slugElem ? slugElem.value.trim() : '';

                    if (titleVal) {
                        if (!seoTitleElem.value || seoTitleElem.dataset.auto === 'true' || /<[^>]+>/.test(seoTitleElem.value)) {
                            seoTitleElem.value = titleVal + ' | <?= e(app_config("name")) ?>';
                            seoTitleElem.dataset.auto = 'true';
                        }
                        
                        if (!metaKwElem.value || metaKwElem.dataset.auto === 'true') {
                            let kw = [titleVal];
                            if (catText && !catText.includes('Select')) kw.push(catText);
                            kw.push('डॉ. प्रदीप सारंग', 'अवधी साहित्य', 'Pradeep Sarang', 'आलेख व विचार');
                            metaKwElem.value = Array.from(new Set(kw)).join(', ');
                            metaKwElem.dataset.auto = 'true';
                        }

                        if (!canonicalElem.value || canonicalElem.dataset.auto === 'true') {
                            const rawSlug = slugVal || titleVal.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
                            canonicalElem.value = '<?= e(rtrim(base_url("/blog/"), "/")) ?>/' + (rawSlug || 'article');
                            canonicalElem.dataset.auto = 'true';
                        }
                    }

                    const descSource = excerptVal || contentVal;
                    if (descSource && (!metaDescElem.value || metaDescElem.dataset.auto === 'true' || /<[^>]+>/.test(metaDescElem.value))) {
                        const clean = descSource.replace(/\s+/g, ' ').trim();
                        metaDescElem.value = clean.length > 160 ? clean.substring(0, 157) + '...' : clean;
                        metaDescElem.dataset.auto = 'true';
                    }

                    // Also sanitize excerpt field if it had pasted HTML
                    if (excerptElem && /<[^>]+>/.test(excerptElem.value)) {
                        excerptElem.value = excerptVal;
                    }

                    updateLiveSEOPreview();
                }

                function updateLiveSEOPreview() {
                    const form = document.querySelector('#createBlogForm');
                    if (!form) return;
                    
                    const titleVal = stripHtmlToCleanText(form.querySelector('input[name="title"]')?.value || '') || 'Article Title';
                    const seoTitleVal = stripHtmlToCleanText(form.querySelector('input[name="seo_title"]')?.value || '');
                    const slugVal = form.querySelector('input[name="slug"]')?.value.trim();
                    const canonicalVal = form.querySelector('input[name="canonical_url"]')?.value.trim();
                    const excerptVal = stripHtmlToCleanText(form.querySelector('textarea[name="excerpt"]')?.value || '');
                    const metaDescVal = stripHtmlToCleanText(form.querySelector('textarea[name="meta_description"]')?.value || '');

                    const pvTitle = document.getElementById('pvSeoTitle');
                    const pvUrl = document.getElementById('pvCanonical');
                    const pvDesc = document.getElementById('pvMetaDesc');

                    if (pvTitle) {
                        pvTitle.textContent = (seoTitleVal || (titleVal + ' | <?= e(app_config("name")) ?>'));
                    }
                    if (pvUrl) {
                        pvUrl.textContent = (canonicalVal || ('<?= e(rtrim(base_url("/blog/"), "/")) ?>/' + (slugVal || titleVal.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, ''))));
                    }
                    if (pvDesc) {
                        pvDesc.textContent = (metaDescVal || excerptVal || 'Brief search engine snippet preview will appear here as you write your post content.');
                    }
                }

                function slugifyText(text) {
                    return text.toString().toLowerCase().trim()
                        .replace(/[^\w\s-]/g, '')
                        .replace(/[\s_-]+/g, '-')
                        .replace(/^-+|-+$/g, '');
                }

                function transliterateDevanagariJS(text) {
                    const charMap = {
                        'अ': 'a', 'आ': 'aa', 'इ': 'i', 'ई': 'ee', 'उ': 'u', 'ऊ': 'oo', 'ऋ': 'ri',
                        'ए': 'e', 'ऐ': 'ai', 'ओ': 'o', 'औ': 'au', 'अं': 'an', 'अः': 'ah',
                        'क': 'k', 'ख': 'kh', 'ग': 'g', 'घ': 'gh', 'ङ': 'ng',
                        'च': 'ch', 'छ': 'chh', 'ज': 'j', 'झ': 'jh', 'ञ': 'ny',
                        'ट': 't', 'ठ': 'th', 'ड': 'd', 'ढ': 'dh', 'ण': 'n',
                        'त': 't', 'थ': 'th', 'द': 'd', 'ध': 'dh', 'न': 'n',
                        'प': 'p', 'फ': 'f', 'ब': 'b', 'भ': 'bh', 'म': 'm',
                        'य': 'y', 'र': 'r', 'ल': 'l', 'व': 'v', 'श': 'sh', 'ष': 'sh', 'स': 's', 'ह': 'h',
                        'क्ष': 'ksh', 'त्र': 'tra', 'ज्ञ': 'gya', 'श्र': 'shra',
                        'ा': 'a', 'ि': 'i', 'ी': 'ee', 'ु': 'u', 'ू': 'oo', 'ृ': 'ri',
                        'े': 'e', 'ै': 'ai', 'ो': 'o', 'ौ': 'au', 'ं': 'n', 'ँ': 'n', 'ः': 'h',
                        '्': '', '़': '', '।': '.', '॥': '.'
                    };
                    let result = '';
                    for (let i = 0; i < text.length; i++) {
                        const char = text[i];
                        result += charMap[char] !== undefined ? charMap[char] : char;
                    }
                    return result.replace(/[^a-zA-Z0-9\s-]/g, ' ').replace(/\s+/g, ' ').trim();
                }

                async function translateHindiTitle(force = false) {
                    const hindiInput = document.getElementById('blogTitleHindi');
                    const enInput = document.getElementById('blogTitleEn');
                    const slugInput = document.querySelector('input[name="slug"]');
                    const spinner = document.getElementById('translateSpinner');

                    if (!hindiInput) return;
                    const text = hindiInput.value.trim();
                    if (!text) return;

                    // Only translate if force is true OR enInput is currently empty
                    if (!force && enInput && enInput.value.trim() !== '') {
                        return;
                    }

                    if (spinner) spinner.style.display = 'inline-block';

                    let translated = '';
                    try {
                        const url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=hi&tl=en&dt=t&q=' + encodeURIComponent(text);
                        const res = await fetch(url);
                        if (res.ok) {
                            const data = await res.json();
                            if (Array.isArray(data[0])) {
                                translated = data[0].map(item => item[0]).join('').trim();
                            }
                        }
                    } catch (e) {
                        console.warn('Online translation failed, falling back to transliteration', e);
                    }

                    if (!translated) {
                        translated = transliterateDevanagariJS(text);
                    }

                    if (translated) {
                        // Title-case the result
                        const titleCased = translated.replace(/\w\S*/g, (w) => (w.replace(/^\w/, (c) => c.toUpperCase())));
                        if (enInput) enInput.value = titleCased;
                        if (slugInput && (!slugInput.value.trim() || force)) {
                            slugInput.value = slugifyText(translated);
                        }
                        updateLiveSEOPreview();
                    }

                    if (spinner) spinner.style.display = 'none';
                }

                function autoTranslateIfEmpty() {
                    const enInput = document.getElementById('blogTitleEn');
                    if (enInput && !enInput.value.trim()) {
                        translateHindiTitle(false);
                    }
                }

                function syncSlugFromEnTitle() {
                    const enInput = document.getElementById('blogTitleEn');
                    const slugInput = document.querySelector('input[name="slug"]');
                    if (enInput && slugInput && (!slugInput.value.trim() || slugInput.dataset.autoSlug !== 'false')) {
                        slugInput.value = slugifyText(enInput.value);
                    }
                    updateLiveSEOPreview();
                }

                function rejectBlog(id) {
                    Swal.fire({
                        title: 'Reject Blog Post',
                        input: 'text',
                        inputLabel: 'Rejection Reason',
                        inputPlaceholder: 'e.g. Please correct typos in title...',
                        showCancelButton: true,
                        confirmButtonText: 'Submit Rejection',
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        preConfirm: (value) => {
                            if (!value) {
                                Swal.showValidationMessage('Rejection reason is required');
                            }
                            return value;
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            let form = document.createElement('form');
                            form.method = 'POST';
                            form.innerHTML = `
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_blog_status">
                                <input type="hidden" name="id" value="${id}">
                                <input type="hidden" name="status" value="rejected">
                                <input type="hidden" name="rejection_reason" value="${result.value}">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                // Auto-clean any HTML tags pasted into Excerpt or Meta Description
                document.addEventListener('DOMContentLoaded', function() {
                    const form = document.querySelector('#createBlogForm');
                    if (!form) return;

                    const excerptElem = form.querySelector('textarea[name="excerpt"]');
                    const metaDescElem = form.querySelector('textarea[name="meta_description"]');

                    if (excerptElem) {
                        ['blur', 'change'].forEach(evt => {
                            excerptElem.addEventListener(evt, function() {
                                if (/<[a-z][\s\S]*>/i.test(this.value)) {
                                    this.value = stripHtmlToCleanText(this.value);
                                }
                                updateLiveSEOPreview();
                            });
                        });
                    }

                    if (metaDescElem) {
                        ['blur', 'change'].forEach(evt => {
                            metaDescElem.addEventListener(evt, function() {
                                if (/<[a-z][\s\S]*>/i.test(this.value)) {
                                    this.value = stripHtmlToCleanText(this.value);
                                }
                                updateLiveSEOPreview();
                            });
                        });
                    }

                    // Sanitize immediately on load in case pre-filled values have raw HTML tags
                    if (excerptElem && /<[a-z][\s\S]*>/i.test(excerptElem.value)) {
                        excerptElem.value = stripHtmlToCleanText(excerptElem.value);
                    }
                    if (metaDescElem && /<[a-z][\s\S]*>/i.test(metaDescElem.value)) {
                        metaDescElem.value = stripHtmlToCleanText(metaDescElem.value);
                    }
                    updateLiveSEOPreview();
                });
                }
                </script>
            <?php elseif ($module === 'categories'): ?>
                <?php
                $categories = $categoryModel->allWithPostCount();
                $success = flash('admin_success');
                $error = flash('admin_error');
                $editCatId = (int)($_GET['edit_id'] ?? 0);
                $editCat = $editCatId > 0 ? $categoryModel->find($editCatId) : null;
                ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h2 class="mb-0 fw-bold"><i class="fa-solid fa-folder-tree text-success me-2"></i>Blog Categories</h2>
                        <p class="text-muted mb-0 small">Create, edit, and organize article categories across the website.</p>
                    </div>
                </div>

                <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><?= e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?= e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>

                <div class="row g-4">
                    <!-- Left Side: Add / Edit Form Card -->
                    <div class="col-lg-4">
                        <div class="admin-card h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <h5 class="mb-0 fw-bold text-dark">
                                    <i class="fa-solid <?= $editCat ? 'fa-pen-to-square text-primary' : 'fa-plus-circle text-success' ?> me-2"></i>
                                    <?= $editCat ? 'Edit Category' : 'Add New Category' ?>
                                </h5>
                                <?php if ($editCat): ?>
                                    <a href="?module=categories" class="btn btn-sm btn-outline-secondary">Cancel</a>
                                <?php endif; ?>
                            </div>

                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save_category">
                                <?php if ($editCat): ?>
                                    <input type="hidden" name="id" value="<?= (int)$editCat['id'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" placeholder="e.g., अवधी साहित्य (Awadhi Literature)" value="<?= e($editCat['name'] ?? '') ?>" required>
                                    <div class="form-text">Name displayed in headers, post metadata, and category filters.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Slug (URL identifier)</label>
                                    <input type="text" name="slug" class="form-control" placeholder="e.g., awadhi-literature" value="<?= e($editCat['slug'] ?? '') ?>">
                                    <div class="form-text">Optional. If left blank, it will be automatically generated from the category name.</div>
                                </div>

                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn <?= $editCat ? 'btn-primary' : 'btn-success' ?> fw-semibold">
                                        <i class="fa-solid <?= $editCat ? 'fa-check' : 'fa-plus' ?> me-1"></i>
                                        <?= $editCat ? 'Update Category' : 'Create Category' ?>
                                    </button>
                                    <?php if ($editCat): ?>
                                        <a href="?module=categories" class="btn btn-light border">Cancel Editing</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Right Side: Categories Data Table -->
                    <div class="col-lg-8">
                        <div class="admin-card">
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-list me-2"></i>Existing Categories</h5>
                                <span class="badge bg-success rounded-pill px-3 py-2 fs-6"><?= count($categories) ?> Categories</span>
                            </div>

                            <?php if (empty($categories)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-folder-open text-secondary mb-3 display-5"></i>
                                    <p class="mb-0">No categories found. Create your first category using the form.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 60px;">ID</th>
                                                <th>Category Name</th>
                                                <th>Slug</th>
                                                <th class="text-center">Associated Posts</th>
                                                <th class="text-end" style="width: 140px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($categories as $cat): ?>
                                                <tr class="<?= ($editCatId === (int)$cat['id']) ? 'table-warning' : '' ?>">
                                                    <td class="fw-bold text-secondary">#<?= (int)$cat['id'] ?></td>
                                                    <td>
                                                        <span class="fw-bold text-dark"><?= e($cat['name']) ?></span>
                                                    </td>
                                                    <td>
                                                        <code class="bg-light px-2 py-1 rounded text-dark small"><?= e($cat['slug']) ?></code>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-secondary rounded-pill px-2.5 py-1.5"><?= (int)($cat['post_count'] ?? 0) ?> Posts</span>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="?module=categories&edit_id=<?= (int)$cat['id'] ?>" class="btn btn-outline-primary" title="Edit Category">
                                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                                            </a>
                                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete category \'<?= e(addslashes($cat['name'])) ?>\'?');">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="delete_category">
                                                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                                                <button type="submit" class="btn btn-outline-danger" title="Delete Category">
                                                                    <i class="fa-solid fa-trash-can"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php elseif ($module === 'campaigns'): ?>
                <?php
                $campaigns = $content->allCampaigns();
                $success = flash('admin_success');
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editCampaign = $editId > 0 ? $content->findCampaign($editId) : null;
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="mb-0">Campaign Management</h2>
                        <div class="d-flex gap-2">
                            <?php if ($editId > 0): ?>
                                <a href="?module=campaigns" class="btn btn-outline-dark"><i class="fa-solid fa-plus me-2"></i>Add New</a>
                            <?php endif; ?>
                            <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#campaignForm">
                                <i class="fa-solid <?= $editCampaign ? 'fa-eye' : 'fa-plus' ?> me-2"></i><?= $editCampaign ? 'View Form' : 'Add New' ?>
                            </button>
                        </div>
                    </div>
                    <div class="collapse mb-3 <?= $editCampaign ? 'show' : '' ?>" id="campaignForm">
                        <div class="card card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $editCampaign ? 'update_campaign' : 'create_campaign' ?>">
                                <input type="hidden" name="existing_image" id="campaign_existing_image" value="<?= e($editCampaign['image'] ?? '') ?>">
                                <?php if ($editCampaign): ?>
                                    <input type="hidden" name="id" value="<?= $editCampaign['id'] ?>">
                                <?php endif; ?>
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Title (Hindi) *</label>
                                        <input type="text" name="title" class="form-control" value="<?= e($editCampaign['title'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Category *</label>
                                        <select name="category" class="form-select">
                                            <option value="unity" <?= ($editCampaign['category'] ?? 'unity') === 'unity' ? 'selected' : '' ?>>राष्ट्रीय एकता (Unity)</option>
                                            <option value="environment" <?= ($editCampaign['category'] ?? '') === 'environment' ? 'selected' : '' ?>>पर्यावरण व संरक्षण (Environment)</option>
                                            <option value="education" <?= ($editCampaign['category'] ?? '') === 'education' ? 'selected' : '' ?>>शिक्षा व कौशल (Education & Skills)</option>
                                            <option value="culture" <?= ($editCampaign['category'] ?? '') === 'culture' ? 'selected' : '' ?>>भाषा एवं संस्कृति (Language & Culture)</option>
                                            <option value="welfare" <?= ($editCampaign['category'] ?? '') === 'welfare' ? 'selected' : '' ?>>जन कल्याण (Social Welfare)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label">English Title *</label>
                                        <input type="text" name="en_title" class="form-control" value="<?= e($editCampaign['en_title'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Display Sort Order</label>
                                        <input type="number" name="sort_order" class="form-control" value="<?= e((string)($editCampaign['sort_order'] ?? 0)) ?>" placeholder="0">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Goal Amount (₹)</label>
                                        <input type="number" name="goal_amount" class="form-control" value="<?= e((string)($editCampaign['goal_amount'] ?? 0)) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Raised Amount (₹)</label>
                                        <input type="number" name="raised_amount" class="form-control" value="<?= e((string)($editCampaign['raised_amount'] ?? 0)) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="active" <?= ($editCampaign['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="closed" <?= ($editCampaign['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label font-semibold mb-0">Cover Image</label>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="openCampaignMediaModal()">
                                                <i class="fa-solid fa-photo-film me-1"></i> Gallery
                                            </button>
                                        </div>
                                        
                                        <!-- Campaign Preview Wrap -->
                                        <div id="campaign_preview_container" class="mb-2 <?= empty($editCampaign['image']) ? 'd-none' : '' ?>">
                                            <div class="position-relative rounded border overflow-hidden bg-light text-center" style="cursor: pointer;" onclick="openCampaignMediaModal()" title="Click to choose from media gallery">
                                                <img id="campaign_img_preview" src="<?= !empty($editCampaign['image']) ? e(ps_resolve_img($editCampaign['image'], 'assets/images/slider_final_1.webp')) : '' ?>" class="img-fluid w-100" style="max-height: 140px; object-fit: cover;" onerror="this.onerror=null; this.src='<?= e(base_url('assets/images/slider_final_1.webp')) ?>';">
                                                <div class="position-absolute bottom-0 start-0 end-0 py-1 px-2 bg-dark bg-opacity-75 text-white small d-flex justify-content-between align-items-center">
                                                    <span class="text-truncate me-2" style="font-size: 11px;" id="campaign_img_filename"><?= e($editCampaign['image'] ?? '') ?></span>
                                                    <span class="badge bg-primary" style="font-size: 10px;"><i class="fa-solid fa-pen me-1"></i> Change</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2 mt-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary flex-fill py-1" onclick="openCampaignMediaModal()">
                                                    <i class="fa-solid fa-images me-1"></i> Choose from Gallery
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-1" onclick="removeCampaignImage()" title="Remove image">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Empty State Box -->
                                        <div id="campaign_empty_box" class="p-3 rounded border-2 border-dashed text-center bg-light mb-2 <?= !empty($editCampaign['image']) ? 'd-none' : '' ?>" onclick="openCampaignMediaModal()" style="cursor: pointer;">
                                            <i class="fa-solid fa-cloud-arrow-up fa-lg text-primary mb-1 d-block"></i>
                                            <div class="fw-semibold text-secondary small">Click to Choose Campaign Image</div>
                                            <div class="text-muted" style="font-size: 10px;">Select from server gallery or upload new</div>
                                        </div>

                                        <input type="file" name="image" id="campaign_file_input" class="form-control form-control-sm" accept="image/*" onchange="handleDirectCampaignUpload(this)">
                                        <div class="form-text text-muted" style="font-size: 11px;">Upload directly or pick from media gallery</div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check form-switch bg-light p-3 rounded border">
                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="is_primary" value="1" id="isPrimaryCheck" <?= !empty($editCampaign['is_primary']) ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold text-dark" for="isPrimaryCheck">
                                                <i class="fa-solid fa-star text-warning me-1"></i> Flagship / Primary Campaign
                                            </label>
                                            <div class="form-text text-muted">Selecting this sets the campaign as the #1 Flagship campaign across the website home page, presentation spotlight, and footer.</div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Excerpt</label>
                                        <textarea name="excerpt" class="form-control" rows="2"><?= e($editCampaign['excerpt'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Full Description</label>
                                        <textarea name="content" id="causeContentEditor" class="form-control" rows="5"><?= e($editCampaign['content'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary"><?= $editId > 0 ? 'Update Campaign' : 'Create Campaign' ?></button>
                                        <?php if ($editId > 0): ?>
                                            <a href="?module=campaigns" class="btn btn-outline-secondary">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Campaign Title</th><th>Category</th><th>Goal</th><th>Raised</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($campaigns as $c): ?>
                                    <tr class="<?= !empty($c['is_primary']) ? 'table-warning' : '' ?>">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="fw-bold"><?= e($c['title']) ?></span>
                                                <?php if (!empty($c['is_primary'])): ?>
                                                    <span class="badge text-bg-warning"><i class="fa-solid fa-star me-1"></i>Primary</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><?= e($c['en_title'] ?? '') ?> (<?= e($c['slug'] ?? '') ?>)</small>
                                        </td>
                                        <td><span class="badge text-bg-info"><?= e(ucfirst($c['category'] ?? 'unity')) ?></span></td>
                                        <td>₹<?= number_format((float)$c['goal_amount']) ?></td>
                                        <td>₹<?= number_format((float)$c['raised_amount']) ?></td>
                                        <td><span class="badge text-bg-<?= $c['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($c['status']) ?></span></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <?php if (empty($c['is_primary'])): ?>
                                                    <form method="post" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="set_primary_campaign">
                                                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Set as Primary Campaign"><i class="fa-solid fa-star me-1"></i>Make Primary</button>
                                                    </form>
                                                <?php endif; ?>
                                                <a href="?module=campaigns&edit_id=<?= $c['id'] ?>#campaignForm" class="btn btn-sm btn-outline-dark">Edit</a>
                                                <form method="post" onsubmit="return confirm('Delete this cause?')" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_campaign">
                                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($module === 'events'): ?>
                <?php
                $events = $content->allEvents();
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editEvent = $editId > 0 ? $content->findEvent($editId) : null;
                $success = flash('admin_success');
                $error = flash('admin_error');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success shadow-sm mb-3"><i class="fa-solid fa-circle-check me-2"></i><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger shadow-sm mb-3"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>Events Management</h2>
                        <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#eventForm"><?= $editEvent ? 'Editing Event' : '+ Add New Event' ?></button>
                    </div>
                    <div class="collapse mb-3 <?= $editEvent ? 'show' : '' ?>" id="eventForm">
                        <div class="card card-body shadow-sm">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $editEvent ? 'update_event' : 'create_event' ?>">
                                <input type="hidden" name="existing_image" id="event_existing_image" value="<?= e($editEvent['image'] ?? '') ?>">
                                <?php if ($editEvent): ?>
                                    <input type="hidden" name="id" value="<?= $editEvent['id'] ?>">
                                <?php endif; ?>
                                <div class="row g-3">
                                    <div class="col-md-12"><label class="form-label font-semibold">Title *</label><input type="text" name="title" class="form-control" value="<?= e($editEvent['title'] ?? '') ?>" required></div>
                                    <div class="col-md-4"><label class="form-label font-semibold">Date</label><input type="date" name="event_date" class="form-control" value="<?= e($editEvent['event_date'] ?? '') ?>"></div>
                                    <div class="col-md-4"><label class="form-label font-semibold">Location</label><input type="text" name="location" class="form-control" value="<?= e($editEvent['location'] ?? '') ?>"></div>
                                    <div class="col-md-4"><label class="form-label font-semibold">Status</label><select name="status" class="form-select"><option value="upcoming" <?= ($editEvent['status'] ?? '') === 'upcoming' ? 'selected' : '' ?>>Upcoming</option><option value="past" <?= ($editEvent['status'] ?? '') === 'past' ? 'selected' : '' ?>>Past</option></select></div>
                                    
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label font-semibold mb-0">Cover Image</label>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="openEventMediaModal()">
                                                <i class="fa-solid fa-photo-film me-1"></i> Gallery
                                            </button>
                                        </div>
                                        
                                        <!-- Event Preview Wrap -->
                                        <div id="event_preview_container" class="mb-2 <?= empty($editEvent['image']) ? 'd-none' : '' ?>">
                                            <div class="position-relative rounded border overflow-hidden bg-light text-center" style="cursor: pointer;" onclick="openEventMediaModal()" title="Click to choose from media gallery">
                                                <img id="event_img_preview" src="<?= !empty($editEvent['image']) ? e(ps_resolve_img($editEvent['image'], 'assets/images/slider_final_1.webp')) : '' ?>" class="img-fluid w-100" style="max-height: 140px; object-fit: cover;" onerror="this.onerror=null; this.src='<?= e(base_url('assets/images/slider_final_1.webp')) ?>';">
                                                <div class="position-absolute bottom-0 start-0 end-0 py-1 px-2 bg-dark bg-opacity-75 text-white small d-flex justify-content-between align-items-center">
                                                    <span class="text-truncate me-2" style="font-size: 11px;" id="event_img_filename"><?= e($editEvent['image'] ?? '') ?></span>
                                                    <span class="badge bg-primary" style="font-size: 10px;"><i class="fa-solid fa-pen me-1"></i> Change</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2 mt-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary flex-fill py-1" onclick="openEventMediaModal()">
                                                    <i class="fa-solid fa-images me-1"></i> Choose from Gallery
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger py-1" onclick="removeEventImage()" title="Remove image">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Empty State Box -->
                                        <div id="event_empty_box" class="p-3 rounded border-2 border-dashed text-center bg-light mb-2 <?= !empty($editEvent['image']) ? 'd-none' : '' ?>" onclick="openEventMediaModal()" style="cursor: pointer;">
                                            <i class="fa-solid fa-cloud-arrow-up fa-lg text-primary mb-1 d-block"></i>
                                            <div class="fw-semibold text-secondary small">Click to Choose Event Image</div>
                                            <div class="text-muted" style="font-size: 10px;">Select from server gallery or upload new</div>
                                        </div>

                                        <input type="file" name="image" id="event_file_input" class="form-control form-control-sm" accept="image/*" onchange="handleDirectEventUpload(this)">
                                        <div class="form-text text-muted" style="font-size: 11px;">Upload directly or pick from media gallery</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label font-semibold">Or Image URL / Path</label>
                                        <input type="text" name="image_url" id="event_image_url_input" class="form-control" placeholder="https://example.com/image.jpg or assets/images/..." oninput="if(this.value){document.getElementById('event_existing_image').value=this.value;}">
                                        <small class="text-muted">Enter direct image link if not uploading file</small>
                                    </div>

                                    <div class="col-md-12"><label class="form-label font-semibold">Excerpt / Summary</label><textarea name="excerpt" class="form-control" rows="2"><?= e($editEvent['excerpt'] ?? '') ?></textarea></div>
                                    <div class="col-md-12"><label class="form-label font-semibold">Detailed Content</label><textarea name="content" class="form-control" rows="4"><?= e($editEvent['content'] ?? '') ?></textarea></div>
                                    <div class="col-12"><button type="submit" class="btn btn-primary font-semibold"><i class="fa-solid fa-save me-1"></i> Save Event</button></div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <table class="table align-middle">
                        <thead><tr><th>Image</th><th>Title</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($events as $ev): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($ev['image'])): ?>
                                        <img src="<?= e(ps_resolve_img($ev['image'], 'assets/images/slider_final_1.webp')) ?>" class="rounded" style="width:48px; height:48px; object-fit:cover;">
                                    <?php else: ?>
                                        <span class="badge text-bg-light border text-muted">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($ev['title']) ?></td>
                                <td><?= e($ev['event_date']) ?></td>
                                <td><span class="badge text-bg-<?= $ev['status'] === 'upcoming' ? 'primary' : 'secondary' ?>"><?= ucfirst($ev['status']) ?></span></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="?module=events&edit_id=<?= $ev['id'] ?>#eventForm" class="btn btn-sm btn-outline-dark">Edit</a>
                                        <form method="post" onsubmit="return confirm('Delete?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_event"><input type="hidden" name="id" value="<?= $ev['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Del</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($module === 'gallery'): ?>
                
                <?php
                $gallery = $content->allGallery();
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="mb-0">Gallery Bank</h2>
                        <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#galleryForm">Upload Image</button>
                    </div>
                    <div class="collapse mb-4" id="galleryForm">
                        <div class="card card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="create_gallery">
                                <div class="row g-3">
                                    <div class="col-md-8"><input type="text" name="title" class="form-control" placeholder="Alt Title (Applies to all)"></div>
                                    <div class="col-md-4"><input type="file" name="images[]" class="form-control" multiple required></div>
                                    <div class="col-12"><button type="submit" class="btn btn-primary">Start Upload</button></div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($gallery as $img): ?>
                            <div class="col-md-2">
                                <div class="card h-100 position-relative">
                                    <img src="<?= e(base_url($img['image'])) ?>" class="card-img-top object-fit-cover" style="height:120px">
                                                                        <form method="post" class="position-absolute top-0 end-0 p-1" onsubmit="return confirm('Delete this image?')">

                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="id" value="<?= $img['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger py-0 px-1"><i class="fa-solid fa-times"></i></button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($module === 'newspaper'): ?>
                <?php
                $cuttings = $content->allNewspaperCuttings();
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="mb-0">Newspaper Cuttings</h2>
                        <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#newspaperForm">Upload Cuttings</button>
                    </div>
                    <div class="collapse mb-4" id="newspaperForm">
                        <div class="card card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="create_newspaper">
                                <div class="row g-3">
                                    <div class="col-md-8"><input type="text" name="title" class="form-control" placeholder="Alt Title (Applies to all selected)"></div>
                                    <div class="col-md-4"><input type="file" name="images[]" class="form-control" multiple required></div>
                                    <div class="col-12"><button type="submit" class="btn btn-primary">Start Upload</button></div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($cuttings as $cutting): ?>
                            <div class="col-md-2">
                                <div class="card h-100 position-relative">
                                    <img src="<?= e(base_url($cutting['image'])) ?>" class="card-img-top object-fit-cover" style="height:120px">
                                    <form method="post" class="position-absolute top-0 end-0 p-1" onsubmit="return confirm('Delete this item?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_newspaper">
                                        <input type="hidden" name="id" value="<?= $cutting['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger py-0 px-1"><i class="fa-solid fa-times"></i></button>
                                    </form>
                                    <div class="p-1 small text-truncate text-center"><?= e($cutting['title'] ?: 'Untitled') ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($module === 'green_gang_stickers'): ?>
                <?php
                $stickers = $content->allGreenGangStickersAdmin();
                $success = flash('admin_success');
                $adminErr = flash('admin_error');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i><?= e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
                    <?php if ($adminErr): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($adminErr) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                        <div>
                            <h2 class="mb-1 text-success"><i class="fa-solid fa-note-sticky me-2"></i>Green Gang Stickers (ग्रीन गैंग स्टिकर्स)</h2>
                            <p class="text-muted mb-0 small">Upload and manage shareable digital stickers and posters for the Green Gang movement page.</p>
                        </div>
                        <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#stickerUploadForm">
                            <i class="fa-solid fa-plus me-1"></i> Upload New Sticker
                        </button>
                    </div>

                    <div class="collapse mb-4" id="stickerUploadForm">
                        <div class="card card-body bg-light border-success">
                            <h5 class="card-title text-success mb-3"><i class="fa-solid fa-upload me-2"></i>Upload Green Gang Digital Sticker</h5>
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="create_green_gang_sticker">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label font-bold">Sticker Title (शीर्षक / स्लोगन)</label>
                                        <input type="text" name="title" class="form-control" placeholder="e.g. ग्रीन मॉर्निंग • हरित प्रभात (Optional if uploading multiple)">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label font-bold">Tagline / Description (उप-शीर्षक / विवरण)</label>
                                        <input type="text" name="tagline" class="form-control" placeholder="e.g. दैनिक प्रकृति व हरियाली संस्कार स्टिकर">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label font-bold">Sticker Image Files (स्टिकर चित्र - एक या अधिक चुनें) <span class="text-danger">*</span></label>
                                        <input type="file" name="sticker_images[]" class="form-control" accept="image/*" multiple required>
                                        <small class="text-muted">You can select multiple images at once (PNG / WebP / JPG recommended).</small>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label font-bold">Sort Order (क्रम)</label>
                                        <input type="number" name="sort_order" class="form-control" value="0">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label font-bold">Status (स्थिति)</label>
                                        <select name="status" class="form-select">
                                            <option value="active">Active (सार्वजनिक)</option>
                                            <option value="hidden">Hidden (छिपा हुआ)</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <button type="submit" class="btn btn-success px-4"><i class="fa-solid fa-cloud-arrow-up me-1"></i> Save & Publish Sticker</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="row g-4">
                        <?php if (empty($stickers)): ?>
                            <div class="col-12 text-center py-5 text-muted">
                                <i class="fa-solid fa-note-sticky fa-3x mb-3 text-secondary"></i>
                                <p>No stickers uploaded yet. Click "Upload New Sticker" to add one.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($stickers as $st): ?>
                                <div class="col-md-4 col-lg-3">
                                    <div class="card h-100 shadow-sm border-0 bg-white rounded-3 overflow-hidden position-relative group">
                                        <div class="position-relative bg-light p-3 text-center border-bottom" style="height: 200px; display: flex; align-items: center; justify-content: center;">
                                            <img src="<?= e(base_url($st['image'])) ?>" alt="<?= e($st['title']) ?>" class="img-fluid object-fit-contain" style="max-height: 170px;">
                                            <span class="badge <?= ($st['status'] ?? 'active') === 'active' ? 'bg-success' : 'bg-secondary' ?> position-absolute top-0 start-0 m-2">
                                                <?= e(ucfirst($st['status'] ?? 'active')) ?>
                                            </span>
                                        </div>
                                        <div class="card-body p-3 d-flex flex-column justify-content-between">
                                            <div>
                                                <h6 class="card-title font-bold text-dark mb-1 text-truncate" title="<?= e($st['title']) ?>"><?= e($st['title']) ?></h6>
                                                <p class="card-text text-muted small mb-2 text-truncate-2" style="min-height: 38px; font-size: 12px;"><?= e($st['tagline'] ?: 'No description') ?></p>
                                            </div>
                                            <div class="pt-2 border-top d-flex align-items-center justify-content-between">
                                                <a href="<?= e(base_url($st['image'])) ?>" target="_blank" class="btn btn-sm btn-outline-success py-1 px-2" title="Preview Image">
                                                    <i class="fa-solid fa-eye"></i> View
                                                </a>
                                                <form method="post" onsubmit="return confirm('Are you sure you want to delete this sticker?')" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_green_gang_sticker">
                                                    <input type="hidden" name="id" value="<?= $st['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Sticker">
                                                        <i class="fa-solid fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($module === 'about_photos'): ?>
                <?php
                $statusFilter = $_GET['status'] ?? 'all';
                $searchQuery = trim($_GET['q'] ?? '');
                $allPhotos = $photoModel->all($statusFilter, $searchQuery);
                $totalCount = $photoModel->countAll();
                $publishedCount = $photoModel->countPublished();
                $hiddenCount = max(0, $totalCount - $publishedCount);
                $nextOrder = $photoModel->getNextOrder();
                $success = flash('admin_success');
                $adminErr = flash('admin_error');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i><?= e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
                    <?php if ($adminErr): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-exclamation me-2"></i><?= e($adminErr) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>

                    <!-- Module Header -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h2 class="mb-0 fw-bold"><i class="fa-solid fa-camera-retro text-success me-2"></i>About Page: Personal Photographs</h2>
                                <span class="badge bg-dark rounded-pill"><?= $totalCount ?></span>
                            </div>
                            <p class="text-muted small mb-0">Manage photographs of Pradeep Sarang displayed in the "जीवन के कुछ यादगार पल (Personal Moments)" section on the public About page.</p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <a href="<?= e(base_url('/about')) ?>#personal-moments" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview on public website">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View on About Page
                            </a>
                            <button class="btn btn-success btn-sm px-3 fw-semibold shadow-xs" type="button" data-bs-toggle="collapse" data-bs-target="#uploadPhotoCollapse" aria-expanded="false" id="uploadPhotoButton">
                                <i class="fa-solid fa-plus me-1"></i> + Upload Photo
                            </button>
                        </div>
                    </div>

                    <!-- Metrics Badges Ribbon -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Total Photographs</div>
                                    <h3 class="mb-0 fw-bold text-dark"><?= $totalCount ?></h3>
                                </div>
                                <div class="w-10 h-10 rounded-circle bg-dark text-white d-flex align-items-center justify-center p-2"><i class="fa-solid fa-images fs-5"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Published on Website</div>
                                    <h3 class="mb-0 fw-bold text-success"><?= $publishedCount ?></h3>
                                </div>
                                <div class="w-10 h-10 rounded-circle bg-success text-white d-flex align-items-center justify-center p-2"><i class="fa-solid fa-eye fs-5"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted small fw-semibold">Hidden / Drafts</div>
                                    <h3 class="mb-0 fw-bold text-secondary"><?= $hiddenCount ?></h3>
                                </div>
                                <div class="w-10 h-10 rounded-circle bg-secondary text-white d-flex align-items-center justify-center p-2"><i class="fa-solid fa-eye-slash fs-5"></i></div>
                            </div>
                        </div>
                    </div>

                    <!-- Upload Form Collapse -->
                    <div class="collapse mb-4" id="uploadPhotoCollapse">
                        <div class="card card-body bg-light border-0 shadow-sm rounded-3 p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0 fw-bold text-success"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload New Photograph / नई तस्वीर जोड़ें</h4>
                                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#uploadPhotoCollapse" aria-label="Close"></button>
                            </div>
                            <form method="post" enctype="multipart/form-data" id="newPhotoForm">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save_personal_photo">
                                <input type="hidden" name="id" value="0">

                                <div class="row g-3">
                                    <!-- Photo File with Live Preview -->
                                    <div class="col-md-5">
                                        <label class="form-label fw-semibold">Select Photograph <span class="text-danger">*</span></label>
                                        <input type="file" name="photo" id="photoFileInput" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg" required onchange="previewUploadImage(this, 'uploadPreviewImg', 'uploadPreviewBox')">
                                        <div class="form-text small">Accepted: PNG, JPG, JPEG, WebP (Max 15MB). <strong>All formats are automatically converted to .webp</strong>, and initial uploaded files are deleted.</div>

                                        <div id="uploadPreviewBox" class="mt-3 p-2 bg-white rounded-3 border text-center" style="display:none;">
                                            <div class="text-muted small mb-1">Image Preview:</div>
                                            <img id="uploadPreviewImg" src="" alt="Preview" class="img-fluid rounded object-fit-contain" style="max-height: 200px;">
                                        </div>
                                    </div>

                                    <div class="col-md-7">
                                        <div class="row g-3">
                                            <!-- Title -->
                                            <div class="col-md-12">
                                                <label class="form-label fw-semibold">Photograph Title / शीर्षक <span class="text-muted small">(Optional)</span></label>
                                                <input type="text" name="title" class="form-control" placeholder="e.g. स्वामी विवेकानंद युवा पुरस्कार अलंकरण (राजभवन)">
                                            </div>

                                            <!-- Short Caption -->
                                            <div class="col-md-12">
                                                <label class="form-label fw-semibold">Short Caption / संक्षिप्त विवरण <span class="text-muted small">(Optional)</span></label>
                                                <textarea name="caption" rows="2" class="form-control" placeholder="Brief context or memorable background about this moment..."></textarea>
                                            </div>

                                            <!-- Year / Date -->
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Approx. Year (वर्ष) <span class="text-muted small">(Optional)</span></label>
                                                <input type="text" name="photo_year" class="form-control" placeholder="e.g. 1991 or 2024">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Exact Date (दिनांक) <span class="text-muted small">(Optional)</span></label>
                                                <input type="date" name="photo_date" class="form-control">
                                            </div>

                                            <!-- Location & Alt text -->
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Location / स्थान <span class="text-muted small">(Optional)</span></label>
                                                <input type="text" name="location" class="form-control" placeholder="e.g. कमरावां, बाराबंकी or लखनऊ">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Accessibility Alt Text <span class="text-muted small">(Optional)</span></label>
                                                <input type="text" name="alt_text" class="form-control" placeholder="Descriptive label for screen readers">
                                            </div>

                                            <!-- Display Order & Status -->
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Display Order / क्रम</label>
                                                <input type="number" name="display_order" class="form-control" value="<?= $nextOrder ?>" min="0">
                                                <div class="form-text small">Lower numbers appear first on the page (1, 2, 3...).</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Publish Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="published" selected>Published (Visible on About page)</option>
                                                    <option value="hidden">Hidden / Draft (Internal only)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 text-end pt-2 border-top">
                                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-toggle="collapse" data-bs-target="#uploadPhotoCollapse">Cancel</button>
                                        <button type="submit" class="btn btn-success px-4 fw-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> Save & Publish Photograph</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Search, Filters, and Bulk Order Bar -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 bg-light p-2.5 rounded-3 border">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="text-muted small fw-semibold me-1">Filter Status:</span>
                            <a href="?module=about_photos&status=all<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary' ?> rounded-pill px-3">All (<?= $totalCount ?>)</a>
                            <a href="?module=about_photos&status=published<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="btn btn-sm <?= $statusFilter === 'published' ? 'btn-success' : 'btn-outline-secondary' ?> rounded-pill px-3">Published (<?= $publishedCount ?>)</a>
                            <a href="?module=about_photos&status=hidden<?= $searchQuery ? '&q=' . urlencode($searchQuery) : '' ?>" class="btn btn-sm <?= $statusFilter === 'hidden' ? 'btn-secondary' : 'btn-outline-secondary' ?> rounded-pill px-3">Hidden (<?= $hiddenCount ?>)</a>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <form method="get" class="d-flex align-items-center gap-1">
                                <input type="hidden" name="module" value="about_photos">
                                <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="q" class="form-control" placeholder="Search title/year/location..." value="<?= e($searchQuery) ?>" style="min-width: 180px;">
                                    <button class="btn btn-outline-secondary" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                                </div>
                                <?php if ($searchQuery): ?>
                                    <a href="?module=about_photos&status=<?= e($statusFilter) ?>" class="btn btn-sm btn-outline-danger" title="Clear Search"><i class="fa-solid fa-times"></i></a>
                                <?php endif; ?>
                            </form>
                            <?php if (!empty($allPhotos)): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary whitespace-nowrap" id="saveAllOrdersBtn" onclick="submitReorderForm()">
                                    <i class="fa-solid fa-sort me-1"></i> Save Orders
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (empty($allPhotos)): ?>
                        <!-- Empty State -->
                        <div class="text-center py-5 my-4 bg-light rounded-4 border border-dashed">
                            <div class="w-16 h-16 rounded-circle bg-white text-muted mx-auto mb-3 d-flex align-items-center justify-content-center border shadow-xs" style="width: 70px; height: 70px;">
                                <i class="fa-solid fa-camera-retro fs-2 text-secondary"></i>
                            </div>
                            <h4 class="fw-bold text-dark mb-1">No personal photos have been uploaded yet.</h4>
                            <p class="text-muted small max-w-md mx-auto mb-4" style="max-width: 460px;">
                                Upload personal and archival photographs of Pradeep Sarang to feature in the "जीवन के कुछ यादगार पल" gallery on the About page.
                            </p>
                            <button class="btn btn-success px-4 py-2 fw-semibold shadow-xs" type="button" data-bs-toggle="collapse" data-bs-target="#uploadPhotoCollapse" onclick="document.getElementById('photoFileInput').focus()">
                                <i class="fa-solid fa-plus me-1"></i> Upload First Photo
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="small text-muted mb-2 d-flex align-items-center gap-1">
                            <i class="fa-solid fa-arrows-up-down-left-right text-primary me-1"></i>
                            <span>Tip: Drag cards to reorder, or edit order numbers in the inputs below and click <strong>Save Orders</strong>.</span>
                        </div>

                        <!-- Gallery Cards Grid with Drag-and-Drop -->
                        <form id="reorderForm" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reorder_personal_photos">

                            <div class="row g-3" id="photoSortableContainer">
                                <?php foreach ($allPhotos as $p): ?>
                                    <?php 
                                    $imgSrc = !empty($p['thumbnail_path']) ? base_url($p['thumbnail_path']) : base_url($p['photo_path']);
                                    $largeImgSrc = base_url($p['photo_path']);
                                    $isPublished = ($p['status'] === 'published');
                                    ?>
                                    <div class="col-sm-6 col-md-4 col-xl-3 photo-sortable-card" data-id="<?= $p['id'] ?>" draggable="true">
                                        <div class="card h-100 border shadow-xs hover-shadow rounded-3 overflow-hidden position-relative">
                                            <!-- Top Status & Drag Handle Bar -->
                                            <div class="position-absolute top-0 start-0 end-0 p-2 d-flex justify-content-between align-items-center z-2 pointer-events-none" style="background: linear-gradient(180deg, rgba(0,0,0,0.65) 0%, transparent 100%);">
                                                <span class="badge bg-dark bg-opacity-75 text-white border border-light border-opacity-25 rounded-pill px-2 py-1 font-monospace small">
                                                    <i class="fa-solid fa-grip-vertical me-1 opacity-75"></i>#<?= (int)$p['display_order'] ?>
                                                </span>
                                                <span class="badge <?= $isPublished ? 'bg-success' : 'bg-secondary' ?> rounded-pill px-2.5 py-1 shadow-xs">
                                                    <i class="fa-solid <?= $isPublished ? 'fa-check' : 'fa-eye-slash' ?> me-1"></i><?= ucfirst($p['status']) ?>
                                                </span>
                                            </div>

                                            <!-- Thumbnail Image with Click-to-Enlarge Preview -->
                                            <div class="position-relative overflow-hidden bg-dark" style="height: 190px;">
                                                <img src="<?= e($imgSrc) ?>" alt="<?= e($p['alt_text'] ?: 'Photo') ?>" class="w-100 h-100 object-fit-cover transition-transform" style="cursor: zoom-in;" onclick="window.open('<?= e($largeImgSrc) ?>', '_blank')">
                                            </div>

                                            <!-- Card Body with Details -->
                                            <div class="card-body p-3 d-flex flex-col justify-content-between">
                                                <div>
                                                    <h5 class="card-title fw-bold text-dark mb-1 text-truncate" title="<?= e($p['title'] ?: 'Untitled Photo') ?>">
                                                        <?= e($p['title'] ?: 'Untitled Photograph') ?>
                                                    </h5>
                                                    <?php if (!empty($p['caption'])): ?>
                                                        <p class="card-text text-muted small mb-2 text-truncate-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 38px;">
                                                            <?= e($p['caption']) ?>
                                                        </p>
                                                    <?php else: ?>
                                                        <p class="card-text text-muted small mb-2 fst-italic" style="min-height: 38px;">(No caption provided)</p>
                                                    <?php endif; ?>

                                                    <!-- Metadata Tags -->
                                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                                        <?php if (!empty($p['photo_year'])): ?>
                                                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-calendar me-1 text-primary"></i><?= e($p['photo_year']) ?></span>
                                                        <?php elseif (!empty($p['photo_date'])): ?>
                                                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-calendar me-1 text-primary"></i><?= date('M Y', strtotime($p['photo_date'])) ?></span>
                                                        <?php endif; ?>

                                                        <?php if (!empty($p['location'])): ?>
                                                            <span class="badge bg-light text-dark border text-truncate" style="max-width: 140px;" title="<?= e($p['location']) ?>">
                                                                <i class="fa-solid fa-location-dot me-1 text-danger"></i><?= e($p['location']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="text-muted" style="font-size: 11px;">
                                                        <span>By: <?= e($p['uploader_name'] ?: 'Admin') ?></span> • 
                                                        <span><?= date('d M Y', strtotime($p['created_at'])) ?></span>
                                                    </div>
                                                </div>

                                                <!-- Card Actions Bar -->
                                                <div class="pt-3 mt-2 border-top d-flex align-items-center justify-content-between gap-1">
                                                    <!-- Inline Order Input -->
                                                    <div class="d-flex align-items-center gap-1" style="width: 80px;" title="Set manual display order">
                                                        <span class="small text-muted">Order:</span>
                                                        <input type="number" name="orders[<?= $p['id'] ?>]" value="<?= (int)$p['display_order'] ?>" class="form-control form-control-sm text-center px-1 py-0 order-input" min="0" onchange="document.getElementById('saveAllOrdersBtn').classList.add('btn-primary', 'animate-pulse')">
                                                    </div>

                                                    <div class="d-flex align-items-center gap-1">
                                                        <!-- Quick Toggle Status -->
                                                        <form method="post" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="toggle_personal_photo_status">
                                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                            <button type="submit" class="btn btn-sm <?= $isPublished ? 'btn-outline-secondary' : 'btn-outline-success' ?> p-1" title="<?= $isPublished ? 'Hide from public About page' : 'Publish to public About page' ?>" style="width: 32px; height: 30px;">
                                                                <i class="fa-solid <?= $isPublished ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                                            </button>
                                                        </form>

                                                        <!-- Edit Button -->
                                                        <button type="button" class="btn btn-sm btn-outline-primary p-1" title="Edit Photo Details" style="width: 32px; height: 30px;" onclick="openEditModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>)">
                                                            <i class="fa-solid fa-pen"></i>
                                                        </button>

                                                        <!-- Delete Button -->
                                                        <button type="button" class="btn btn-sm btn-outline-danger p-1" title="Delete Photo" style="width: 32px; height: 30px;" onclick="confirmDeletePhoto(<?= $p['id'] ?>, '<?= e(addslashes($p['title'] ?: 'Untitled')) ?>', '<?= e($imgSrc) ?>')">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Edit Photograph Modal -->
                <div class="modal fade" id="editPhotoModal" tabindex="-1" aria-labelledby="editPhotoModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg rounded-3">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save_personal_photo">
                                <input type="hidden" name="id" id="editPhotoId" value="0">

                                <div class="modal-header bg-dark text-white">
                                    <h5 class="modal-title fw-bold" id="editPhotoModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Photograph Details</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <div class="modal-body p-4">
                                    <div class="row g-3">
                                        <!-- Current Image Preview & Replace Input -->
                                        <div class="col-md-4 text-center border-end">
                                            <label class="form-label fw-semibold d-block text-start">Current Image</label>
                                            <div class="p-2 bg-light rounded-3 border mb-3">
                                                <img id="editCurrentPhotoImg" src="" alt="Photo" class="img-fluid rounded object-fit-contain" style="max-height: 180px;">
                                            </div>
                                            <label class="form-label fw-semibold d-block text-start small">Replace Image (Optional):</label>
                                            <input type="file" name="photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/jpg" onchange="previewUploadImage(this, 'editCurrentPhotoImg')">
                                            <div class="form-text small text-start">Leave blank to keep existing. Any new image is converted to .webp and previous files are removed.</div>
                                        </div>

                                        <div class="col-md-8">
                                            <div class="row g-3">
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Title / शीर्षक</label>
                                                    <input type="text" name="title" id="editPhotoTitle" class="form-control" placeholder="Photograph Title">
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Short Caption / विवरण</label>
                                                    <textarea name="caption" id="editPhotoCaption" rows="2" class="form-control" placeholder="Caption or context..."></textarea>
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Year (वर्ष)</label>
                                                    <input type="text" name="photo_year" id="editPhotoYear" class="form-control" placeholder="e.g. 1991">
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Date (दिनांक)</label>
                                                    <input type="date" name="photo_date" id="editPhotoDate" class="form-control">
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Location / स्थान</label>
                                                    <input type="text" name="location" id="editPhotoLocation" class="form-control" placeholder="Location">
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Alt Text</label>
                                                    <input type="text" name="alt_text" id="editPhotoAltText" class="form-control" placeholder="Alt text">
                                                </div>

                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Display Order / क्रम</label>
                                                    <input type="number" name="display_order" id="editPhotoDisplayOrder" class="form-control" min="0">
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label fw-semibold">Publish Status</label>
                                                    <select name="status" id="editPhotoStatus" class="form-select">
                                                        <option value="published">Published (Visible)</option>
                                                        <option value="hidden">Hidden / Draft</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-success px-4 fw-semibold"><i class="fa-solid fa-floppy-disk me-1"></i> Update Photograph</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Delete Confirmation Modal -->
                <div class="modal fade" id="deletePhotoModal" tabindex="-1" aria-labelledby="deletePhotoModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg rounded-3">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_personal_photo">
                                <input type="hidden" name="id" id="deletePhotoId" value="0">

                                <div class="modal-header bg-danger text-white">
                                    <h5 class="modal-title fw-bold" id="deletePhotoModalLabel"><i class="fa-solid fa-triangle-exclamation me-2"></i>Confirm Photo Deletion</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4 text-center">
                                    <div class="mb-3">
                                        <img id="deletePhotoThumb" src="" alt="Photo" class="rounded border shadow-xs" style="max-height: 120px;">
                                    </div>
                                    <h5 class="fw-bold text-dark mb-2" id="deletePhotoTitle">Are you sure you want to permanently delete this photo?</h5>
                                    <p class="text-danger small mb-0">Are you sure you want to permanently delete this photo? This will remove the database record and delete associated files from the server.</p>
                                </div>
                                <div class="modal-footer bg-light justify-content-center">
                                    <button type="button" class="btn btn-outline-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger px-4 fw-semibold"><i class="fa-solid fa-trash me-1"></i> Yes, Permanently Delete</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Scripts for Admin Module (Preview, Modals, Drag-and-Drop) -->
                <script>
                function previewUploadImage(input, previewImgId, previewBoxId) {
                    if (input.files && input.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            const img = document.getElementById(previewImgId);
                            if (img) img.src = e.target.result;
                            if (previewBoxId) {
                                const box = document.getElementById(previewBoxId);
                                if (box) box.style.display = 'block';
                            }
                        };
                        reader.readAsDataURL(input.files[0]);
                    }
                }

                function openEditModal(photo) {
                    document.getElementById('editPhotoId').value = photo.id;
                    document.getElementById('editPhotoTitle').value = photo.title || '';
                    document.getElementById('editPhotoCaption').value = photo.caption || '';
                    document.getElementById('editPhotoYear').value = photo.photo_year || '';
                    document.getElementById('editPhotoDate').value = photo.photo_date || '';
                    document.getElementById('editPhotoLocation').value = photo.location || '';
                    document.getElementById('editPhotoAltText').value = photo.alt_text || '';
                    document.getElementById('editPhotoDisplayOrder').value = photo.display_order || 0;
                    document.getElementById('editPhotoStatus').value = photo.status || 'published';
                    
                    const basePath = '<?= base_url() ?>';
                    const imgRel = photo.thumbnail_path || photo.photo_path;
                    document.getElementById('editCurrentPhotoImg').src = basePath + '/' + imgRel.replace(/^\/+/, '');

                    const editModal = new bootstrap.Modal(document.getElementById('editPhotoModal'));
                    editModal.show();
                }

                function confirmDeletePhoto(id, title, imgSrc) {
                    document.getElementById('deletePhotoId').value = id;
                    document.getElementById('deletePhotoTitle').textContent = title ? ('"' + title + '"') : 'this photograph';
                    document.getElementById('deletePhotoThumb').src = imgSrc;
                    const deleteModal = new bootstrap.Modal(document.getElementById('deletePhotoModal'));
                    deleteModal.show();
                }

                function submitReorderForm() {
                    const form = document.getElementById('reorderForm');
                    if (form) form.submit();
                }

                // Drag and drop reordering
                (function initDragAndDrop() {
                    const container = document.getElementById('photoSortableContainer');
                    if (!container) return;

                    let draggedItem = null;

                    container.addEventListener('dragstart', (e) => {
                        const card = e.target.closest('.photo-sortable-card');
                        if (!card) return;
                        draggedItem = card;
                        card.classList.add('opacity-50', 'border-primary');
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', card.dataset.id);
                    });

                    container.addEventListener('dragend', (e) => {
                        const card = e.target.closest('.photo-sortable-card');
                        if (card) card.classList.remove('opacity-50', 'border-primary');
                        draggedItem = null;
                    });

                    container.addEventListener('dragover', (e) => {
                        e.preventDefault();
                        e.dataTransfer.dropEffect = 'move';
                        const targetCard = e.target.closest('.photo-sortable-card');
                        if (targetCard && targetCard !== draggedItem) {
                            const rect = targetCard.getBoundingClientRect();
                            const next = (e.clientX - rect.left) / (rect.right - rect.left) > 0.5;
                            container.insertBefore(draggedItem, next ? targetCard.nextSibling : targetCard);
                        }
                    });

                    container.addEventListener('drop', (e) => {
                        e.preventDefault();
                        // Recalculate order numbers sequentially
                        const cards = container.querySelectorAll('.photo-sortable-card');
                        const orderMap = {};
                        cards.forEach((card, index) => {
                            const newOrder = index + 1;
                            const input = card.querySelector('.order-input');
                            if (input) input.value = newOrder;
                            const id = card.dataset.id;
                            orderMap[id] = newOrder;
                            const badge = card.querySelector('.font-monospace');
                            if (badge) badge.innerHTML = '<i class="fa-solid fa-grip-vertical me-1 opacity-75"></i>#' + newOrder;
                        });

                        // Notify button
                        const saveBtn = document.getElementById('saveAllOrdersBtn');
                        if (saveBtn) saveBtn.classList.add('btn-primary');

                        // Save order via AJAX in background
                        const formData = new FormData();
                        formData.append('action', 'reorder_personal_photos');
                        formData.append('csrf_token', '<?= csrf_token() ?>');
                        formData.append('order_data', JSON.stringify(orderMap));

                        fetch(window.location.href, {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            body: formData
                        }).then(r => r.json()).then(res => {
                            if (res.status === 'success') {
                                if (saveBtn) {
                                    saveBtn.innerHTML = '<i class="fa-solid fa-check text-success me-1"></i> Order Saved!';
                                    setTimeout(() => {
                                        saveBtn.innerHTML = '<i class="fa-solid fa-sort me-1"></i> Save Orders';
                                    }, 2000);
                                }
                            }
                        }).catch(() => {});
                    });
                })();
                </script>
            <?php elseif ($module === 'videos'): ?>
                <?php
                require_once __DIR__ . '/../models/VideoModel.php';
                $videoModel = new VideoModel();
                $allVideos = $videoModel->all(100);
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editVideo = $editId > 0 ? $videoModel->find($editId) : null;
                $success = flash('admin_success');
                $adminErr = flash('admin_error');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($adminErr): ?><div class="alert alert-danger"><?= e($adminErr) ?></div><?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-1"><i class="fa-solid fa-circle-play text-danger me-2"></i>YouTube Video Gallery Management</h2>
                            <p class="text-muted small mb-0">Add YouTube video links to feature speeches, poetry, campaigns, and media interviews on the video gallery page.</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#videoForm">
                            <i class="fa-solid fa-plus me-1"></i> <?= $editVideo ? 'Edit Video' : 'Add New Video' ?>
                        </button>
                    </div>

                    <!-- Video Add / Edit Form -->
                    <div class="collapse <?= ($editVideo || isset($_GET['action'])) ? 'show' : '' ?> mb-4" id="videoForm">
                        <div class="card card-body shadow-sm border-0 bg-light">
                            <h4 class="mb-3"><?= $editVideo ? 'Edit Video Details' : 'Add New YouTube Video' ?></h4>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="save_video">
                                <input type="hidden" name="id" value="<?= $editVideo ? (int)$editVideo['id'] : 0 ?>">

                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label font-semibold">Video Title *</label>
                                        <input type="text" name="title" class="form-control" placeholder="Enter video title in Hindi / English" value="<?= e($editVideo['title'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-semibold">Category *</label>
                                        <select name="category" class="form-select">
                                            <?php foreach (['जन-चौपाल', 'अवधी साहित्य', 'पर्यावरण चेतना', 'वन्यजीव संरक्षण', 'मीडिया साक्षात्कार', 'General'] as $cat): ?>
                                                <option value="<?= e($cat) ?>" <?= ($editVideo['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label font-semibold">YouTube URL / Share Link *</label>
                                        <input type="url" name="youtube_url" class="form-control" placeholder="https://www.youtube.com/watch?v=XXXXXX or https://youtu.be/XXXXXX" value="<?= e($editVideo['youtube_url'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label font-semibold">Duration (MM:SS)</label>
                                        <input type="text" name="duration" class="form-control" placeholder="e.g. 14:25" value="<?= e($editVideo['duration'] ?? '05:30') ?>">
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label font-semibold">Short Description / Excerpt</label>
                                        <textarea name="description" class="form-control" rows="2" placeholder="Brief summary of the video content..."><?= e($editVideo['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="isFeatured" <?= !empty($editVideo['is_featured']) ? 'checked' : '' ?>>
                                            <label class="form-check-label font-semibold" for="isFeatured">Feature this video on top</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <?php if ($editVideo): ?>
                                            <a href="?module=videos" class="btn btn-outline-secondary me-2">Cancel</a>
                                        <?php endif; ?>
                                        <button type="submit" class="btn btn-success px-4"><i class="fa-solid fa-check me-1"></i> Save Video</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Video Listing Grid -->
                    <div class="row g-4">
                        <?php foreach ($allVideos as $vid): 
                            $ytId = !empty($vid['youtube_id']) ? $vid['youtube_id'] : VideoModel::extractYoutubeId($vid['youtube_url']);
                            $thumb = !empty($vid['thumbnail']) ? $vid['thumbnail'] : "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg";
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm overflow-hidden">
                                    <div class="position-relative bg-dark" style="aspect-ratio:16/9;">
                                        <img src="<?= e($thumb) ?>" class="w-100 h-100 object-fit-cover opacity-90">
                                        <a href="<?= e($vid['youtube_url']) ?>" target="_blank" class="position-absolute top-50 start-50 translate-middle btn btn-danger rounded-circle p-2 shadow">
                                            <i class="fa-solid fa-play fa-lg"></i>
                                        </a>
                                        <span class="position-absolute bottom-0 end-0 bg-dark text-white px-2 py-0.5 small m-2 rounded font-mono"><?= e($vid['duration']) ?></span>
                                        <span class="position-absolute top-0 start-0 bg-success text-white px-2 py-0.5 small m-2 rounded"><?= e($vid['category']) ?></span>
                                    </div>
                                    <div class="card-body d-flex flex-column justify-content-between">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1 line-clamp-2"><?= e($vid['title']) ?></h6>
                                            <p class="small text-muted mb-2 line-clamp-2"><?= e($vid['description']) ?></p>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                            <span class="badge bg-light text-dark border"><?= number_format((int)$vid['views_count']) ?> views</span>
                                            <div>
                                                <a href="?module=videos&edit_id=<?= $vid['id'] ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit"><i class="fa-solid fa-edit"></i></a>
                                                <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this video?')">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_video">
                                                    <input type="hidden" name="id" value="<?= $vid['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($module === 'volunteers'): ?>
                <?php include __DIR__ . '/volunteers.php'; ?> 
            <?php elseif ($module === 'contacts'): ?>
                <?php
                $contactsList = $content->allContacts();
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-0">Contact Inquiries</h2>
                            <p class="text-muted small mb-0 mt-1">Direct inquiries and messages received from website visitors.</p>
                        </div>
                        <span class="badge bg-primary fs-6 px-3 py-2"><?= count($contactsList) ?> Total Messages</span>
                    </div>

                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

                    <?php if (empty($contactsList)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fa-regular fa-envelope-open fa-3x mb-3 text-secondary"></i>
                            <p class="mb-0 fs-5">No contact inquiries found yet.</p>
                            <small>New submissions via the website contact form will appear here automatically.</small>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Sender</th>
                                        <th>Contact Details</th>
                                        <th>Subject</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contactsList as $idx => $item): ?>
                                        <tr>
                                            <td><?= $idx + 1 ?></td>
                                            <td class="fw-bold"><?= e($item['name'] ?? 'Anonymous') ?></td>
                                            <td>
                                                <div><i class="fa-regular fa-envelope me-1 text-muted"></i><a href="mailto:<?= e($item['email'] ?? '') ?>"><?= e($item['email'] ?? '') ?></a></div>
                                                <?php if (!empty($item['phone'])): ?>
                                                    <small class="text-muted"><i class="fa-solid fa-phone me-1"></i><a href="tel:<?= e($item['phone']) ?>"><?= e($item['phone']) ?></a></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= e($item['subject'] ?? 'General') ?></span></td>
                                            <td style="max-width: 320px;">
                                                <div title="<?= e($item['message'] ?? '') ?>" style="white-space: pre-wrap; max-height: 80px; overflow-y: auto; font-size: 13px;">
                                                    <?= nl2br(e($item['message'] ?? '')) ?>
                                                </div>
                                            </td>
                                            <td><small class="text-muted"><?= !empty($item['created_at']) ? date('d M Y, h:i A', strtotime($item['created_at'])) : 'N/A' ?></small></td>
                                            <td class="text-end">
                                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this contact inquiry?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_contact">
                                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($module === 'donations'): ?>
                <?php
                $donations = $content->allDonations();
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <h2 class="mb-4">Donation Listing</h2>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Receipt</th>
                                    <th>Donor</th>
                                    <th>Amount</th>
                                    <th>Details</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($donations as $dn): ?>
                                    <tr>
                                        <td><small class="text-muted"><?= e($dn['receipt_no']) ?></small></td>
                                        <td>
                                            <strong><?= e($dn['full_name']) ?></strong><br>
                                            <small><?= e($dn['mobile']) ?></small>
                                        </td>
                                        <td>₹<?= number_format((float)$dn['amount']) ?></td>
                                        <td>
                                            <small><?= e($dn['payment_method']) ?>: <code><?= e($dn['transaction_id']) ?></code></small><br>
                                            <small class="text-muted"><?= date('d M Y', strtotime($dn['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge text-bg-<?= $dn['status'] === 'verified' ? 'success' : ($dn['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>">
                                                <?= ucfirst($dn['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_donation_status">
                                                <input type="hidden" name="id" value="<?= $dn['id'] ?>">
                                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                    <option value="pending" <?= $dn['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="verified" <?= $dn['status'] === 'verified' ? 'selected' : '' ?>>Verify</option>
                                                    <option value="rejected" <?= $dn['status'] === 'rejected' ? 'selected' : '' ?>>Reject</option>
                                                </select>
                                            </form>
                                            <?php if ($dn['screenshot']): ?>
                                                <a href="<?= e(base_url($dn['screenshot'])) ?>" target="_blank" class="btn btn-sm btn-outline-info ms-1"><i class="fa-solid fa-image"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($module === 'donation_settings'): ?>
                <?php
                $dsettings = $content->getDonationSettings();
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <h2 class="mb-4">Donation Settings</h2>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_donation_settings">
                        <input type="hidden" name="existing_qr" value="<?= e($dsettings['qr_code'] ?? '') ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Organization Name</label>
                                <input type="text" name="org_name" class="form-control" value="<?= e($dsettings['org_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account Holder Name</label>
                                <input type="text" name="account_name" class="form-control" value="<?= e($dsettings['account_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Bank Name</label>
                                <input type="text" name="bank_name" class="form-control" value="<?= e($dsettings['bank_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Account Number</label>
                                <input type="text" name="account_number" class="form-control" value="<?= e($dsettings['account_number'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">IFSC Code</label>
                                <input type="text" name="ifsc" class="form-control" value="<?= e($dsettings['ifsc'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">UPI ID</label>
                                <input type="text" name="upi_id" class="form-control" value="<?= e($dsettings['upi_id'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Phone</label>
                                <input type="text" name="phone" class="form-control" value="<?= e($dsettings['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Email</label>
                                <input type="email" name="email" class="form-control" value="<?= e($dsettings['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">QR Code Image</label>
                                <?php if (!empty($dsettings['qr_code'])): ?>
                                    <div class="mb-2 p-2 bg-light border rounded text-center" style="max-width: 180px;">
                                        <img src="<?= e(base_url($dsettings['qr_code'])) ?>" alt="Current QR Code" class="img-fluid rounded" style="max-height: 140px; display: block; margin: 0 auto;">
                                        <div class="small text-success font-weight-bold mt-1">✓ Active Uploaded QR</div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="qr_code" class="form-control" accept="image/*">
                                <small class="form-text text-muted">Upload UPI QR code image (PNG, JPG, WEBP).</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Thank You Message</label>
                                <textarea name="thank_you_msg" class="form-control" rows="3"><?= e($dsettings['thank_you_msg'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Save Settings</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php elseif ($module === 'seminar'): ?>
                <?php
                $allSeminars = $content->allSeminars();
                $seminarId = max(0, (int)($_GET['seminar_id'] ?? ($allSeminars[0]['id'] ?? 0)));
                $isNewSeminar = isset($_GET['new']);
                $seminar = $isNewSeminar ? [] : $content->getSeminarById($seminarId);
                $seminar = array_merge([
                    'id' => 0, 'title' => '', 'subtitle' => '', 'seminar_date' => '', 'seminar_time' => '',
                    'fee_amount' => '0', 'meeting_link' => '', 'meeting_platform' => 'Google Meet / Zoom',
                    'upi_id' => '', 'qr_code' => '', 'is_active' => 1,
                ], $seminar);
                $seminarId = (int)$seminar['id'];
                $seminarRegs = $seminarId > 0 ? $content->allSeminarRegistrations($seminarId) : [];
                $success = flash('admin_success');
                $error = flash('admin_error');
                ?>
                <div class="admin-card mb-4">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <div>
                            <h2 class="mb-1"><i class="fa-solid fa-video text-success me-2"></i>Online Seminar &amp; Meeting Link Settings</h2>
                            <small class="text-muted">Configure the seminar details, fee, UPI QR, and the Meeting Link shown in the popup after registration.</small>
                        </div>
                        <a href="<?= e(base_url('/seminar-registration?seminar_id=' . max(1, $seminarId))) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Registration Form
                        </a>
                        <a href="?module=seminar&new=1" class="btn btn-success btn-sm"><i class="fa-solid fa-plus me-1"></i> New Seminar</a>
                    </div>

                    <?php if ($allSeminars): ?>
                        <form method="get" class="row g-2 align-items-end mb-4">
                            <input type="hidden" name="module" value="seminar">
                            <div class="col-md-6">
                                <label for="seminarSelector" class="form-label fw-semibold">Select seminar to edit and view registrations</label>
                                <select id="seminarSelector" name="seminar_id" class="form-select" onchange="this.form.submit()">
                                    <?php foreach ($allSeminars as $availableSeminar): ?>
                                        <option value="<?= (int)$availableSeminar['id'] ?>" <?= (int)$availableSeminar['id'] === $seminarId && !$isNewSeminar ? 'selected' : '' ?>><?= e($availableSeminar['title']) ?> · <?= e($availableSeminar['seminar_date'] ?? '') ?><?= (int)($availableSeminar['is_active'] ?? 0) ? ' · Open' : ' · Closed' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_seminar">
                        <input type="hidden" name="seminar_id" value="<?= $seminarId ?>">
                        <input type="hidden" name="existing_seminar_qr" value="<?= e($seminar['qr_code'] ?? '') ?>">

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold">Meeting Link (Zoom / Google Meet / YouTube Live)</label>
                                <input type="url" name="meeting_link" class="form-control border-success" placeholder="https://meet.google.com/xxx-xxxx-xxx" value="<?= e($seminar['meeting_link'] ?? '') ?>">
                                <small class="form-text text-muted">This link will appear immediately in a popup modal after a participant submits their registration &amp; payment.</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Meeting Platform</label>
                                <input type="text" name="meeting_platform" class="form-control" placeholder="Google Meet / Zoom" value="<?= e($seminar['meeting_platform'] ?? 'Google Meet / Zoom') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Seminar Title</label>
                                <input type="text" name="title" class="form-control" value="<?= e($seminar['title'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subtitle / Short Description</label>
                                <input type="text" name="subtitle" class="form-control" value="<?= e($seminar['subtitle'] ?? '') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Seminar Date</label>
                                <input type="text" name="seminar_date" class="form-control" placeholder="e.g. 20 Dec 2026 (Sunday)" value="<?= e($seminar['seminar_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Seminar Time</label>
                                <input type="text" name="seminar_time" class="form-control" placeholder="e.g. 05:00 PM - 06:30 PM" value="<?= e($seminar['seminar_time'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Registration Fee (₹)</label>
                                <input type="number" step="1" min="0" name="fee_amount" class="form-control" value="<?= e((string)($seminar['fee_amount'] ?? '100')) ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">UPI ID for Seminar Payment</label>
                                <input type="text" name="upi_id" class="form-control" placeholder="pradeepsarang@upi" value="<?= e($seminar['upi_id'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Custom UPI QR Image (Optional)</label>
                                <?php if (!empty($seminar['qr_code'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= e(base_url($seminar['qr_code'])) ?>" alt="Seminar QR" class="img-thumbnail" style="max-height: 90px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="qr_code" class="form-control" accept="image/*">
                                <small class="form-text text-muted">Leave empty to auto-generate dynamic UPI QR with the fee amount.</small>
                            </div>

                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="seminarActiveSwitch" name="is_active" value="1" <?= ((int)($seminar['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="seminarActiveSwitch">Registration Open (Active)</label>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-success px-4">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> <?= $seminarId > 0 ? 'Save Seminar &amp; Meeting Link' : 'Create Seminar' ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="admin-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <h3 class="mb-0">Registrations: <?= e($seminar['title'] ?: 'New seminar') ?> (<?= count($seminarRegs) ?>)</h3>
                        <?php if ($seminarId > 0): ?>
                            <div class="d-flex gap-2">
                                <a class="btn btn-outline-success btn-sm" href="?module=seminar&amp;seminar_id=<?= $seminarId ?>&amp;export=xlsx"><i class="fa-solid fa-file-excel me-1"></i> Download Excel</a>
                                <a class="btn btn-outline-danger btn-sm" target="_blank" href="?module=seminar&amp;seminar_id=<?= $seminarId ?>&amp;export=pdf"><i class="fa-solid fa-file-pdf me-1"></i> Print / Save PDF</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Reg. Code</th>
                                    <th>Participant</th>
                                    <th>City / Occupation</th>
                                    <th>Fee &amp; UTR</th>
                                    <th>Screenshot</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($seminarRegs)): ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">No seminar registrations yet.</td></tr>
                                <?php else: foreach ($seminarRegs as $sr): ?>
                                    <tr>
                                        <td><code><?= e($sr['registration_code'] ?? '') ?></code></td>
                                        <td>
                                            <strong><?= e($sr['full_name'] ?? '') ?></strong><br>
                                            <small><?= e($sr['phone'] ?? '') ?></small>
                                            <?php if (!empty($sr['email'])): ?><br><small class="text-muted"><?= e($sr['email']) ?></small><?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= e($sr['city_state'] ?: '—') ?></small><br>
                                            <small class="text-muted"><?= e($sr['occupation'] ?: '') ?></small>
                                        </td>
                                        <td>
                                            <strong>₹<?= number_format((float)($sr['amount'] ?? 0)) ?></strong><br>
                                            <small>UTR: <code><?= e($sr['transaction_id'] ?? '') ?></code></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($sr['payment_screenshot'])): ?>
                                                <a href="<?= e(base_url($sr['payment_screenshot'])) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                                    <i class="fa-solid fa-image me-1"></i> View
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php $st = strtolower((string)($sr['status'] ?? 'pending')); ?>
                                            <span class="badge text-bg-<?= $st === 'verified' ? 'success' : ($st === 'rejected' ? 'danger' : 'warning text-dark') ?>">
                                                <?= e(ucfirst($st)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_seminar_registration_status">
                                                <input type="hidden" name="id" value="<?= (int)$sr['id'] ?>">
                                                <input type="hidden" name="seminar_id" value="<?= $seminarId ?>">
                                                <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                    <option value="Pending" <?= $st === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="Verified" <?= $st === 'verified' ? 'selected' : '' ?>>Verified</option>
                                                    <option value="Rejected" <?= $st === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                </select>
                                            </form>
                                            <form method="post" class="d-inline ms-1" onsubmit="return confirm('Delete this registration?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_seminar_registration">
                                                <input type="hidden" name="id" value="<?= (int)$sr['id'] ?>">
                                                <input type="hidden" name="seminar_id" value="<?= $seminarId ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif ($module === 'subscribers'): ?>
                <div class="admin-card">
                    <h2 class="mb-0">Subscribers</h2>
                    <p class="mt-3">Newsletter subscribers will appear here.</p>
                </div>
            <?php elseif ($module === 'authors'): ?>
                <?php
                if (!is_role('super_admin', 'admin')) {
                    redirect('/admin/index.php?module=dashboard');
                }

                $roleFilter = trim($_GET['role'] ?? '');
                $statusFilter = trim($_GET['status'] ?? '');
                $searchQuery = trim($_GET['q'] ?? '');
                $page = max(1, (int)($_GET['page'] ?? 1));
                $limit = max(1, min(50, (int)($_GET['limit'] ?? 5)));
                $offset = ($page - 1) * $limit;

                $users = $userModel->getAdminUsersFiltered($roleFilter, $statusFilter, $searchQuery, $limit, $offset);
                $totalUsers = $userModel->getAdminUsersFilteredCount($roleFilter, $statusFilter, $searchQuery);
                $totalPages = max(1, (int)ceil($totalUsers / $limit));

                $success = flash('admin_success');
                $editId = (int)($_GET['edit_id'] ?? 0);
                $editUser = $editId > 0 ? $userModel->find($editId) : null;
                if ($editUser && ($editUser['role'] ?? '') === 'super_admin' && !is_role('super_admin')) {
                    $editUser = null;
                }
                ?>
                <div class="admin-card mb-4">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="mb-0"><i class="fa-solid fa-users me-2 text-primary"></i> Authors & User Management</h2>
                            <p class="text-muted small mb-0">View, filter, edit, and manage all authors, writers, advisors, and admin profiles</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= e(base_url('/authors')) ?>" target="_blank" class="btn btn-outline-success"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Public Directory (/authors)</a>
                            <button class="btn btn-dark" data-bs-toggle="collapse" data-bs-target="#userForm"><?= $editUser ? 'Editing User' : '<i class="fa-solid fa-plus me-1"></i> Add New Author' ?></button>
                        </div>
                    </div>

                    <!-- Create / Edit Form Collapse -->
                    <div class="collapse mb-4 <?= $editUser ? 'show' : '' ?>" id="userForm">
                        <div class="card card-body bg-light border-0 shadow-sm">
                            <h4 class="h5 mb-3"><?= $editUser ? 'Edit User / Author Details' : 'Add New User / Author' ?></h4>
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="<?= $editUser ? 'update_user' : 'create_user' ?>">
                                <?php if ($editUser): ?>
                                    <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
                                <?php endif; ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="name" class="form-control" value="<?= e($editUser['name'] ?? '') ?>" required placeholder="e.g. Pradeep Sarang">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address *</label>
                                        <input type="email" name="email" class="form-control" value="<?= e($editUser['email'] ?? '') ?>" required placeholder="e.g. author@example.com">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Password <?= $editUser ? '(Leave blank to keep unchanged)' : '*' ?></label>
                                        <input type="password" name="password" class="form-control" <?= $editUser ? '' : 'required' ?> placeholder="••••••••">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Role</label>
                                        <select name="role" class="form-select">
                                            <?php if (is_role('super_admin')): ?>
                                                <option value="super_admin" <?= ($editUser && ($editUser['role'] ?? '') === 'super_admin') ? 'selected' : '' ?>>Super Admin</option>
                                            <?php endif; ?>
                                            <option value="admin" <?= ($editUser && ($editUser['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                                            <option value="author" <?= (!$editUser || ($editUser['role'] ?? '') === 'author') ? 'selected' : '' ?>>Author / Writer</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Status *</label>
                                        <select name="status" class="form-select" required>
                                            <option value="active" <?= ($editUser && $editUser['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($editUser && $editUser['status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Location / Address Tag</label>
                                        <input type="text" name="location" class="form-control" value="<?= e($editUser['location'] ?? '') ?>" placeholder="e.g. ग्राम कमरावां, जिला बाराबंकी, उत्तर प्रदेश, भारत">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">LinkedIn Profile Link</label>
                                        <input type="text" name="section_badge" class="form-control" value="<?= e($editUser['section_badge'] ?? '') ?>" placeholder="e.g. साहित्यिक व जमीनी सरोकार">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Facebook Profile Link</label>
                                        <input type="url" name="facebook_link" class="form-control" value="<?= e($editUser['facebook_link'] ?? '') ?>" placeholder="https://facebook.com/username">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Twitter / X Profile Link</label>
                                        <input type="url" name="twitter_link" class="form-control" value="<?= e($editUser['twitter_link'] ?? '') ?>" placeholder="https://twitter.com/username">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">LinkedIn Profile Link</label>
                                        <input type="url" name="linkedin_link" class="form-control" value="<?= e($editUser['linkedin_link'] ?? '') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Biography & Expertise</label>
                                        <textarea name="biography" class="form-control" rows="3" placeholder="Brief author bio, achievements and area of literature/social work"><?= e($editUser['biography'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary"><?= $editUser ? 'Update User' : 'Create User' ?></button>
                                        <?php if ($editUser): ?>
                                            <a href="?module=authors" class="btn btn-outline-secondary">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Filter Control Bar -->
                    <form method="get" action="index.php" class="bg-light p-3 rounded mb-3 border">
                        <input type="hidden" name="module" value="authors">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                                    <input type="text" name="q" class="form-control" placeholder="Search by name, email or bio..." value="<?= e($searchQuery) ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select name="role" class="form-select form-select-sm">
                                    <option value="all" <?= $roleFilter === '' || $roleFilter === 'all' ? 'selected' : '' ?>>All Roles</option>
                                    <?php if (is_role('super_admin')): ?>
                                        <option value="super_admin" <?= $roleFilter === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                    <?php endif; ?>
                                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="author" <?= $roleFilter === 'author' ? 'selected' : '' ?>>Author / Writer</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="all" <?= $statusFilter === '' || $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <select name="limit" class="form-select form-select-sm" title="Per page">
                                    <option value="5" <?= $limit === 5 ? 'selected' : '' ?>>5 / page</option>
                                    <option value="10" <?= $limit === 10 ? 'selected' : '' ?>>10 / page</option>
                                    <option value="25" <?= $limit === 25 ? 'selected' : '' ?>>25 / page</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex gap-1">
                                <button type="submit" class="btn btn-sm btn-dark w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                                <a href="?module=authors" class="btn btn-sm btn-outline-secondary" title="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
                            </div>
                        </div>
                    </form>

                    <!-- Authors Listing Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Photo</th>
                                    <th>Author Details</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Bio / Expertise</th>
                                    <th>Last Login</th>
                                    <th class="text-end" style="width: 140px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-user-slash fs-3 d-block mb-2"></i>
                                            No authors match your filter criteria.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                        <tr>
                                            <td>
                                                <img src="<?= !empty($u['profile_photo']) ? base_url($u['profile_photo']) : 'https://ui-avatars.com/api/?name=' . urlencode($u['name']) . '&background=15803d&color=fff' ?>" class="rounded-circle border" style="width:42px; height:42px; object-fit: cover;">
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= e($u['name']) ?></div>
                                                <a href="<?= e(base_url('/authors?q=' . urlencode($u['name']))) ?>" target="_blank" class="small text-decoration-none text-muted" title="View public profile">
                                                    <i class="fa-solid fa-external-link text-success me-1" style="font-size: 10px;"></i>Public Profile
                                                </a>
                                            </td>
                                            <td><span class="small text-muted"><?= e($u['email']) ?></span></td>
                                            <td>
                                                <?php if ($u['role'] === 'super_admin'): ?>
                                                    <span class="badge text-bg-dark text-uppercase"><i class="fa-solid fa-crown me-1 text-warning"></i> Super Admin</span>
                                                <?php elseif ($u['role'] === 'admin'): ?>
                                                    <span class="badge text-bg-primary text-uppercase"><i class="fa-solid fa-user-shield me-1"></i> Admin</span>
                                                <?php else: ?>
                                                    <span class="badge text-bg-success text-uppercase"><i class="fa-solid fa-pen-nib me-1"></i> Author</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge text-bg-<?= ($u['status'] ?? 'active') === 'active' ? 'success' : 'secondary' ?>">
                                                    <?= ucfirst($u['status'] ?? 'active') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="small text-muted" style="max-width: 240px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= e($u['biography'] ?? '') ?>">
                                                    <?= e($u['biography'] ?: 'No biography set.') ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="small text-muted">
                                                    <?= !empty($u['last_login']) ? date('d M Y, H:i', strtotime($u['last_login'])) : 'Never' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-1">
                                                    <a href="?module=authors&edit_id=<?= $u['id'] ?>#userForm" class="btn btn-sm btn-outline-dark" title="Edit Author">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>
                                                    <?php if ($u['role'] !== 'super_admin' || is_role('super_admin')): ?>
                                                        <form method="post" class="d-inline" onsubmit="return confirm('Delete author user? This action cannot be undone.')">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_user">
                                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Author">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Bar -->
                    <?php if ($totalPages > 1): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 border-top gap-2">
                            <div class="small text-muted">
                                Showing <strong><?= min($totalUsers, $offset + 1) ?></strong> to <strong><?= min($totalUsers, $offset + count($users)) ?></strong> of <strong><?= $totalUsers ?></strong> authors
                            </div>
                            <nav aria-label="Authors pagination">
                                <ul class="pagination pagination-sm mb-0">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?module=authors&page=<?= $page - 1 ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($searchQuery) ?>&limit=<?= $limit ?>">Previous</a>
                                    </li>
                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?module=authors&page=<?= $p ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($searchQuery) ?>&limit=<?= $limit ?>"><?= $p ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?module=authors&page=<?= $page + 1 ?>&role=<?= urlencode($roleFilter) ?>&status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($searchQuery) ?>&limit=<?= $limit ?>">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($module === 'role_access'): ?>
                <?php
                if (!is_role('super_admin')) {
                    redirect('/admin/index.php?module=dashboard');
                }
                $allRolePermissions = $userModel->getRolePermissions();
                $allAvailableModules = [
                    'timeline'          => ['name' => 'Timeline, Seva Yatra & Awards', 'icon' => 'fa-route'],
                    'blogs'             => ['name' => 'Blog Posts & Articles', 'icon' => 'fa-newspaper'],
                    'events'            => ['name' => 'Events Management', 'icon' => 'fa-calendar-days'],
                    'campaigns'         => ['name' => 'Campaigns & Initiatives', 'icon' => 'fa-bullhorn'],
                    'donations'         => ['name' => 'Donation Records', 'icon' => 'fa-hand-holding-heart'],
                    'donation_settings' => ['name' => 'Donation Gateway Settings', 'icon' => 'fa-gear'],
                    'seminar'           => ['name' => 'Online Seminar & Meeting Link', 'icon' => 'fa-video'],
                    'gallery'           => ['name' => 'Photo Gallery Bank', 'icon' => 'fa-images'],
                    'newspaper'         => ['name' => 'Newspaper Cuttings', 'icon' => 'fa-newspaper'],
                    'volunteers'        => ['name' => 'Volunteer Management', 'icon' => 'fa-users'],
                    'authors'           => ['name' => 'Authors & User Management', 'icon' => 'fa-user-pen'],
                    'settings'          => ['name' => 'SEO & Site Settings', 'icon' => 'fa-sliders'],
                    'audit_logs'        => ['name' => 'Security & Audit Logs', 'icon' => 'fa-shield-halved'],
                ];
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="mb-0"><i class="fa-solid fa-user-shield me-2 text-warning"></i> Role-Based Module Access Manager</h2>
                            <p class="text-muted small mb-0">As Super Admin, configure which CMS modules each administrative role can access</p>
                        </div>
                        <span class="badge text-bg-warning text-dark px-3 py-2 uppercase"><i class="fa-solid fa-crown me-1"></i> Super Admin Only</span>
                    </div>

                    <form method="post" action="">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_role_permissions">

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width: 40%;">CMS Module Name</th>
                                        <th class="text-center" style="width: 20%;">
                                            <i class="fa-solid fa-crown text-warning me-1"></i> Super Admin
                                        </th>
                                        <th class="text-center" style="width: 20%;">
                                            <i class="fa-solid fa-user-shield text-info me-1"></i> Admin
                                        </th>
                                        <th class="text-center" style="width: 20%;">
                                            <i class="fa-solid fa-pen-nib text-success me-1"></i> Author / Writer
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allAvailableModules as $modKey => $modInfo): ?>
                                        <tr>
                                            <td>
                                                <i class="fa-solid <?= $modInfo['icon'] ?> me-2 text-muted"></i>
                                                <strong><?= e($modInfo['name']) ?></strong>
                                                <code class="ms-2 text-muted" style="font-size: 11px;">(?module=<?= $modKey ?>)</code>
                                            </td>
                                            <td class="text-center bg-light">
                                                <span class="badge text-bg-success"><i class="fa-solid fa-check me-1"></i> Full Access</span>
                                            </td>
                                            <td class="text-center">
                                                <div class="form-check form-switch d-inline-block">
                                                    <input class="form-check-input" type="checkbox" name="perm_admin[]" value="<?= $modKey ?>" <?= in_array($modKey, $allRolePermissions['admin'] ?? [], true) ? 'checked' : '' ?>>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="form-check form-switch d-inline-block">
                                                    <input class="form-check-input" type="checkbox" name="perm_author[]" value="<?= $modKey ?>" <?= in_array($modKey, $allRolePermissions['author'] ?? [], true) ? 'checked' : '' ?>>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 text-end">
                            <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Save Access Settings</button>
                        </div>
                    </form>
                </div>

            <?php elseif ($module === 'profile'): ?>
                <?php 
                $curUser = $userModel->find((int)$_SESSION['user_id']);
                $success = flash('admin_success');
                ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    
                    <form method="post" enctype="multipart/form-data" class="card card-body border-0 shadow-sm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-3 text-center mb-3">
                                <img src="<?= $curUser['profile_photo'] ? base_url($curUser['profile_photo']) : 'https://ui-avatars.com/api/?name=' . urlencode($curUser['name']) . '&background=random&size=150' ?>" class="rounded-circle border mb-3 img-thumbnail" style="width:150px; height:150px; object-fit: cover;">
                                <label class="form-label d-block text-muted small">Update profile photo</label>
                                <input type="file" name="profile_photo" class="form-control form-control-sm" accept="image/*">
                            </div>
                            <div class="col-md-9">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" value="<?= e($curUser['name']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" value="<?= e($curUser['email']) ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Facebook Profile Link</label>
                                        <input type="url" name="facebook_link" class="form-control" value="<?= e($curUser['facebook_link'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Twitter / X Profile Link</label>
                                        <input type="url" name="twitter_link" class="form-control" value="<?= e($curUser['twitter_link'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">LinkedIn Profile Link</label>
                                        <input type="url" name="linkedin_link" class="form-control" value="<?= e($curUser['linkedin_link'] ?? '') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Biography</label>
                                        <textarea name="biography" class="form-control" rows="4"><?= e($curUser['biography'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 mt-4 text-end">
                                <button type="submit" class="btn btn-dark px-4">Save Changes</button>
                            </div>
                        </div>
                    </form>
                </div>

            <?php elseif ($module === 'change_password'): ?>
                <?php $success = flash('admin_success'); ?>
                <div class="admin-card">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    
                    <form method="post" class="card card-body border-0 shadow-sm" style="max-width: 500px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 mt-2">Update Password</button>
                    </form>
                </div>

            <?php elseif ($module === 'audit_logs'): ?>
                <?php
                if (!is_role('super_admin')) {
                    redirect('/admin/index.php?module=dashboard');
                }
                $logs = $userModel->getAuditLogs(null, 100);
                ?>
                <div class="admin-card">
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action Logged</th>
                                    <th>IP Address</th>
                                    <th>User Agent</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="5" class="text-center">No logs recorded.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $l): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($l['user_name'] ?: 'Guest') ?></strong><br>
                                                <small class="text-muted"><?= e($l['user_email'] ?: 'N/A') ?></small>
                                            </td>
                                            <td><code><?= e($l['action']) ?></code></td>
                                            <td><?= e($l['ip_address']) ?></td>
                                            <td class="small text-muted" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= e($l['user_agent']) ?>"><?= e($l['user_agent']) ?></td>
                                            <td><?= date('d M Y, H:i:s', strtotime($l['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($module === 'settings'): ?>
                <?php
                if (!is_role('super_admin', 'admin')) {
                    redirect('/admin/index.php?module=dashboard');
                }
                $settings = $content->getSettings();
                $success = flash('admin_success');
                ?>
                <div class="admin-card mb-4">
                    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                    <h2 class="mb-4">Website Settings</h2>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_settings">
                        <input type="hidden" name="existing_logo" value="<?= e($settings['logo'] ?? '') ?>">
                        
                        <div class="row g-4">
                            <!-- Logo and Tagline -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Website Logo</label>
                                <input type="file" name="logo" class="form-control mb-2" accept="image/*">
                                <?php if (!empty($settings['logo'])): ?>
                                    <div class="mt-2">
                                        <small class="text-muted d-block mb-1">Current Logo:</small>
                                        <img src="<?= e(base_url($settings['logo'])) ?>" alt="Logo" style="max-height: 50px; background: #f3f5f8; padding: 5px; border-radius: 8px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Site Tagline</label>
                                <textarea name="site_tagline" class="form-control" rows="3"><?= e($settings['site_tagline'] ?? '') ?></textarea>
                            </div>

                            <hr>

                            <!-- Contact Details -->
                            <h4 class="mb-0 text-primary">Contact Details</h4>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?= e($settings['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= e($settings['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Address</label>
                                <textarea name="address" class="form-control" rows="1"><?= e($settings['address'] ?? '') ?></textarea>
                            </div>

                            <hr>

                            <!-- Author Profile & Bio Card Settings -->
                            <div class="col-12" id="author-settings">
                                <h4 class="mb-1 text-success"><i class="fa-solid fa-user-pen me-2"></i> Author Profile & Bio Card Settings</h4>
                                <p class="text-muted small mb-0">Manage author photo, designation, biography text, signature quote, stats badges, and location displayed in the Author Bio section across articles.</p>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Author Full Name</label>
                                <input type="text" name="author_name" class="form-control" placeholder="डॉ. प्रदीप सारंग" value="<?= e($settings['author_name'] ?? 'डॉ. प्रदीप सारंग') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Designation / Role</label>
                                <input type="text" name="author_role" class="form-control" placeholder="वरिष्ठ साहित्यकार एवं पर्यावरण कार्यकर्ता" value="<?= e($settings['author_role'] ?? 'वरिष्ठ साहित्यकार एवं पर्यावरण कार्यकर्ता') ?>">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">Location / Address Tag</label>
                                <input type="text" name="author_location" class="form-control" placeholder="ग्राम कमरावां, जिला बाराबंकी, उत्तर प्रदेश, भारत" value="<?= e($settings['author_location'] ?? 'ग्राम कमरावां, जिला बाराबंकी, उत्तर प्रदेश, भारत') ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Author Profile Photo / Avatar</label>
                                <input type="file" name="author_image" class="form-control mb-2" accept="image/*">
                                <input type="hidden" name="existing_author_image" value="<?= e($settings['author_image'] ?? '') ?>">
                                <?php if (!empty($settings['author_image'])): ?>
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <small class="text-muted d-block mb-1">Current Photo:</small>
                                        <img src="<?= e(base_url($settings['author_image'])) ?>" alt="Author Photo" style="max-height: 60px; border-radius: 10px; border: 1px solid #ddd; object-fit: cover;">
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Literary Section Badge</label>
                                <input type="text" name="author_badge" class="form-control" placeholder="साहित्यिक व जमीनी सरोकार" value="<?= e($settings['author_badge'] ?? 'साहित्यिक व जमीनी सरोकार') ?>">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Author Biography Description</label>
                                <textarea name="author_bio" class="form-control" rows="3" placeholder="विगत चार दशकों से अवधी साहित्य की समृद्ध वाचिक परंपरा के संवर्धन..."><?= e($settings['author_bio'] ?? 'विगत चार दशकों से अवधी साहित्य की समृद्ध वाचिक परंपरा के संवर्धन और ग्रामीण पर्यावरण के पुनर्जीवन में संलग्न। हिंदी दैनिक समाचार पत्र सन्दौली टाइम्स के सह-संपादक के रूप में निरंतर पत्रकारिता के सरोकारों को जीने वाले सारंग जी ने बाराबंकी की मिट्टी, तालाबों और वृक्षों के संरक्षण हेतु युवाओं की \'ग्रीन गैंग\' का नेतृत्व किया है।') ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Signature Inspiring Quote / Poem</label>
                                <textarea name="author_quote" class="form-control" rows="2" placeholder="हारना सीखा नहीं है, जीत का मैं गीत हूँ..."><?= e($settings['author_quote'] ?? 'हारना सीखा नहीं है, जीत का मैं गीत हूँ। जुगनुओं का संग है, इंसानियत का मीत हूँ।') ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Quick Stat Badges (Comma Separated)</label>
                                <input type="text" name="author_badges_list" class="form-control" placeholder="40+ वर्ष साहित्य सेवा, ग्रीन गैंग संस्थापक" value="<?= e($settings['author_badges_list'] ?? '40+ वर्ष साहित्य सेवा, ग्रीन गैंग संस्थापक') ?>">
                            </div>

                            <hr>

                            <!-- Social Media & Auto-Publishing Accounts -->
                            <div class="col-12" id="social-settings">
                                <h4 class="mb-1 text-primary"><i class="fa-solid fa-share-nodes me-2"></i> Social Media & Auto-Publishing Accounts</h4>
                                <p class="text-muted small mb-0">Configure official account handles, page links, numbers, and default hashtags used when publishing stories to social media platforms.</p>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-facebook text-primary me-1"></i> Facebook Page / Profile URL</label>
                                <input type="text" name="facebook" class="form-control" placeholder="https://facebook.com/pradeepsarang" value="<?= e($settings['facebook'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-x-twitter me-1"></i> Twitter / X Handle</label>
                                <input type="text" name="twitter" class="form-control" placeholder="@pradeepsarang" value="<?= e($settings['twitter'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-whatsapp text-success me-1"></i> WhatsApp Number / Link</label>
                                <input type="text" name="whatsapp" class="form-control" placeholder="+919450000000 or Link" value="<?= e($settings['whatsapp'] ?? $settings['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-linkedin text-info me-1"></i> LinkedIn Profile URL</label>
                                <input type="text" name="linkedin" class="form-control" placeholder="https://linkedin.com/in/pradeepsarang" value="<?= e($settings['linkedin'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-telegram text-secondary me-1"></i> Telegram Channel / Group</label>
                                <input type="text" name="telegram" class="form-control" placeholder="@pradeepsarang or https://t.me/..." value="<?= e($settings['telegram'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold"><i class="fab fa-instagram text-danger me-1"></i> Instagram Profile</label>
                                <input type="text" name="instagram" class="form-control" placeholder="https://instagram.com/pradeepsarang" value="<?= e($settings['instagram'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><i class="fab fa-youtube text-danger me-1"></i> YouTube Channel</label>
                                <input type="text" name="youtube" class="form-control" placeholder="https://youtube.com/@pradeepsarang" value="<?= e($settings['youtube'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><i class="fa-solid fa-hashtag text-warning me-1"></i> Default Social Hashtags</label>
                                <input type="text" name="social_hashtags" class="form-control" placeholder="#PradeepSarang #AwadhiLiterature #GreenGang" value="<?= e($settings['social_hashtags'] ?? '#PradeepSarang #AwadhiLiterature #GreenGang') ?>">
                            </div>

                            <hr>

                            <!-- Footer Text -->
                            <hr>
                            <div class="col-12" id="advertisement-settings">
                                <h4 class="mb-1 text-primary"><i class="fa-solid fa-rectangle-ad me-2"></i>Advertisement Settings</h4>
                                <p class="text-muted small mb-2">Ad units render only when the global switch, page type, slot, publisher ID, and that slot’s AdSense unit ID are enabled.</p>
                            </div>
                            <div class="col-12"><div class="table-responsive"><table class="table table-sm align-middle mb-2"><thead><tr><th>Page type</th><th>Advertisement status</th><th>Control</th></tr></thead><tbody>
                            <?php
                            $pageAdRows = [
                                ['Homepage','ads_page_home','Enable'],
                                ['Literature listing','ads_page_literature_listing','Enable'],
                                ['Hindi literary articles','ads_page_hindi_articles','Enable'],
                                ['Detailed campaign pages','ads_page_campaign_detail','Enable'],
                                ['Book reader','ads_page_book_reader','Conditional'],
                                ['Photo gallery','ads_page_gallery','Conditional'],
                                ['Video details','ads_page_video_details','Conditional'],
                                ['Primarily Awadhi compositions',null,'Disable'],
                                ['Donation pages',null,'Disable'],
                                ['Membership registration',null,'Disable'],
                                ['Seminar registration',null,'Disable'],
                                ['Policy pages',null,'Disable'],
                                ['Login and administration',null,'Disable'],
                                ['Empty and error pages',null,'Disable'],
                            ];
                            foreach ($pageAdRows as $i => [$pageLabel, $pageKey, $defaultStatus]):
                                $pageOn = $pageKey !== null && (string)($settings[$pageKey] ?? ($defaultStatus === 'Enable' ? '1' : '0')) === '1';
                                $pageStatus = $pageKey === null ? 'Disabled' : ($pageOn ? 'Enabled' : ($defaultStatus === 'Conditional' ? 'Conditional · currently off' : 'Disabled'));
                            ?>
                                <tr><td><?= e($pageLabel) ?></td><td><?= e($pageStatus) ?></td><td>
                                    <?php if ($pageKey !== null): ?>
                                        <input type="hidden" name="<?= e($pageKey) ?>" value="0">
                                        <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" id="<?= e($pageKey) ?>" name="<?= e($pageKey) ?>" value="1" <?= $pageOn ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($pageKey) ?>"><?= $defaultStatus === 'Conditional' ? 'Allow when suitable' : 'Enable' ?></label></div>
                                    <?php else: ?><span class="text-muted">Fixed off</span><?php endif; ?>
                                </td></tr>
                            <?php endforeach; ?>
                            </tbody></table></div></div>
                            <?php foreach (['ads_enabled' => 'Enable ads globally', 'ads_header_enabled' => 'Header ad', 'ads_footer_enabled' => 'Footer ad', 'ads_left_gutter_enabled' => 'Left desktop gutter', 'ads_right_gutter_enabled' => 'Right desktop gutter', 'ads_in_article_enabled' => 'In-article ad', 'ads_mobile_enabled' => 'Allow ads on mobile', 'ads_sensitive_exclusion' => 'Exclude sensitive articles'] as $adKey => $adLabel): ?>
                                <div class="col-md-4"><div class="form-check form-switch"><input type="hidden" name="<?= e($adKey) ?>" value="0"><input class="form-check-input" type="checkbox" role="switch" id="<?= e($adKey) ?>" name="<?= e($adKey) ?>" value="1" <?= (string)($settings[$adKey] ?? (in_array($adKey, ['ads_enabled','ads_mobile_enabled','ads_sensitive_exclusion'], true) ? '1' : '0')) === '1' ? 'checked' : '' ?>><label class="form-check-label" for="<?= e($adKey) ?>"><?= e($adLabel) ?></label></div></div>
                            <?php endforeach; ?>
                            <div class="col-md-6"><label class="form-label fw-bold">AdSense publisher ID</label><input type="text" name="ads_publisher_id" class="form-control" value="<?= e($settings['ads_publisher_id'] ?? 'pub-5149941446062796') ?>" placeholder="pub-1234567890123456"></div>
                            <?php foreach (['header'=>'Header','footer'=>'Footer','left'=>'Left gutter','right'=>'Right gutter','in_article'=>'In-article'] as $adSlotKey=>$adSlotLabel): ?>
                                <div class="col-md-6"><label class="form-label fw-bold"><?= e($adSlotLabel) ?> AdSense unit ID</label><input type="text" name="ads_<?= e($adSlotKey) ?>_slot" class="form-control" inputmode="numeric" pattern="[0-9]{4,20}" value="<?= e($settings['ads_' . $adSlotKey . '_slot'] ?? '') ?>" placeholder="Ad unit ID"></div>
                            <?php endforeach; ?>
                            <div class="col-12"><label class="form-label fw-bold">ads.txt contents</label><textarea name="ads_txt_content" class="form-control font-monospace" rows="3"><?= e($settings['ads_txt_content'] ?? (is_file(__DIR__ . '/../ads.txt') ? file_get_contents(__DIR__ . '/../ads.txt') : '')) ?></textarea><small class="text-muted">Saved to the site root as <code>/ads.txt</code>.</small></div>

                            <!-- Footer Text -->
                            <div class="col-12 mt-2">
                                <label class="form-label fw-bold">Footer Text</label>
                                <textarea name="footer_text" class="form-control" rows="2"><?= e($settings['footer_text'] ?? '') ?></textarea>
                            </div>

                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary px-4 py-2">Save Settings</button>
                            </div>
                        </div>
                    </form>
                </div>

                </div>

                <?php if (is_role('super_admin')): ?>
                <div class="admin-card mt-4 border-start border-4 border-success">
                    <?php $vStats = $content->getVisitorStats(); ?>
                    <h3 class="text-success mb-2"><i class="fa-solid fa-chart-pie me-2"></i>Visitor Analytics & Monthly Database Archival</h3>
                    <p class="text-muted mb-4">Real-time unique visits are logged in Table 1 (<code>visitors</code>). Super Admins can archive live counts into Table 2 (<code>settings: visitor_historical_total</code>) at the end of each month and reset Table 1 to 0 rows.</p>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted small font-bold text-uppercase">Table 2: Historical Total</div>
                                <div class="fs-3 fw-bold text-dark mt-1"><?= number_format($vStats['historical_total']) ?></div>
                                <small class="text-muted">Archived Cumulative Sum</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted small font-bold text-uppercase">Table 1: Active Month Logs</div>
                                <div class="fs-3 fw-bold text-primary mt-1"><?= number_format($vStats['live_count']) ?></div>
                                <small class="text-muted">Live Rows in <code>visitors</code> Table</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted small font-bold text-uppercase">Combined Displayed Total</div>
                                <div class="fs-3 fw-bold text-success mt-1"><?= number_format($vStats['total']) ?></div>
                                <small class="text-muted">Live Public Total (Footer)</small>
                            </div>
                        </div>
                    </div>

                    <form method="post" onsubmit="return confirm('Are you sure you want to archive current month logs? This will add <?= number_format($vStats['live_count']) ?> logs to the historical baseline and reset Table 1 (visitors) to 0 rows.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="archive_visitor_logs">
                        <button type="submit" class="btn btn-success font-semibold px-4">
                            <i class="fa-solid fa-box-archive me-2"></i>Archive & Reset Current Month Visitor Logs
                        </button>
                    </form>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="admin-card">
                    <h2 class="mb-0">Module Management</h2>
                    <p class="mt-3">Please select a valid module from the sidebar to manage content.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
<?php endif; ?>
<!-- Social Media Share Modal -->
<div class="modal fade" id="socialShareModal" tabindex="-1" aria-labelledby="socialShareModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="modal-title mb-0" id="socialShareModalLabel"><i class="fa-solid fa-share-nodes me-2 text-warning"></i> Publish & Share Story to Social Media</h5>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-warning text-white py-0 px-2" onclick="openSocialConfigModal()"><i class="fa-solid fa-gear me-1"></i> Configure</button>
                    <button type="button" class="btn-close btn-close-white ms-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <h6 class="fw-bold mb-1 text-primary" id="modalStoryTitle">Story Title</h6>
                <p class="small text-muted mb-3 text-truncate" id="modalStoryUrl"></p>
                
                <div class="mb-3">
                    <label class="form-label font-semibold small text-muted">Formatted Social Post Copy:</label>
                    <textarea class="form-control form-control-sm font-monospace" id="modalSocialText" rows="4" readonly></textarea>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2 w-100" onclick="copyModalSocialText()"><i class="fa-solid fa-copy me-1"></i> Copy Post Text</button>
                </div>

                <hr class="my-3">

                <div class="d-grid gap-2">
                    <a id="modalFbBtn" href="#" target="_blank" class="btn btn-primary"><i class="fa-brands fa-facebook me-2"></i> Share on Facebook</a>
                    <a id="modalTwBtn" href="#" target="_blank" class="btn btn-dark"><i class="fa-brands fa-x-twitter me-2"></i> Tweet on Twitter / X</a>
                    <a id="modalWaBtn" href="#" target="_blank" class="btn btn-success"><i class="fa-brands fa-whatsapp me-2"></i> Send to WhatsApp</a>
                    <a id="modalLnBtn" href="#" target="_blank" class="btn btn-info text-white"><i class="fa-brands fa-linkedin me-2"></i> Share on LinkedIn</a>
                    <a id="modalTgBtn" href="#" target="_blank" class="btn btn-secondary"><i class="fa-brands fa-telegram me-2"></i> Share on Telegram</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Social Account Configuration Modal -->
<div class="modal fade" id="socialConfigModal" tabindex="-1" aria-labelledby="socialConfigModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="socialConfigModalLabel"><i class="fa-solid fa-sliders me-2 text-warning"></i> Configure Social Media Accounts</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-4"><i class="fa-solid fa-circle-info me-1 text-primary"></i> Enter your official social media account links, handles, or channels. Stories published from this CMS panel will target your configured accounts.</p>
                <form id="socialConfigForm" onsubmit="saveSocialConfig(event)">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fab fa-facebook text-primary me-1"></i> Facebook Page / Profile URL</label>
                            <input type="text" id="cfg_facebook" class="form-control" placeholder="https://facebook.com/pradeepsarang" value="<?= e($settings['facebook'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fab fa-x-twitter me-1"></i> Twitter / X Handle or Profile</label>
                            <input type="text" id="cfg_twitter" class="form-control" placeholder="@pradeepsarang" value="<?= e($settings['twitter'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fab fa-whatsapp text-success me-1"></i> WhatsApp Number or Channel Link</label>
                            <input type="text" id="cfg_whatsapp" class="form-control" placeholder="+919450000000 or https://chat.whatsapp.com/..." value="<?= e($settings['whatsapp'] ?? $settings['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fab fa-linkedin text-info me-1"></i> LinkedIn Profile / Page URL</label>
                            <input type="text" id="cfg_linkedin" class="form-control" placeholder="https://linkedin.com/in/pradeepsarang" value="<?= e($settings['linkedin'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fab fa-telegram text-secondary me-1"></i> Telegram Channel / Group</label>
                            <input type="text" id="cfg_telegram" class="form-control" placeholder="@pradeepsarang or https://t.me/pradeepsarang" value="<?= e($settings['telegram'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label font-semibold"><i class="fa-solid fa-hashtag text-warning me-1"></i> Default Social Hashtags</label>
                            <input type="text" id="cfg_social_hashtags" class="form-control" placeholder="#PradeepSarang #AwadhiLiterature #GreenGang" value="<?= e($settings['social_hashtags'] ?? '#PradeepSarang #AwadhiLiterature #GreenGang') ?>">
                        </div>
                    </div>
                    <div class="mt-4 text-end">
                        <button type="button" class="btn btn-outline-secondary me-2" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Universal Media Gallery Modal (Blogs, Events, Campaigns) -->
<div class="modal fade" id="blogMediaModal" tabindex="-1" aria-labelledby="blogMediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title mb-0" id="blogMediaModalLabel">
                        <i class="fa-solid fa-photo-film text-warning me-2"></i> Media Gallery & Library
                    </h5>
                    <span class="badge bg-secondary" id="galleryCountBadge">0 images</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <!-- Toolbar with Search, Category Filter, and Upload -->
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-md-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                            <input type="text" id="gallerySearchInput" class="form-control" placeholder="Search images by name..." onkeyup="filterMediaGallery()">
                        </div>
                    </div>
                    <div class="col-md-4 text-md-center">
                        <div class="btn-group btn-group-sm" role="group" id="galleryFolderFilter">
                            <button type="button" class="btn btn-outline-primary active" id="btnFilterAll" onclick="filterGalleryByFolder('all')">All</button>
                            <button type="button" class="btn btn-outline-primary" id="btnFilterBlogs" onclick="filterGalleryByFolder('blogs')">Blogs</button>
                            <button type="button" class="btn btn-outline-primary" id="btnFilterEvents" onclick="filterGalleryByFolder('events')">Events</button>
                            <button type="button" class="btn btn-outline-primary" id="btnFilterCampaigns" onclick="filterGalleryByFolder('campaigns')">Campaigns</button>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex justify-content-md-end gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadBlogMediaGallery()" title="Reload images from server">
                            <i class="fa-solid fa-rotate me-1"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="document.getElementById('galleryModalUploadInput').click()">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload New Image
                        </button>
                        <input type="file" id="galleryModalUploadInput" accept="image/*" style="display:none;" onchange="uploadMediaFileAjax(this)">
                    </div>
                </div>

                <!-- Upload Status / Alert -->
                <div id="galleryUploadAlert" class="alert alert-info py-2 px-3 small d-none align-items-center mb-3">
                    <div class="spinner-border spinner-border-sm me-2"></div>
                    <span id="galleryUploadAlertText">Uploading and converting image to WebP...</span>
                </div>

                <!-- Gallery Loading State -->
                <div id="galleryLoadingSpinner" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">Loading server media gallery...</div>
                </div>

                <!-- Empty State -->
                <div id="galleryGridEmpty" class="text-center py-5 text-muted d-none">
                    <i class="fa-regular fa-image fa-3x mb-2 opacity-50"></i>
                    <p class="mb-2">No images found in your media directory.</p>
                    <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('galleryModalUploadInput').click()">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload Your First Image
                    </button>
                </div>

                <!-- Grid -->
                <div id="galleryGrid" class="row g-3 overflow-auto" style="max-height: 480px; min-height: 240px;">
                    <!-- Dynamically populated via JS -->
                </div>
            </div>

            <!-- Modal Footer with Selection Preview -->
            <div class="modal-footer bg-light d-flex justify-content-between align-items-center py-2 px-3">
                <div class="d-flex align-items-center gap-2 text-truncate me-2" id="gallerySelectionInfo">
                    <span class="text-muted small"><i class="fa-regular fa-hand-pointer me-1"></i> Click any image to select, or double-click to apply immediately.</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm px-3" id="btnConfirmMediaSelect" onclick="confirmMediaSelection()" disabled>
                        <i class="fa-solid fa-check me-1"></i> Use Selected Image
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Universal Media Gallery JS Logic (Blogs, Events, Campaigns)
let mediaGalleryList = [];
let selectedMediaItem = null;
let mediaModalInstance = null;
let currentFolderFilter = 'all';

let activeMediaTarget = {
    context: 'blogs',       // 'blogs', 'events', 'campaigns'
    inputId: 'existing_banner',
    previewId: 'featuredImgPreview',
    filenameId: 'featuredImgPathText',
    wrapId: 'featuredImgPreviewWrap',
    emptyBoxId: 'featuredImgEmptyBox'
};

function openBlogMediaModal() {
    activeMediaTarget = {
        context: 'blogs',
        inputId: 'existing_banner',
        previewId: 'featuredImgPreview',
        filenameId: 'featuredImgPathText',
        wrapId: 'featuredImgPreviewWrap',
        emptyBoxId: 'featuredImgEmptyBox'
    };
    filterGalleryByFolder('blogs');
    openMediaModalInstance();
}

function openEventMediaModal() {
    activeMediaTarget = {
        context: 'events',
        inputId: 'event_existing_image',
        previewId: 'event_img_preview',
        filenameId: 'event_img_filename',
        wrapId: 'event_preview_container',
        emptyBoxId: 'event_empty_box'
    };
    filterGalleryByFolder('events');
    openMediaModalInstance();
}

function openCampaignMediaModal() {
    activeMediaTarget = {
        context: 'campaigns',
        inputId: 'campaign_existing_image',
        previewId: 'campaign_img_preview',
        filenameId: 'campaign_img_filename',
        wrapId: 'campaign_preview_container',
        emptyBoxId: 'campaign_empty_box'
    };
    filterGalleryByFolder('campaigns');
    openMediaModalInstance();
}

function openMediaModalInstance() {
    const modalEl = document.getElementById('blogMediaModal');
    if (!modalEl) return;
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        mediaModalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        mediaModalInstance.show();
    }
    if (mediaGalleryList.length === 0) {
        loadBlogMediaGallery();
    } else {
        filterMediaGallery();
    }
}

function filterGalleryByFolder(folder) {
    currentFolderFilter = folder;
    const btns = document.querySelectorAll('#galleryFolderFilter .btn');
    btns.forEach(b => b.classList.remove('active'));
    if (folder === 'blogs') {
        const b = document.getElementById('btnFilterBlogs'); if (b) b.classList.add('active');
    } else if (folder === 'events') {
        const b = document.getElementById('btnFilterEvents'); if (b) b.classList.add('active');
    } else if (folder === 'campaigns') {
        const b = document.getElementById('btnFilterCampaigns'); if (b) b.classList.add('active');
    } else {
        const b = document.getElementById('btnFilterAll'); if (b) b.classList.add('active');
    }
    filterMediaGallery();
}

function loadBlogMediaGallery() {
    const spinner = document.getElementById('galleryLoadingSpinner');
    const grid = document.getElementById('galleryGrid');
    const emptyBox = document.getElementById('galleryGridEmpty');
    
    if (spinner) spinner.classList.remove('d-none');
    if (grid) grid.innerHTML = '';
    if (emptyBox) emptyBox.classList.add('d-none');

    fetch('index.php?action=get_blog_media', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (spinner) spinner.classList.add('d-none');
        if (data.success && Array.isArray(data.images)) {
            mediaGalleryList = data.images;
            filterMediaGallery();
            const badge = document.getElementById('galleryCountBadge');
            if (badge) badge.innerText = `${mediaGalleryList.length} images`;
        } else {
            if (emptyBox) emptyBox.classList.remove('d-none');
        }
    })
    .catch(err => {
        if (spinner) spinner.classList.add('d-none');
        if (emptyBox) {
            emptyBox.classList.remove('d-none');
            emptyBox.innerHTML = `<div class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i> Failed to load media gallery.</div>`;
        }
    });
}

function filterMediaGallery() {
    const q = (document.getElementById('gallerySearchInput')?.value || '').toLowerCase().trim();
    let filtered = mediaGalleryList;
    if (currentFolderFilter && currentFolderFilter !== 'all') {
        filtered = filtered.filter(item => {
            if (item.folder === currentFolderFilter) return true;
            if (item.path && item.path.includes('/' + currentFolderFilter + '/')) return true;
            if (item.folder === 'uploads' || item.folder === 'assets') return true;
            return false;
        });
    }
    if (q) {
        filtered = filtered.filter(item => 
            (item.filename && item.filename.toLowerCase().includes(q)) || 
            (item.path && item.path.toLowerCase().includes(q))
        );
    }
    renderMediaGalleryGrid(filtered);
}

function renderMediaGalleryGrid(items) {
    const grid = document.getElementById('galleryGrid');
    const emptyBox = document.getElementById('galleryGridEmpty');
    if (!grid) return;
    
    grid.innerHTML = '';
    if (items.length === 0) {
        if (emptyBox) emptyBox.classList.remove('d-none');
        return;
    }
    if (emptyBox) emptyBox.classList.add('d-none');

    const curVal = (activeMediaTarget.inputId && document.getElementById(activeMediaTarget.inputId) ? document.getElementById(activeMediaTarget.inputId).value : '').trim();

    items.forEach((item, index) => {
        const isCur = (curVal !== '' && (curVal === item.path || curVal.endsWith(item.filename)));
        const col = document.createElement('div');
        col.className = 'col-6 col-sm-4 col-md-3 col-lg-2';
        col.innerHTML = `
            <div class="card h-100 border media-thumb-card ${isCur ? 'border-primary shadow-sm bg-primary-subtle' : ''}" 
                 style="cursor: pointer; transition: all 0.2s;" 
                 data-index="${index}"
                 data-path="${escapeHtml(item.path)}"
                 data-url="${escapeHtml(item.url)}"
                 onclick="selectMediaItemDirect(${index})" 
                 ondblclick="confirmMediaSelection()">
                <div class="position-relative overflow-hidden bg-light" style="aspect-ratio: 1; border-radius: 4px 4px 0 0;">
                    <img src="${escapeHtml(item.url)}" class="w-100 h-100 object-fit-cover" loading="lazy" alt="${escapeHtml(item.filename)}" onerror="this.onerror=null; this.src='<?= e(base_url('assets/images/slider_final_1.webp')) ?>';">
                    <div class="check-badge position-absolute top-0 end-0 m-1 badge bg-primary ${isCur ? '' : 'd-none'}">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <div class="position-absolute bottom-0 start-0 m-1 badge bg-dark bg-opacity-50 text-white" style="font-size: 9px;">
                        ${escapeHtml(item.folder || '')}
                    </div>
                </div>
                <div class="p-2 small">
                    <div class="text-truncate fw-semibold" title="${escapeHtml(item.filename)}" style="font-size: 11px;">${escapeHtml(item.filename)}</div>
                    <div class="text-muted d-flex justify-content-between mt-1" style="font-size: 10px;">
                        <span>${escapeHtml(item.size || '')}</span>
                        <span>${escapeHtml(item.date ? item.date.split(',')[0] : '')}</span>
                    </div>
                </div>
            </div>
        `;
        grid.appendChild(col);
        if (isCur && !selectedMediaItem) {
            selectMediaItemDirect(index);
        }
    });
}

function selectMediaItemDirect(index) {
    const item = mediaGalleryList[index];
    if (!item) return;
    selectedMediaItem = item;

    document.querySelectorAll('.media-thumb-card').forEach((card) => {
        const cardPath = card.getAttribute('data-path');
        const badge = card.querySelector('.check-badge');
        if (cardPath === item.path) {
            card.classList.add('border-primary', 'shadow-sm', 'bg-primary-subtle');
            if (badge) badge.classList.remove('d-none');
        } else {
            card.classList.remove('border-primary', 'shadow-sm', 'bg-primary-subtle');
            if (badge) badge.classList.add('d-none');
        }
    });

    const info = document.getElementById('gallerySelectionInfo');
    if (info) {
        info.innerHTML = `
            <img src="${escapeHtml(item.url)}" class="rounded border" style="width: 38px; height: 38px; object-fit: cover;">
            <div class="text-truncate" style="max-width: 400px;">
                <div class="fw-semibold small text-truncate">${escapeHtml(item.filename)}</div>
                <div class="text-muted" style="font-size: 11px;">${escapeHtml(item.path)} • ${escapeHtml(item.size)}</div>
            </div>
        `;
    }

    const btn = document.getElementById('btnConfirmMediaSelect');
    if (btn) btn.disabled = false;
}

function confirmMediaSelection() {
    if (!selectedMediaItem) return;
    
    if (activeMediaTarget.inputId) {
        const input = document.getElementById(activeMediaTarget.inputId);
        if (input) input.value = selectedMediaItem.path;
    }

    if (activeMediaTarget.previewId) {
        const img = document.getElementById(activeMediaTarget.previewId);
        if (img) img.src = selectedMediaItem.url;
    }

    if (activeMediaTarget.filenameId) {
        const label = document.getElementById(activeMediaTarget.filenameId);
        if (label) label.innerText = selectedMediaItem.path;
    }

    if (activeMediaTarget.wrapId) {
        const wrap = document.getElementById(activeMediaTarget.wrapId);
        if (wrap) {
            wrap.classList.remove('d-none');
            wrap.style.display = '';
        }
    }

    if (activeMediaTarget.emptyBoxId) {
        const empty = document.getElementById(activeMediaTarget.emptyBoxId);
        if (empty) {
            empty.classList.add('d-none');
            empty.style.display = 'none';
        }
    }

    if (mediaModalInstance) {
        mediaModalInstance.hide();
    }
}

function removeFeaturedImage() {
    const input = document.getElementById('existing_banner');
    if (input) input.value = '';
    const directInput = document.getElementById('direct_banner_image_input');
    if (directInput) directInput.value = '';
    const wrap = document.getElementById('featuredImgPreviewWrap');
    const emptyBox = document.getElementById('featuredImgEmptyBox');
    if (wrap) wrap.classList.add('d-none');
    if (emptyBox) emptyBox.classList.remove('d-none');
    selectedMediaItem = null;
}

function removeEventImage() {
    const input = document.getElementById('event_existing_image');
    if (input) input.value = '';
    const fileInput = document.getElementById('event_file_input');
    if (fileInput) fileInput.value = '';
    const urlInput = document.getElementById('event_image_url_input');
    if (urlInput) urlInput.value = '';
    const wrap = document.getElementById('event_preview_container');
    const emptyBox = document.getElementById('event_empty_box');
    if (wrap) wrap.style.display = 'none';
    if (emptyBox) emptyBox.classList.remove('d-none');
    selectedMediaItem = null;
}

function removeCampaignImage() {
    const input = document.getElementById('campaign_existing_image');
    if (input) input.value = '';
    const fileInput = document.getElementById('campaign_file_input');
    if (fileInput) fileInput.value = '';
    const wrap = document.getElementById('campaign_preview_container');
    const emptyBox = document.getElementById('campaign_empty_box');
    if (wrap) wrap.style.display = 'none';
    if (emptyBox) emptyBox.classList.remove('d-none');
    selectedMediaItem = null;
}

function uploadMediaFileAjax(input) {
    if (!input || !input.files || input.files.length === 0) return;
    const originalFile = input.files[0];
    const alertBox = document.getElementById('galleryUploadAlert');
    const alertText = document.getElementById('galleryUploadAlertText');
    const currentFolder = activeMediaTarget.context || 'blogs';

    if (alertBox) {
        alertBox.className = 'alert alert-info py-2 px-3 small d-flex align-items-center mb-3';
        if (alertText) alertText.innerText = 'Optimizing and uploading "' + originalFile.name + '"...';
    }

    // Helper to send actual fetch upload
    function executeFetchUpload(fileToSend) {
        const formData = new FormData();
        formData.append('action', 'upload_blog_media');
        formData.append('media_file', fileToSend);
        formData.append('folder', currentFolder);
        formData.append('csrf_token', '<?= csrf_token() ?>');

        fetch('index.php', {
            method: 'POST',
            body: formData,
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_token() ?>'
            }
        })
        .then(async r => {
            const text = await r.text();
            let res;
            try {
                const match = text.match(/\{[\s\S]*\}/);
                res = match ? JSON.parse(match[0]) : JSON.parse(text);
            } catch(e) {
                res = { success: false, message: `Server error (HTTP ${r.status}). File upload may exceed server limits.` };
            }
            return res;
        })
        .then(res => {
            input.value = '';
            const isSuccess = res.success === true || res.status === 'success';
            const errMsg = res.message || res.error || 'Upload failed.';
            
            if (isSuccess) {
                if (alertBox) {
                    alertBox.className = 'alert alert-success py-2 px-3 small d-flex align-items-center mb-3';
                    if (alertText) alertText.innerHTML = '<i class="fa-solid fa-circle-check me-2"></i> Successfully uploaded and added to media library!';
                    setTimeout(() => { alertBox.classList.add('d-none'); }, 3000);
                }
                const newItem = {
                    path: res.path,
                    url: res.url,
                    filename: res.filename,
                    folder: res.folder || currentFolder,
                    size: res.size,
                    date: res.date,
                    timestamp: Date.now() / 1000
                };
                mediaGalleryList.unshift(newItem);
                filterMediaGallery();
                selectMediaItemDirect(0);
                const badge = document.getElementById('galleryCountBadge');
                if (badge) badge.innerText = `${mediaGalleryList.length} images`;
            } else {
                if (alertBox) {
                    alertBox.className = 'alert alert-danger py-2 px-3 small d-flex align-items-center mb-3';
                    if (alertText) alertText.innerHTML = '<i class="fa-solid fa-circle-exclamation me-2"></i> ' + errMsg;
                }
            }
        })
        .catch(err => {
            input.value = '';
            if (alertBox) {
                alertBox.className = 'alert alert-danger py-2 px-3 small d-flex align-items-center mb-3';
                if (alertText) alertText.innerHTML = '<i class="fa-solid fa-circle-exclamation me-2"></i> Upload request failed. Please check network connection.';
            }
        });
    }

    // Automatic Client-Side Image Compression for large images
    if (originalFile.type && originalFile.type.startsWith('image/') && originalFile.type !== 'image/svg+xml') {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                const maxWidth = 1920;
                const maxHeight = 1080;
                let width = img.width;
                let height = img.height;

                if (width > maxWidth || height > maxHeight) {
                    const ratio = Math.min(maxWidth / width, maxHeight / height);
                    width = Math.round(width * ratio);
                    height = Math.round(height * ratio);
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob(function(blob) {
                    if (blob && blob.size < originalFile.size) {
                        const cleanName = originalFile.name.replace(/\.[^/.]+$/, "") + ".webp";
                        const compressedFile = new File([blob], cleanName, {
                            type: 'image/webp',
                            lastModified: Date.now()
                        });
                        executeFetchUpload(compressedFile);
                    } else {
                        executeFetchUpload(originalFile);
                    }
                }, 'image/webp', 0.85);
            };
            img.onerror = function() { executeFetchUpload(originalFile); };
            img.src = e.target.result;
        };
        reader.onerror = function() { executeFetchUpload(originalFile); };
        reader.readAsDataURL(originalFile);
    } else {
        executeFetchUpload(originalFile);
    }
}

function handleDirectBannerUpload(input) {
    if (input && input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const imgPreview = document.getElementById('featuredImgPreview');
            if (imgPreview) imgPreview.src = e.target.result;
            const pathLabel = document.getElementById('featuredImgPathText');
            if (pathLabel) pathLabel.innerText = 'New local file: ' + file.name;
            const wrap = document.getElementById('featuredImgPreviewWrap');
            const emptyBox = document.getElementById('featuredImgEmptyBox');
            if (wrap) wrap.classList.remove('d-none');
            if (emptyBox) emptyBox.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    }
}

function handleDirectEventUpload(input) {
    if (input && input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const imgPreview = document.getElementById('event_img_preview');
            if (imgPreview) imgPreview.src = e.target.result;
            const pathLabel = document.getElementById('event_img_filename');
            if (pathLabel) pathLabel.innerText = 'New local file: ' + file.name;
            const wrap = document.getElementById('event_preview_container');
            const emptyBox = document.getElementById('event_empty_box');
            if (wrap) { wrap.classList.remove('d-none'); wrap.style.display = ''; }
            if (emptyBox) emptyBox.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    }
}

function handleDirectCampaignUpload(input) {
    if (input && input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const imgPreview = document.getElementById('campaign_img_preview');
            if (imgPreview) imgPreview.src = e.target.result;
            const pathLabel = document.getElementById('campaign_img_filename');
            if (pathLabel) pathLabel.innerText = 'New local file: ' + file.name;
            const wrap = document.getElementById('campaign_preview_container');
            const emptyBox = document.getElementById('campaign_empty_box');
            if (wrap) { wrap.classList.remove('d-none'); wrap.style.display = ''; }
            if (emptyBox) emptyBox.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
    });
}


window.configuredSocialSettings = <?= json_encode([
    'facebook' => $settings['facebook'] ?? '',
    'twitter' => $settings['twitter'] ?? '',
    'whatsapp' => $settings['whatsapp'] ?? ($settings['phone'] ?? ''),
    'linkedin' => $settings['linkedin'] ?? '',
    'telegram' => $settings['telegram'] ?? '',
    'social_hashtags' => $settings['social_hashtags'] ?? '#PradeepSarang #AwadhiLiterature #GreenGang'
]) ?>;

function updateSocialBadges(data) {
    if (document.getElementById('badge_fb_status')) {
        document.getElementById('badge_fb_status').innerText = data.facebook ? 'Configured' : 'Setup';
    }
    if (document.getElementById('badge_tw_status')) {
        document.getElementById('badge_tw_status').innerText = data.twitter ? data.twitter : 'Setup';
    }
    if (document.getElementById('badge_wa_status')) {
        document.getElementById('badge_wa_status').innerText = data.whatsapp ? 'Configured' : 'Setup';
    }
    if (document.getElementById('badge_ln_status')) {
        document.getElementById('badge_ln_status').innerText = data.linkedin ? 'Configured' : 'Setup';
    }
}

function toggleInlineSocialConfig() {
    const el = document.getElementById('inlineSocialConfigPanel');
    if (!el) {
        openSocialConfigModal();
        return;
    }
    const bsCollapse = bootstrap.Collapse.getInstance(el) || new bootstrap.Collapse(el, { toggle: false });
    if (el.classList.contains('show')) {
        bsCollapse.hide();
    } else {
        document.getElementById('inline_cfg_facebook').value = window.configuredSocialSettings.facebook || '';
        document.getElementById('inline_cfg_twitter').value = window.configuredSocialSettings.twitter || '';
        document.getElementById('inline_cfg_whatsapp').value = window.configuredSocialSettings.whatsapp || '';
        document.getElementById('inline_cfg_linkedin').value = window.configuredSocialSettings.linkedin || '';
        document.getElementById('inline_cfg_telegram').value = window.configuredSocialSettings.telegram || '';
        document.getElementById('inline_cfg_social_hashtags').value = window.configuredSocialSettings.social_hashtags || '#PradeepSarang #AwadhiLiterature #GreenGang';
        bsCollapse.show();
    }
}

function openSocialConfigModal() {
    window.location.href = 'index.php?module=settings#social-settings';
}

function saveSocialConfig(e) {
    e.preventDefault();
    const data = {
        action: 'update_social_config',
        _csrf: '<?= csrf_token() ?>',
        facebook: document.getElementById('cfg_facebook').value.trim(),
        twitter: document.getElementById('cfg_twitter').value.trim(),
        whatsapp: document.getElementById('cfg_whatsapp').value.trim(),
        linkedin: document.getElementById('cfg_linkedin').value.trim(),
        telegram: document.getElementById('cfg_telegram').value.trim(),
        social_hashtags: document.getElementById('cfg_social_hashtags').value.trim()
    };

    $.post('index.php', data, function(res) {
        if (res.status === 'success') {
            window.configuredSocialSettings = res.data;
            updateSocialBadges(res.data);
            const modalEl = document.getElementById('socialConfigModal');
            const instance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            instance.hide();
            Swal.fire({ icon: 'success', title: 'Configured!', text: 'Social media account settings updated successfully.', timer: 2000, showConfirmButton: false });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to update settings.' });
        }
    }).fail(function() {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server error saving settings.' });
    });
}

function saveInlineSocialConfig(e) {
    e.preventDefault();
    const data = {
        action: 'update_social_config',
        _csrf: '<?= csrf_token() ?>',
        facebook: document.getElementById('inline_cfg_facebook').value.trim(),
        twitter: document.getElementById('inline_cfg_twitter').value.trim(),
        whatsapp: document.getElementById('inline_cfg_whatsapp').value.trim(),
        linkedin: document.getElementById('inline_cfg_linkedin').value.trim(),
        telegram: document.getElementById('inline_cfg_telegram').value.trim(),
        social_hashtags: document.getElementById('inline_cfg_social_hashtags').value.trim()
    };

    $.post('index.php', data, function(res) {
        if (res.status === 'success') {
            window.configuredSocialSettings = res.data;
            updateSocialBadges(res.data);
            const el = document.getElementById('inlineSocialConfigPanel');
            if (el && el.classList.contains('show')) {
                const bsCollapse = bootstrap.Collapse.getInstance(el) || new bootstrap.Collapse(el, { toggle: false });
                bsCollapse.hide();
            }
            Swal.fire({ icon: 'success', title: 'Configured!', text: 'Social media account settings saved successfully.', timer: 2000, showConfirmButton: false });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to save settings.' });
        }
    }).fail(function() {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Server error saving settings.' });
    });
}

function openSocialShareModal(data) {
    const title = data.title || '';
    const excerpt = data.excerpt || '';
    const url = data.url || '';
    const hashtags = window.configuredSocialSettings.social_hashtags || '#PradeepSarang #AwadhiLiterature #GreenGang';
    
    document.getElementById('modalStoryTitle').innerText = title;
    document.getElementById('modalStoryUrl').innerText = url;
    
    const postCopy = `${title}\n\n"${excerpt}"\n\nRead full story: ${url}\n\n${hashtags}`;
    document.getElementById('modalSocialText').value = postCopy;
    
    const encodedUrl = encodeURIComponent(url);
    const encodedTitle = encodeURIComponent(title);
    const encodedCopy = encodeURIComponent(postCopy);
    
    document.getElementById('modalFbBtn').href = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
    document.getElementById('modalTwBtn').href = `https://twitter.com/intent/tweet?text=${encodeURIComponent(title + '\n\n' + excerpt)}&url=${encodedUrl}`;
    document.getElementById('modalWaBtn').href = `https://api.whatsapp.com/send?text=${encodedCopy}`;
    document.getElementById('modalLnBtn').href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
    document.getElementById('modalTgBtn').href = `https://t.me/share/url?url=${encodedUrl}&text=${encodedTitle}`;
    
    const modal = new bootstrap.Modal(document.getElementById('socialShareModal'));
    modal.show();
}

function copyModalSocialText() {
    const textEl = document.getElementById('modalSocialText');
    textEl.select();
    navigator.clipboard.writeText(textEl.value).then(() => {
        Swal.fire({ icon: 'success', title: 'Copied!', text: 'Social post copy copied to clipboard.', timer: 2000, showConfirmButton: false });
    });
}

function getFormSocialPostData() {
    const titleInput = document.querySelector('input[name="title"]');
    const excerptInput = document.querySelector('textarea[name="excerpt"]');
    const slugInput = document.querySelector('input[name="slug"]');
    const hashtags = window.configuredSocialSettings.social_hashtags || '#PradeepSarang #AwadhiLiterature #GreenGang';
    
    const title = titleInput ? titleInput.value.trim() : 'Story Title';
    const excerpt = excerptInput ? excerptInput.value.trim() : '';
    const slug = slugInput ? slugInput.value.trim() : '';
    const baseUrl = '<?= e(base_url('/blog/')) ?>';
    const url = slug ? (baseUrl + slug) : baseUrl;
    const postCopy = `${title}\n\n${excerpt ? '"' + excerpt + '"\n\n' : ''}Read full story: ${url}\n\n${hashtags}`;
    
    return { title, excerpt, url, postCopy };
}

function triggerFormSocialPublish(platform) {
    const data = getFormSocialPostData();
    executePublishing(platform, data);
}

function executePublishing(platform, data) {
    const encodedUrl = encodeURIComponent(data.url);
    const encodedTitle = encodeURIComponent(data.title);
    const encodedCopy = encodeURIComponent(data.postCopy);
    
    let shareUrl = '#';
    if (platform === 'facebook') {
        shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
    } else if (platform === 'twitter') {
        const twHandle = window.configuredSocialSettings.twitter ? window.configuredSocialSettings.twitter.replace('@', '') : '';
        shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(data.title + (data.excerpt ? '\n\n' + data.excerpt : ''))}&url=${encodedUrl}${twHandle ? '&via=' + twHandle : ''}`;
    } else if (platform === 'whatsapp') {
        const waNum = window.configuredSocialSettings.whatsapp ? window.configuredSocialSettings.whatsapp.replace(/[^0-9]/g, '') : '';
        shareUrl = waNum ? `https://api.whatsapp.com/send?phone=${waNum}&text=${encodedCopy}` : `https://api.whatsapp.com/send?text=${encodedCopy}`;
    } else if (platform === 'linkedin') {
        shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
    } else if (platform === 'telegram') {
        shareUrl = `https://t.me/share/url?url=${encodedUrl}&text=${encodedTitle}`;
    }
    
    if (shareUrl !== '#') {
        window.open(shareUrl, '_blank', 'width=650,height=550');
    }
}

function copyFormSocialCopy() {
    const data = getFormSocialPostData();
    navigator.clipboard.writeText(data.postCopy).then(() => {
        Swal.fire({ icon: 'success', title: 'Copied!', text: 'Social media post text & link copied to clipboard.', timer: 2000, showConfirmButton: false });
    });
}

function previewSelectedImage(input, imgId, filenameId) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById(imgId);
            const filename = document.getElementById(filenameId);
            const container = document.getElementById('event_preview_container');
            const label = document.getElementById('event_preview_label');
            
            if (img) img.src = e.target.result;
            if (filename) filename.textContent = 'Selected file: ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            if (label) label.textContent = 'Selected Image Preview (Click "Save Event" to apply):';
            if (container) container.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}
function filterBlogsTable() {
    const searchVal = (document.getElementById('blogSearchInput')?.value || '').toLowerCase().trim();
    const catVal = (document.getElementById('blogCategoryFilter')?.value || '').toLowerCase().trim();
    const statusVal = (document.getElementById('blogStatusFilter')?.value || '').toLowerCase().trim();

    const rows = document.querySelectorAll('.blog-table-row');
    rows.forEach(row => {
        const title = row.dataset.title || '';
        const author = row.dataset.author || '';
        const cat = row.dataset.category || '';
        const status = row.dataset.status || '';

        const matchesSearch = !searchVal || title.includes(searchVal) || author.includes(searchVal);
        const matchesCat = !catVal || cat.includes(catVal);
        const matchesStatus = !statusVal || status === statusVal;

        if (matchesSearch && matchesCat && matchesStatus) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function resetBlogFilters() {
    if (document.getElementById('blogSearchInput')) document.getElementById('blogSearchInput').value = '';
    if (document.getElementById('blogCategoryFilter')) document.getElementById('blogCategoryFilter').value = '';
    if (document.getElementById('blogStatusFilter')) document.getElementById('blogStatusFilter').value = '';
    filterBlogsTable();
}

function markAllRead() {
    const badge = document.getElementById('notifBadge');
    if (badge) {
        badge.remove();
    }
    const btn = document.getElementById('markAllReadBtn');
    if (btn) {
        btn.remove();
    }
    const notifItems = document.querySelectorAll('#notifList .list-group-item');
    notifItems.forEach(item => {
        item.classList.remove('bg-light');
    });

    if (window._notifMarked) return;
    window._notifMarked = true;

    const formData = new FormData();
    formData.append('action', 'mark_notifications_read');
    formData.append('csrf_token', '<?= csrf_token() ?>');

    fetch('/admin/index.php', {
        method: 'POST',
        body: formData
    }).catch(err => console.error('Failed to mark notifications read:', err));
}
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script>
$(document).ready(function() {
    // 1. Initialize Rich Text Editor for Summary / Excerpt fields
    const $excerptElems = $('textarea[name="excerpt"]');
    if ($excerptElems.length) {
        $excerptElems.summernote({
            placeholder: 'Write a concise 2-3 sentence summary or excerpt...',
            tabsize: 2,
            height: 120,
            toolbar: [
                ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['view', ['codeview', 'fullscreen']]
            ],
            callbacks: {
                onChange: function(contents) {
                    $excerptElems.val(contents);
                    if (typeof updateLiveSEOPreview === 'function') {
                        updateLiveSEOPreview();
                    }
                }
            }
        });
    }

    // 2. Initialize Rich Text Editor for Full Content fields
    const $contentElems = $('textarea[name="content"], #blogContentEditor');
    if ($contentElems.length) {
        $contentElems.summernote({
            placeholder: 'Write the full article content here with formatting, headings, quotes, and media...',
            tabsize: 2,
            height: 400,
            toolbar: [
                ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video', 'hr']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ],
            callbacks: {
                onChange: function(contents) {
                    $contentElems.val(contents);
                    if (typeof updateLiveSEOPreview === 'function') {
                        updateLiveSEOPreview();
                    }
                }
            }
        });
    }

    // Ensure Summernote content syncs cleanly on form submission
    $('form').on('submit', function() {
        $excerptElems.each(function() {
            if ($(this).data('summernote')) {
                $(this).val($(this).summernote('code'));
            }
        });
        $contentElems.each(function() {
            if ($(this).data('summernote')) {
                $(this).val($(this).summernote('code'));
            }
        });
    });
});
</script>
</body>
</html>
