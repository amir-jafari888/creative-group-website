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
    </div>
</section>
