<?php
declare(strict_types=1);

// Summernote uses paragraphs for verses and <br> for lines within a verse.
$verseText = preg_replace('~</?(?:p|div|li|h[1-6]|blockquote)\b[^>]*>~i', "\n\n", $bookContent);
$verseText = preg_replace('~<br\b[^>]*>~i', "\n", $verseText);
$verseText = str_replace(["\r\n", "\r", "\u{00a0}"], ["\n", "\n", ' '], html_entity_decode(strip_tags($verseText), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$verses = preg_split('/\n(?:[^\S\n]*\n)+/u', trim($verseText), -1, PREG_SPLIT_NO_EMPTY);
$leaves = array_chunk($verses, 2, true) ?: [[]];
$numerals = ['०','१','२','३','४','५','६','७','८','९'];
?>
<article class="doha-book" lang="awa">
    <header class="doha-heading">
        <h1><?= e($bookTitle) ?></h1>
        <p><?= e($bookAuthor) ?></p>
    </header>
    <div class="doha-leaves">
        <?php foreach ($leaves as $pageIndex => $leaf): ?>
            <section class="doha-leaf">
                <div class="doha-running-title"><?= e($bookTitle) ?></div>
                <div class="doha-frame prose-book font-headline-sm">
                    <?php foreach ($leaf as $verseIndex => $verse): ?>
                        <div class="doha-stanza">
                            <span class="doha-number">(<?= strtr((string)($verseIndex + 1), $numerals) ?>)</span>
                            <p><?= e(trim($verse)) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="doha-folio"><?= strtr((string)($pageIndex + 1), $numerals) ?></div>
            </section>
        <?php endforeach; ?>
    </div>
</article>
