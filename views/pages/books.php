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
        <div class="row g-4">
            <?php foreach ($books as $book): ?>
                <div class="col-sm-6 col-lg-4">
                    <article class="h-100 rounded-3 border bg-white p-4 shadow-sm">
                        <h2 class="h4"><a href="<?= e(base_url('/blog/' . $book['slug'])) ?>"><?= e($book['title']) ?></a></h2>
                        <p class="text-muted mb-3"><?= e($book['author'] ?? 'डॉ. प्रदीप सारंग') ?></p>
                        <?php if (!empty($book['excerpt'])): ?><p><?= e(ps_excerpt($book['excerpt'], 180)) ?></p><?php endif; ?>
                        <a class="btn btn-success" href="<?= e(base_url('/blog/' . $book['slug'])) ?>"><?= e(ps_text('पुस्तक पढ़ें', 'Read book')) ?> →</a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
