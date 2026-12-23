<?php
declare(strict_types=1);
$books = $books ?? [];
?>
<main class="container py-5">
    <header class="mb-4">
        <h1><?= e(ps_text('अवधी पुस्तकें', 'Awadhi Books')) ?></h1>
        <p><?= e(ps_text('पुस्तक पढ़ने के लिए चुनें।', 'Choose a book to read.')) ?></p>
    </header>
    <?php if (!$books): ?>
        <p><?= e(ps_text('अभी कोई पुस्तक उपलब्ध नहीं है।', 'No books are available yet.')) ?></p>
    <?php else: ?>
        <div class="books-grid">
            <?php foreach ($books as $book): ?>
                <?php
                    $bookImage = trim((string)(($book['featured_image'] ?? '') ?: ($book['banner_image'] ?? '')));
                    $bookUrl = base_url('/blog/' . ($book['slug'] ?? ''));
                ?>
                <div class="col">
                    <article class="h-100 overflow-hidden rounded-3 border bg-white shadow-sm">
                        <?php if ($bookImage !== ''): ?>
                            <a href="<?= e($bookUrl) ?>" class="d-flex align-items-center justify-content-center bg-light p-3" style="height: 260px" aria-label="<?= e($book['title']) ?>">
                                <img src="<?= e(ps_resolve_img($bookImage)) ?>" alt="<?= e($book['title']) ?>" class="mw-100 h-100 object-fit-contain" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="p-4">
                            <h2 class="h4"><a href="<?= e($bookUrl) ?>" class="text-decoration-none"><?= e($book['title']) ?></a></h2>
                            <p class="text-muted mb-3"><?= e($book['author'] ?? 'डॉ. प्रदीप सारंग') ?></p>
                            <?php if (!empty($book['excerpt'])): ?><p><?= e(ps_excerpt($book['excerpt'], 180)) ?></p><?php endif; ?>
                            <a class="btn btn-success" href="<?= e($bookUrl) ?>"><?= e(ps_text('पुस्तक पढ़ें', 'Read book')) ?> →</a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<style>
    .books-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; }
    @media (max-width: 640px) { .books-grid { grid-template-columns: 1fr; } }
</style>
