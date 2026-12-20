<?php
declare(strict_types=1);

/**
 * Checks every URL listed in sitemap.xml and exits nonzero for failed URLs.
 * Run from the project root: php scripts/check_sitemap_links.php
 */
$sitemap = __DIR__ . '/../sitemap.xml';
if (!is_file($sitemap)) {
    fwrite(STDERR, "Missing sitemap.xml\n");
    exit(2);
}

$xml = simplexml_load_file($sitemap);
if ($xml === false) {
    fwrite(STDERR, "Could not parse sitemap.xml\n");
    exit(2);
}

$failed = 0;
foreach ($xml->url as $entry) {
    $url = trim((string)$entry->loc);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        fwrite(STDERR, "Invalid sitemap URL: {$url}\n");
        $failed++;
        continue;
    }
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_NOBODY => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_USERAGENT => 'PradeepSarang-SitemapLinkMonitor/1.0',
        CURLOPT_RETURNTRANSFER => true,
    ]);
    curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    // Some servers reject HEAD; retry with a small GET before reporting failure.
    if ($status === 405 || $status === 501) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25, CURLOPT_USERAGENT => 'PradeepSarang-SitemapLinkMonitor/1.0', CURLOPT_RETURNTRANSFER => true, CURLOPT_RANGE => '0-0']);
        curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
    }
    if ($status < 200 || $status >= 400) {
        fwrite(STDOUT, "FAIL {$status} {$url}" . ($error !== '' ? " ({$error})" : '') . "\n");
        $failed++;
    } else {
        fwrite(STDOUT, "OK   {$status} {$url}\n");
    }
}

fwrite(STDOUT, "Checked " . count($xml->url) . " sitemap URLs; {$failed} failed.\n");
exit($failed === 0 ? 0 : 1);
