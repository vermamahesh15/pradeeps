<?php
declare(strict_types=1);

// Preserve supplied introductory page breaks. The explicit Main Content marker
// starts the original doha-only layout on a fresh page.
$plainContent = preg_replace('~</?(?:p|div|li|h[1-6]|blockquote)\b[^>]*>~i', "\n", $bookContent);
$plainContent = preg_replace('~<br\b[^>]*>~i', "\n", $plainContent);
$plainContent = str_replace(["\r\n", "\r", "\u{00a0}"], ["\n", "\n", ' '], html_entity_decode(strip_tags($plainContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$pageMarker = '/^\h*=+\h*पृष्ठ\h*([0-9०-९]+)\h*=+\h*$/mu';
$introPages = [];
$mainContent = $bookContent;
$mainMarker = '/^\h*=+\h*Main\h+Content\h*=+\h*$/mi';
$mainMarkerFound = preg_match($mainMarker, $plainContent, $mainMatch, PREG_OFFSET_CAPTURE) === 1;
if ($mainMarkerFound) {
    $mainOffset = $mainMatch[0][1];
    $introText = trim(substr($plainContent, 0, $mainOffset));
    $mainContent = trim(substr($plainContent, $mainOffset + strlen($mainMatch[0][0])));
    if (preg_match($pageMarker, $introText)) {
        $pageParts = preg_split($pageMarker, $introText, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (trim($pageParts[0]) !== '') $introPages[] = ['number' => null, 'text' => trim($pageParts[0])];
        for ($i = 1; $i < count($pageParts); $i += 2) {
            $pageText = trim($pageParts[$i + 1] ?? '');
            if ($pageText !== '') $introPages[] = ['number' => $pageParts[$i], 'text' => $pageText];
        }
    } elseif ($introText !== '') {
        $introPages[] = ['number' => null, 'text' => $introText];
    }
}

// Keep editor paragraphs and line breaks until the printed verse markers are grouped.
$verseText = $mainMarkerFound ? $mainContent : preg_replace('~</?(?:p|div|li|h[1-6]|blockquote)\b[^>]*>~i', "\n\n", $bookContent);
$verseText = preg_replace('~<br\b[^>]*>~i', "\n", $verseText);
$verseText = str_replace(["\r\n", "\r", "\u{00a0}"], ["\n", "\n", ' '], html_entity_decode(strip_tags($verseText), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$numerals = ['०','१','२','३','४','५','६','७','८','९'];
$verses = [];
$marker = '/^\h*\(([0-9०-९]+)\)\h*/mu';
if (preg_match($marker, $verseText)) {
    $parts = preg_split($marker, $verseText, -1, PREG_SPLIT_DELIM_CAPTURE);
    // Retain any introductory text preceding the first numbered verse.
    if (trim($parts[0]) !== '') {
        $verses[] = ['number' => null, 'text' => trim($parts[0])];
    }
    for ($i = 1; $i < count($parts); $i += 2) {
        $lines = trim($parts[$i + 1]);
        if ($lines === '') continue;
        $lines = preg_replace('/\h*\n(?:\h*\n)*\h*/u', "\n", $lines);
        // In the manuscript a danda and a wide space separate two printed lines.
        $lines = preg_replace('/([।॥])\h{2,}(?=\S)/u', "$1\n", $lines);
        $verses[] = ['number' => $parts[$i], 'text' => $lines];
    }
} else {
    foreach (preg_split('/\n(?:[^\S\n]*\n)+/u', trim($verseText), -1, PREG_SPLIT_NO_EMPTY) as $index => $text) {
        $verses[] = ['number' => strtr((string)($index + 1), $numerals), 'text' => trim($text)];
    }
}
$leaves = array_chunk($verses, 2) ?: [[]];
$bookPages = [];
foreach ($introPages as $page) $bookPages[] = ['type' => 'intro', 'page' => $page];
foreach ($leaves as $leaf) $bookPages[] = ['type' => 'doha', 'page' => $leaf];
$pageCount = count($bookPages);
if (isset($singleBookPage)) {
    $singleBookPage = min(max(1, $singleBookPage), max(1, $pageCount));
    $selectedBookPage = $singleBookPage - 1;
    $bookPages = array_slice($bookPages, $selectedBookPage, 1);
} else {
    $selectedBookPage = null;
}
?>
<article class="doha-book<?= isset($singleBookPage) ? ' doha-book-single' : '' ?>" lang="awa">
    <header class="doha-heading">
        <h1><?= e($bookTitle) ?></h1>
        <p><?= e($bookAuthor) ?></p>
    </header>
    <div class="doha-leaves">
        <?php foreach ($bookPages as $pageIndex => $bookPage): ?>
            <section class="doha-leaf">
                <div class="doha-running-title"><?= e($bookTitle) ?></div>
                <?php if ($bookPage['type'] === 'intro'): ?>
                    <div class="doha-frame prose-book font-headline-sm doha-page-copy"><?= nl2br(e($bookPage['page']['text']), false) ?></div>
                    <div class="doha-folio"><?= e($bookPage['page']['number'] ?? strtr((string)(($selectedBookPage ?? $pageIndex) + 1), $numerals)) ?></div>
                <?php else: ?>
                <div class="doha-frame prose-book font-headline-sm">
                    <?php foreach ($bookPage['page'] as $verse): ?>
                        <div class="doha-stanza">
                            <?php if ($verse['number'] !== null): ?>
                                <span class="doha-number">(<?= e($verse['number']) ?>)</span>
                            <?php endif; ?>
                            <p><?= e($verse['text']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="doha-folio"><?= strtr((string)(($selectedBookPage ?? $pageIndex) + 1), $numerals) ?></div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <?php if (isset($singleBookPage) && $pageCount > 1): ?>
        <nav class="doha-page-links" aria-label="पुस्तक के पृष्ठ">
            <?php if ($singleBookPage > 1): ?><a href="?book_page=<?= $singleBookPage - 1 ?>">← पिछला पृष्ठ</a><?php endif; ?>
            <span><?= strtr("$singleBookPage / $pageCount", $numerals) ?></span>
            <?php if ($singleBookPage < $pageCount): ?><a href="?book_page=<?= $singleBookPage + 1 ?>">अगला पृष्ठ →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</article>
