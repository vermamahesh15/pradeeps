<?php
declare(strict_types=1);

$post = $post ?? [];
$bookTitle = html_entity_decode(trim((string)($post['title'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$bookAuthor = html_entity_decode(trim((string)($post['author_name'] ?? $post['author'] ?? 'डॉ. प्रदीप सारंग')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$bookContent = (string)($post['content'] ?? $post['excerpt'] ?? '');
$singleBookPage = max(1, (int)($_GET['book_page'] ?? 1));
?>
<main class="container py-4 py-lg-5">
    <p class="mb-3"><a href="<?= e(base_url('/books')) ?>">← <?= e(ps_text('सभी पुस्तकें', 'All books')) ?></a></p>
    <div class="mx-auto" style="max-width: 1100px">
        <?php require __DIR__ . '/../partials/doha-book.php'; ?>
    </div>
</main>
