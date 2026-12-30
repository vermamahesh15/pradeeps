<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../models/ContentModel.php';
require_once __DIR__ . '/../models/Blog.php';
require_once __DIR__ . '/../models/BlogCategory.php';
require_once __DIR__ . '/../models/UserModel.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function mobile_json(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mobile_body(): array
{
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '{}', true);
    return is_array($body) ? $body : [];
}

function mobile_slug(string $value): string
{
    $slug = trim((string)preg_replace('/[^\p{L}\p{N}]+/u', '-', $value), '-');
    $slug = function_exists('mb_strtolower') ? mb_strtolower($slug, 'UTF-8') : strtolower($slug);
    return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
}

function mobile_fail(string $message, int $status = 400): never
{
    mobile_json(['ok' => false, 'message' => $message], $status);
}

function mobile_delete_upload(?string $relativePath): void
{
    $relativePath = trim((string)$relativePath);
    if ($relativePath === '' || preg_match('#^(?:https?:)?//#i', $relativePath)) return;
    $root = realpath(__DIR__ . '/../uploads');
    $file = realpath(__DIR__ . '/../' . ltrim($relativePath, '/'));
    if ($root && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) @unlink($file);
}

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $content = new ContentModel();
    $blogs = new Blog();
    $categories = new BlogCategory();
    $users = new UserModel();
    $db = $content->getConnection();
    if (!$db) mobile_fail('Database connection is unavailable.', 503);

    $db->exec("CREATE TABLE IF NOT EXISTS admin_mobile_tokens (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_admin_mobile_token_user (user_id),
        INDEX idx_admin_mobile_token_expiry (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $body = $method === 'POST' ? mobile_body() : [];
    $action = (string)($_GET['action'] ?? $_POST['action'] ?? $body['action'] ?? '');

    if ($method === 'POST' && $action === 'login') {
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $user = $email !== '' ? $users->findByEmail($email) : null;
        if (!$user || ($user['status'] ?? '') !== 'active' || !in_array(($user['role'] ?? ''), ['admin', 'super_admin'], true) || !password_verify($password, (string)$user['password'])) {
            mobile_fail('Email or password is incorrect, or this account is not active.', 401);
        }
        $token = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $expiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
        $insert = $db->prepare('INSERT INTO admin_mobile_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)');
        $insert->execute([':user_id' => (int)$user['id'], ':token_hash' => hash('sha256', $token), ':expires_at' => $expiresAt]);
        $users->updateLastLogin((int)$user['id']);
        $users->logAudit((int)$user['id'], 'Mobile App Login', $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);
        mobile_json(['ok' => true, 'token' => $token, 'expires_at' => $expiresAt, 'user' => ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']]]);
    }

    $authHeader = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($authHeader === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $authHeader = (string)($headers['Authorization'] ?? $headers['authorization'] ?? '');
    }
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]+)$/', $authHeader, $match)) mobile_fail('Sign in is required.', 401);
    $tokenHash = hash('sha256', $match[1]);
    $tokenQuery = $db->prepare('SELECT t.id AS token_id, u.id, u.name, u.email, u.role, u.status FROM admin_mobile_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = :token_hash AND t.expires_at > NOW() LIMIT 1');
    $tokenQuery->execute([':token_hash' => $tokenHash]);
    $admin = $tokenQuery->fetch(PDO::FETCH_ASSOC);
    if (!$admin || $admin['status'] !== 'active' || !in_array($admin['role'], ['admin', 'super_admin'], true)) mobile_fail('This session has expired. Please sign in again.', 401);

    $_SESSION['user_id'] = (int)$admin['id'];
    $_SESSION['user_name'] = $admin['name'];
    $_SESSION['user_role'] = $admin['role'];
    $_SESSION['admin_logged_in'] = true;

    if ($method === 'POST' && $action === 'upload_blog_image') {
        if (empty($_FILES['image'])) mobile_fail('Choose a featured image to upload.');
        $uploadError = '';
        $path = upload_file($_FILES['image'], $uploadError, 'blogs', 1200, 630);
        if (!$path) mobile_fail($uploadError ?: 'Featured image upload failed.');
        mobile_json(['ok' => true, 'path' => $path, 'url' => base_url($path)]);
    }

    if ($method === 'POST' && $action === 'upload_admin_media') {
        if (empty($_FILES['image'])) mobile_fail('Choose an image to upload.');
        $mediaTarget = (string)($_POST['target'] ?? '');
        $subfolder = ['gallery' => 'gallery', 'newspaper' => 'newspaper', 'stickers' => 'stickers'][$mediaTarget] ?? null;
        if (!$subfolder) mobile_fail('Choose a valid media collection.');
        $uploadError = '';
        $path = upload_file($_FILES['image'], $uploadError, $subfolder, 1800, 1800);
        if (!$path) mobile_fail($uploadError ?: 'Image upload failed.');
        mobile_json(['ok' => true, 'path' => $path, 'url' => base_url($path)]);
    }

    if ($method === 'POST' && $action === 'logout') {
        $del = $db->prepare('DELETE FROM admin_mobile_tokens WHERE id = :id');
        $del->execute([':id' => (int)$admin['token_id']]);
        $users->logAudit((int)$admin['id'], 'Mobile App Logout', $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);
        mobile_json(['ok' => true]);
    }

    $module = (string)($_GET['module'] ?? 'dashboard');
    $id = (int)($body['id'] ?? $_GET['id'] ?? 0);
    if ($method === 'GET') {
        switch ($module) {
            case 'dashboard':
                $metrics = $content->metrics();
                $metrics['authors'] = $users->getAdminUsersFilteredCount('author', 'active', '');
                $metrics['pending_donations'] = count(array_filter($content->allDonations(), static fn($row) => ($row['status'] ?? '') === 'pending'));
                mobile_json(['ok' => true, 'user' => ['name' => $admin['name'], 'role' => $admin['role']], 'metrics' => $metrics]);
            case 'authors':
                $rows = $users->getAdminUsersFiltered('', '', trim((string)($_GET['q'] ?? '')), 100, 0);
                foreach ($rows as &$row) unset($row['password']);
                unset($row);
                mobile_json(['ok' => true, 'items' => $rows]);
            case 'blogs':
                $blogItems = $blogs->all(100, 0);
                $blogSettings = $content->getSettings();
                $disabledBlogIds = array_values(array_filter(array_map('intval', explode(',', (string)($blogSettings['ads_article_disabled_ids'] ?? '')))));
                $blogLanguageMap = json_decode((string)($blogSettings['ads_article_languages'] ?? '{}'), true);
                if (!is_array($blogLanguageMap)) $blogLanguageMap = [];
                foreach ($blogItems as &$blogItem) {
                    $blogId = (int)($blogItem['id'] ?? 0);
                    $blogItem['article_ads_enabled'] = in_array($blogId, $disabledBlogIds, true) ? '0' : '1';
                    $blogItem['ad_content_language'] = $blogLanguageMap[(string)$blogId] ?? (!empty($blogItem['is_doha_book']) ? 'Awadhi' : 'Hindi');
                }
                unset($blogItem);
                mobile_json(['ok' => true, 'items' => $blogItems]);
            case 'categories': mobile_json(['ok' => true, 'items' => $categories->all()]);
            case 'donations': mobile_json(['ok' => true, 'items' => $content->allDonations(), 'settings' => $content->getDonationSettings()]);
            case 'gallery': mobile_json(['ok' => true, 'items' => $content->allGallery(200)]);
            case 'newspaper': mobile_json(['ok' => true, 'items' => $content->allNewspaperCuttings(200)]);
            case 'green_gang_stickers': mobile_json(['ok' => true, 'items' => $content->allGreenGangStickersAdmin()]);
            case 'volunteers': mobile_json(['ok' => true, 'items' => $content->filterVolunteers(['name' => trim((string)($_GET['q'] ?? ''))])]);
            default: mobile_fail('Unknown admin module.', 404);
        }
    }

    if ($method !== 'POST') mobile_fail('Unsupported method.', 405);
    $ok = false;
    switch ($action) {
        case 'save_author':
            $target = $id > 0 ? $users->find($id) : null;
            if ($target && $target['role'] === 'super_admin' && $admin['role'] !== 'super_admin') mobile_fail('Only a super admin can change a super admin account.', 403);
            $role = (string)($body['role'] ?? 'author');
            if (!in_array($role, ['author', 'admin', 'super_admin'], true)) mobile_fail('Invalid role.');
            if ($role === 'super_admin' && $admin['role'] !== 'super_admin') mobile_fail('Only a super admin can assign the super admin role.', 403);
            $record = [
                'name' => trim((string)($body['name'] ?? '')), 'email' => trim((string)($body['email'] ?? '')),
                'role' => $role, 'status' => (string)($body['status'] ?? 'active'),
                'biography' => (string)($body['biography'] ?? ''), 'designation' => (string)($body['designation'] ?? ''),
                'location' => (string)($body['location'] ?? ''), 'section_badge' => (string)($body['section_badge'] ?? ''),
                'inspiring_quote' => (string)($body['inspiring_quote'] ?? ''), 'stat_badges' => (string)($body['stat_badges'] ?? ''),
                'facebook_link' => (string)($body['facebook_link'] ?? ''), 'twitter_link' => (string)($body['twitter_link'] ?? ''),
                'linkedin_link' => (string)($body['linkedin_link'] ?? ''), 'whatsapp_link' => (string)($body['whatsapp_link'] ?? ''),
                'youtube_link' => (string)($body['youtube_link'] ?? ''), 'instagram_link' => (string)($body['instagram_link'] ?? ''),
            ];
            if ($record['name'] === '' || !filter_var($record['email'], FILTER_VALIDATE_EMAIL)) mobile_fail('Name and a valid email are required.');
            if ($id > 0) {
                if (!empty($body['password'])) $record['password'] = (string)$body['password'];
                $ok = $users->update($id, $record);
            } else {
                if (strlen((string)($body['password'] ?? '')) < 10) mobile_fail('Use a password with at least 10 characters.');
                $record['password'] = (string)$body['password'];
                $ok = $users->create($record) > 0;
            }
            break;
        case 'delete_author':
            $target = $users->find($id);
            if (!$target) mobile_fail('Account not found.', 404);
            if ($target['role'] === 'super_admin' && $admin['role'] !== 'super_admin') mobile_fail('Only a super admin can delete a super admin account.', 403);
            if ((int)$target['id'] === (int)$admin['id']) mobile_fail('You cannot delete the account currently signed in.', 400);
            $ok = $users->delete($id);
            break;
        case 'save_category':
            $name = trim((string)($body['name'] ?? ''));
            if ($name === '') mobile_fail('Category name is required.');
            $record = ['name' => $name, 'slug' => mobile_slug(trim((string)($body['slug'] ?? '')) ?: $name)];
            $ok = $id > 0 ? $categories->update($id, $record) : $categories->create($record) > 0;
            break;
        case 'delete_category': $ok = $categories->delete($id); break;
        case 'save_blog':
            $title = trim((string)($body['title'] ?? ''));
            $articleContent = trim((string)($body['content'] ?? ''));
            $categoryId = trim((string)($body['category_id'] ?? ''));
            if ($title === '' || $articleContent === '' || $categoryId === '') mobile_fail('Title, category and full content are required.');
            $requestedStatus = (string)($body['status'] ?? 'draft');
            $allowedStatuses = ['draft', 'pending', 'published', 'rejected', 'archived'];
            if (!in_array($requestedStatus, $allowedStatuses, true)) mobile_fail('Choose a valid blog status.');
            if ($admin['role'] !== 'admin' && $admin['role'] !== 'super_admin') mobile_fail('This account cannot publish blog posts.', 403);
            $imagePath = trim((string)($body['featured_image'] ?? '')) ?: trim((string)($body['banner_image'] ?? ''));
            if ($requestedStatus === 'published' && $imagePath === '') mobile_fail('Upload a featured image before publishing this blog.');
            $slugInput = trim((string)($body['slug'] ?? ''));
            $slugSource = $slugInput !== '' ? $slugInput : (trim((string)($body['en_title'] ?? '')) ?: $title);
            $blogStatus = $requestedStatus;
            $publishedAt = $blogStatus === 'published' ? (trim((string)($body['published_at'] ?? '')) ?: date('Y-m-d H:i:s')) : null;
            $existingBlog = $id > 0 ? $blogs->find($id) : null;
            if ($id > 0 && !$existingBlog) mobile_fail('Blog post not found.', 404);
            $defaultAuthor = $admin['name'] === 'Super Admin' ? 'डॉ. प्रदीप सारंग' : (string)$admin['name'];
            $record = [
                'title' => $title, 'en_title' => (string)($body['en_title'] ?? ''),
                'slug' => $blogs->normalizeSlug($slugSource, $id > 0 ? $id : null), 'category_id' => (int)$categoryId,
                'excerpt' => (string)($body['excerpt'] ?? ''), 'content' => (string)($body['content'] ?? ''),
                'featured_image' => $imagePath, 'banner_image' => $imagePath,
                'status' => $blogStatus, 'published_at' => $publishedAt,
                'author_id' => (int)($existingBlog['author_id'] ?? $admin['id']), 'author' => trim((string)($body['author'] ?? '')) ?: $defaultAuthor, 'created_by' => (int)($existingBlog['created_by'] ?? $admin['id']), 'updated_by' => (int)$admin['id'],
                'seo_title' => (string)($body['seo_title'] ?? ''), 'meta_description' => (string)($body['meta_description'] ?? ''),
                'meta_keywords' => (string)($body['meta_keywords'] ?? ''), 'canonical_url' => (string)($body['canonical_url'] ?? ''),
                'og_image' => trim((string)($body['og_image'] ?? '')) ?: $imagePath,
                'is_doha_book' => !empty($body['is_doha_book']) ? 1 : 0,
            ];
            $record = $blogs->autoGenerateSeoMeta($record, $categories);
            if ($id > 0) {
                $ok = $blogs->update($id, $record);
                $savedBlogId = $id;
            } else {
                $savedBlogId = $blogs->create($record);
                $ok = $savedBlogId > 0;
            }
            if ($ok) {
                // Ad controls are reserved for super admins. Regular admins get site defaults
                // on new posts and cannot change ad settings on existing posts from the app.
                if ($admin['role'] === 'super_admin' || !$existingBlog || !empty($record['is_doha_book'])) {
                    $settings = $content->getSettings();
                    $disabledIds = array_values(array_filter(array_map('intval', explode(',', (string)($settings['ads_article_disabled_ids'] ?? '')))));
                    $adLanguageMap = json_decode((string)($settings['ads_article_languages'] ?? '{}'), true);
                    if (!is_array($adLanguageMap)) $adLanguageMap = [];
                    if ($admin['role'] === 'super_admin') {
                        $adLanguage = in_array(($body['ad_content_language'] ?? ''), ['Hindi', 'Awadhi', 'Other'], true) ? $body['ad_content_language'] : (!empty($record['is_doha_book']) ? 'Awadhi' : 'Hindi');
                        $adEnabled = !empty($body['article_ads_enabled']) && $adLanguage !== 'Awadhi';
                    } else {
                        $adLanguage = !empty($record['is_doha_book']) ? 'Awadhi' : 'Hindi';
                        $adEnabled = !$existingBlog && empty($record['is_doha_book']);
                    }
                    $disabledIds = $adEnabled ? array_values(array_diff($disabledIds, [$savedBlogId])) : array_values(array_unique(array_merge($disabledIds, [$savedBlogId])));
                    $adLanguageMap[(string)$savedBlogId] = $adLanguage;
                    $content->updateSettings(['ads_article_disabled_ids' => implode(',', $disabledIds), 'ads_article_languages' => json_encode($adLanguageMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
                if ($blogStatus === 'pending' && ($existingBlog['status'] ?? '') !== 'pending') {
                    foreach ($users->all(100, 0) as $recipient) {
                        if (($recipient['role'] ?? '') === 'admin') $users->addNotification((int)$recipient['id'], 'Blog Submission', 'Blog "' . $title . '" was submitted from the mobile app by ' . $admin['name'] . ' for admin review.');
                    }
                }
                ps_generate_sitemap($blogs, $content);
            }
            break;
        case 'delete_blog': $ok = $blogs->delete($id); break;
        case 'update_donation_status':
            $status = (string)($body['status'] ?? '');
            if (!in_array($status, ['pending', 'verified', 'rejected'], true)) mobile_fail('Invalid donation status.');
            $ok = $content->updateDonationStatus($id, $status);
            break;
        case 'update_donation_settings':
            $settings = [];
            foreach (['org_name', 'account_name', 'bank_name', 'account_number', 'ifsc', 'upi_id', 'qr_code', 'phone', 'email', 'thank_you_msg'] as $field) {
                $settings[$field] = (string)($body[$field] ?? '');
            }
            $ok = $content->updateDonationSettings($settings);
            break;
        case 'save_gallery':
        case 'save_newspaper':
            $image = trim((string)($body['image'] ?? ''));
            $title = trim((string)($body['title'] ?? ''));
            if ($image === '') mobile_fail('Upload an image first.');
            if ($title === '') {
                $title = pathinfo(basename(parse_url($image, PHP_URL_PATH) ?: $image), PATHINFO_FILENAME);
                $title = trim(str_replace(['-', '_'], ' ', $title)) ?: 'Untitled image';
            }
            $ok = $action === 'save_gallery' ? $content->createGallery(['title' => $title, 'image' => $image]) : $content->createNewspaperCutting(['title' => $title, 'image' => $image]);
            break;
        case 'delete_gallery':
            $item = $content->findGallery($id);
            if ($item) mobile_delete_upload($item['image'] ?? '');
            $ok = $content->deleteGallery($id);
            break;
        case 'delete_newspaper':
            $item = $content->findNewspaperCutting($id);
            if ($item) mobile_delete_upload($item['image'] ?? '');
            $ok = $content->deleteNewspaperCutting($id);
            break;
        case 'save_sticker':
            $record = ['title' => trim((string)($body['title'] ?? '')), 'tagline' => (string)($body['tagline'] ?? ''), 'image' => trim((string)($body['image'] ?? '')), 'sort_order' => (int)($body['sort_order'] ?? 0), 'status' => (string)($body['status'] ?? 'active')];
            if ($record['image'] === '') mobile_fail('Upload a sticker image first.');
            if (!in_array($record['status'], ['active', 'hidden'], true)) mobile_fail('Choose a valid sticker status.');
            if ($record['title'] === '') {
                $record['title'] = pathinfo(basename(parse_url($record['image'], PHP_URL_PATH) ?: $record['image']), PATHINFO_FILENAME);
                $record['title'] = trim(str_replace(['-', '_'], ' ', $record['title'])) ?: 'Green Gang sticker';
            }
            $previousSticker = $id > 0 ? $content->findGreenGangSticker($id) : null;
            $ok = $id > 0 ? $content->updateGreenGangSticker($id, $record) : $content->createGreenGangSticker($record);
            if ($ok && $previousSticker && ($previousSticker['image'] ?? '') !== $record['image']) mobile_delete_upload($previousSticker['image'] ?? '');
            break;
        case 'delete_sticker':
            $item = $content->findGreenGangSticker($id);
            if ($item) mobile_delete_upload($item['image'] ?? '');
            $ok = $content->deleteGreenGangSticker($id);
            break;
        case 'update_volunteer':
            $status = (string)($body['status'] ?? 'Pending');
            if (!in_array($status, ['Active', 'Inactive', 'Pending'], true)) mobile_fail('Invalid volunteer status.');
            $ok = $content->updateVolunteerStatus($id, $status);
            break;
        case 'save_volunteer':
            $volunteerStatus = (string)($body['status'] ?? 'Pending');
            if (!in_array($volunteerStatus, ['Active', 'Inactive', 'Pending'], true)) mobile_fail('Invalid volunteer status.');
            if (trim((string)($body['full_name'] ?? '')) === '' || !filter_var((string)($body['email'] ?? ''), FILTER_VALIDATE_EMAIL)) mobile_fail('Volunteer name and a valid email are required.');
            $stmt = $db->prepare('UPDATE volunteers SET full_name = :full_name, father_name = :father_name, email = :email, gender = :gender, dob = :dob, phone = :phone, state = :state, district = :district, pincode = :pincode, occupation = :occupation, status = :status WHERE id = :id');
            $ok = $stmt->execute([
                ':full_name' => trim((string)($body['full_name'] ?? '')),
                ':father_name' => trim((string)($body['father_name'] ?? '')),
                ':email' => trim((string)($body['email'] ?? '')),
                ':gender' => (string)($body['gender'] ?? 'Other'), ':dob' => (string)($body['dob'] ?? '') ?: null,
                ':phone' => trim((string)($body['phone'] ?? '')), ':state' => trim((string)($body['state'] ?? '')),
                ':district' => trim((string)($body['district'] ?? '')), ':pincode' => trim((string)($body['pincode'] ?? '')),
                ':occupation' => trim((string)($body['occupation'] ?? '')), ':status' => $volunteerStatus, ':id' => $id,
            ]);
            break;
        case 'delete_volunteer': $ok = $content->deleteVolunteer($id); break;
        default: mobile_fail('Unknown action.', 404);
    }
    if (!$ok) mobile_fail('The requested change could not be saved.', 500);
    $users->logAudit((int)$admin['id'], 'Mobile Admin: ' . $action . ($id > 0 ? ' #' . $id : ''), $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null);
    mobile_json(['ok' => true]);
} catch (Throwable $exception) {
    error_log('Admin mobile API error: ' . $exception->getMessage());
    mobile_fail('The server could not complete this request.', 500);
}
