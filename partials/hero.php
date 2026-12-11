<?php
$heroImageBase = 'https://images.unsplash.com/photo-1767901264988-3a054665631b';
$heroImage = static fn (int $width): string => $heroImageBase . '?fit=crop&crop=entropy&w=' . $width . '&q=82&fm=webp';
?>
<section class="hero-section" id="top" aria-labelledby="hero-title">
    <div class="hero-atmosphere" aria-hidden="true"></div>
    <div class="container hero-layout">
        <div class="hero-copy">
            <p class="eyebrow">
                <span class="eyebrow-line" aria-hidden="true"></span>
                <?= $t('استودیو خلاق فناوری','CREATIVE TECHNOLOGY STUDIO') ?>
            </p>

            <h1 id="hero-title">
                <?= $t('ایده‌ها را به','We turn ideas into') ?>
                <span><?= $t('تجربه‌هایی ماندگار','meaningful experiences') ?></span>
                <?= $t('تبدیل می‌کنیم.','.') ?>
            </h1>

            <p class="hero-description">
                <?= $t(
                    'از استراتژی و هویت برند تا طراحی و توسعه محصولات دیجیتال، خلاقیت و فناوری را در یک مسیر منسجم کنار هم قرار می‌دهیم.',
                    'From strategy and brand identity to digital product design and development, we bring creative thinking and technology together in one coherent process.'
                ) ?>
            </p>

            <div class="hero-actions">
                <a class="button button-primary" href="<?= $pageUrl('request-project') ?>">
                    <?= $t('شروع یک پروژه','Start a project') ?>
                    <span class="icon-arrow" aria-hidden="true">↗</span>
                </a>
                <a class="button button-ghost" href="<?= $pageUrl('portfolio') ?>">
                    <?= $t('مشاهده نمونه‌کارها','Explore our work') ?>
                    <span class="icon-arrow" aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="hero-proof" aria-label="<?= $t('حوزه‌های فعالیت','Our disciplines') ?>">
                <span><?= $t('طراحی تجربه','Experience design') ?></span>
                <span><?= $t('توسعه دیجیتال','Digital development') ?></span>
                <span><?= $t('هویت بصری','Brand identity') ?></span>
            </div>
        </div>

        <div class="hero-visual" aria-label="<?= $t('نمایی از فضای خلاقانه و فناوری','Creative technology visual') ?>">
            <div class="hero-visual-frame">
                <picture class="hero-image">
                    <source
                        type="image/webp"
                        srcset="<?= htmlspecialchars($heroImage(900), ENT_QUOTES, 'UTF-8') ?> 900w,
                                <?= htmlspecialchars($heroImage(1400), ENT_QUOTES, 'UTF-8') ?> 1400w,
                                <?= htmlspecialchars($heroImage(1900), ENT_QUOTES, 'UTF-8') ?> 1900w"
                        sizes="(max-width: 600px) 100vw, (max-width: 1009px) 48vw, 42vw">
                    <img
                        src="<?= htmlspecialchars($heroImage(1400), ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        width="1400"
                        height="1600"
                        fetchpriority="high"
                        decoding="async">
                </picture>
                <div class="hero-visual-shade" aria-hidden="true"></div>
                <div class="hero-visual-grid" aria-hidden="true"></div>
                <div class="hero-visual-label">
                    <span class="hero-visual-dot" aria-hidden="true"></span>
                    <span><?= $t('خلاقیت در کنار فناوری','CREATIVITY MEETS TECHNOLOGY') ?></span>
                </div>
                <div class="hero-visual-index" aria-hidden="true">CTG<span> / 01</span></div>
            </div>
            <div class="hero-orbit hero-orbit-one" aria-hidden="true"></div>
            <div class="hero-orbit hero-orbit-two" aria-hidden="true"></div>
        </div>

        <div class="hero-bottom">
            <span class="hero-bottom-note"><?= $t('از فکر اولیه تا اجرای دقیق','FROM FIRST THOUGHT TO FINAL DELIVERY') ?></span>
            <a class="hero-scroll" href="#services">
                <?= $t('کشف خدمات','DISCOVER OUR SERVICES') ?>
                <span aria-hidden="true">↓</span>
            </a>
        </div>
    </div>
</section>
