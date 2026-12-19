<?php
declare(strict_types=1);

$leftCampaigns = ['website' => 'Website Development', 'school' => 'School Management', 'ecommerce' => 'E-commerce'];
$rightCampaigns = ['mobile-app' => 'Mobile App Development', 'news-media' => 'News and Media', 'marketing' => 'Digital Marketing'];
$leftCampaign = array_rand($leftCampaigns);
$rightCampaign = array_rand($rightCampaigns);
$adCampaigns = $leftCampaigns + $rightCampaigns;
$renderCampaign = static function (string $campaign, bool $inline = false) use ($ampLayout, $adCampaigns): void {
    $sizes = $inline
        ? ['728x90' => '(min-width: 760px)', '300x250' => '(width < 760px)']
        : [
            '160x600' => '(min-width: 1500px)',
            '120x600' => '(1280px <= width < 1500px)',
            '728x90' => '(760px <= width < 1280px)',
            '320x100' => '(width < 760px)',
        ];
    $alt = 'VR Digital Solutions — ' . $adCampaigns[$campaign];
    $imageBase = asset('images/vr-campaigns/vr-' . $campaign . '-');
    ?>
    <aside class="campaign-slot<?= $inline ? ' campaign-inline' : '' ?>" aria-label="<?= e(ps_text('विज्ञापन', 'Advertisement')) ?>">
        <span><?= e(ps_text('विज्ञापन', 'Advertisement')) ?></span>
        <a href="https://vrdigitalsolutions.in/" target="_blank" rel="sponsored noopener noreferrer">
            <?php if ($ampLayout): ?>
                <?php foreach ($sizes as $size => $media):
                    [$width, $height] = explode('x', $size);
                ?>
                    <amp-img media="<?= e($media) ?>" layout="responsive" width="<?= $width ?>" height="<?= $height ?>" src="<?= e($imageBase . $size . '.png') ?>" alt="<?= e($alt) ?>"></amp-img>
                <?php endforeach; ?>
            <?php else: ?>
                <picture>
                    <?php foreach ($sizes as $size => $media): ?>
                        <?php if ($size === array_key_last($sizes)): ?>
                            <img src="<?= e($imageBase . $size . '.png') ?>" alt="<?= e($alt) ?>" decoding="async">
                        <?php else: ?>
                            <source media="<?= e($media) ?>" srcset="<?= e($imageBase . $size . '.png') ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </picture>
            <?php endif; ?>
        </a>
    </aside>
    <?php
};
?>
<div class="public-content<?= $ampLayout ? ' public-content-amp' : '' ?>">
    <?php $renderCampaign($leftCampaign); ?>
    <main id="main" class="<?= $ampLayout ? 'amp-container' : ($isFullPage ? 'w-full bg-cream-canvas min-h-screen' : '') ?>">
        <?php
        $articleCampaigns = $adCampaigns;
        unset($articleCampaigns[$leftCampaign], $articleCampaigns[$rightCampaign]);
        require $viewFile;
        ?>
        <?php if ($ampLayout): ?>
            <a href="<?= e($canonicalUrl) ?>" class="amp-canonical-link">
                🌐 View Full Interactive Version on Official Site ↗
            </a>
        <?php endif; ?>
    </main>
    <?php $renderCampaign($rightCampaign); ?>
</div>
