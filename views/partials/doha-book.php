<?php
declare(strict_types=1);

// Preserve supplied introductory page breaks and rich text. The Main Content
// marker hands off to the original plain text doha renderer on a fresh page.
$pageMarker = '~(?:<p\b[^>]*>\s*)?=+\s*पृष्ठ\s*([0-9०-९]+)\s*=+\s*(?:</p>)?~u';
$mainMarker = '~(?:<p\b[^>]*>\s*)?=+\s*Main\s+Content\s*=+\s*(?:</p>)?~i';
$introPages = [];
$mainContent = $bookContent;
$mainMarkerFound = preg_match($mainMarker, $bookContent, $mainMatch, PREG_OFFSET_CAPTURE) === 1;
if ($mainMarkerFound) {
    $mainOffset = $mainMatch[0][1];
    $introText = trim(substr($bookContent, 0, $mainOffset));
    $mainContent = trim(substr($bookContent, $mainOffset + strlen($mainMatch[0][0])));
    if (preg_match_all($pageMarker, $introText, $pageMatches, PREG_OFFSET_CAPTURE)) {
        $firstPageOffset = $pageMatches[0][0][1];
        if (trim(substr($introText, 0, $firstPageOffset)) !== '') {
            $introPages[] = ['number' => null, 'html' => trim(substr($introText, 0, $firstPageOffset))];
        }
        foreach ($pageMatches[0] as $index => [$matchedMarker, $markerOffset]) {
            $pageStart = $markerOffset + strlen($matchedMarker);
            $pageEnd = $pageMatches[0][$index + 1][1] ?? strlen($introText);
            $pageHtml = trim(substr($introText, $pageStart, $pageEnd - $pageStart));
            if ($pageHtml !== '') $introPages[] = ['number' => $pageMatches[1][$index][0], 'html' => $pageHtml];
        }
    } elseif ($introText !== '') {
        $introPages[] = ['number' => null, 'html' => $introText];
    }
}

// Keep only editorial formatting needed for the book pages; discard scripts,
// event handlers, links, and arbitrary CSS from the stored rich text.
$formatIntroHtml = static function (string $html): string {
    $html = strip_tags($html, '<p><div><br><strong><b><em><i><u><span><h1><h2><h3><h4><h5><h6><blockquote><ul><ol><li>');
    return preg_replace_callback('~<([a-z][a-z0-9]*)(\s[^>]*)?>~i', static function (array $tagMatch): string {
        $tag = strtolower($tagMatch[1]);
        $attributes = $tagMatch[2] ?? '';
        $styles = [];
        if (preg_match('~\bstyle\s*=\s*(["\'])(.*?)\1~is', $attributes, $styleMatch)) {
            foreach (explode(';', $styleMatch[2]) as $declaration) {
                if (!str_contains($declaration, ':')) continue;
                [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                $property = strtolower($property);
                $value = strtolower($value);
                if ($property === 'text-align' && in_array($value, ['left', 'right', 'center', 'justify', 'start', 'end'], true)) {
                    $styles[] = 'text-align:' . $value;
                } elseif ($property === 'font-weight' && in_array($value, ['normal', 'bold', '600', '700', '800', '900'], true)) {
                    $styles[] = 'font-weight:' . $value;
                } elseif ($property === 'font-style' && in_array($value, ['normal', 'italic'], true)) {
                    $styles[] = 'font-style:' . $value;
                } elseif ($property === 'text-decoration' && in_array($value, ['none', 'underline', 'line-through'], true)) {
                    $styles[] = 'text-decoration:' . $value;
                }
            }
        }
        if (preg_match('~\balign\s*=\s*(["\']?)(left|right|center|justify)\1~i', $attributes, $alignMatch)) {
            $styles[] = 'text-align:' . strtolower($alignMatch[2]);
        }
        $styleAttribute = $styles ? ' style="' . e(implode(';', array_unique($styles))) . '"' : '';
        return '<' . $tag . $styleAttribute . '>';
    }, $html) ?? '';
};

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
                    <div class="doha-frame prose-book font-headline-sm doha-page-copy"><?= $formatIntroHtml($bookPage['page']['html']) ?></div>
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
