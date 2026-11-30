<?php
$services=[
['DIGITAL',$t('توسعه دیجیتال','Digital development'),$t('وب‌سایت، اپلیکیشن و تجربه‌های دیجیتال؛ از ساختار و تجربه کاربری تا توسعه و اجرا.','Websites, apps and digital experiences, from product thinking and UX to development.'),['طراحی و توسعه وب‌سایت','طراحی و توسعه اپلیکیشن','طراحی UI/UX','طراحی محصول دیجیتال'],['Website design & development','App design & development','UI/UX design','Digital product design']],
['BRAND',$t('هویت برند و گرافیک','Brand identity & graphic design'),$t('ساخت زبان بصری منسجم برای برند؛ از ایده و لوگو تا ارتباطات و اقلام تبلیغاتی.','A coherent visual language for brands, from identity and logo to campaigns and collateral.'),['طراحی لوگو و هویت بصری','طراحی گرافیک تبلیغاتی','بنر و اقلام تبلیغاتی','محتوای بصری برند'],['Logo & visual identity','Advertising graphic design','Campaign banners & collateral','Brand visual content']],
['MOTION',$t('رسانه و موشن','Motion & media'),$t('روایت تصویری متحرک و محتوای ویدئویی برای انتقال روشن‌تر پیام و شخصیت برند.','Motion and video content that communicates a brand’s message and character.'),['موشن‌گرافیک و لوگوموشن','تولید و تدوین ویدئو','محتوای شبکه‌های اجتماعی','مدیریت محتوای اینستاگرام'],['Motion graphics & logo animation','Video production & editing','Social media content','Instagram content management']],
['SPACE',$t('سه‌بعدی، فضا و هوش مصنوعی','3D, spatial design & AI'),$t('تجسم فضا و ایده با طراحی سه‌بعدی، طراحی داخلی و ابزارهای خلاق هوش مصنوعی.','Visualising spaces and ideas through 3D, interior design and creative AI tools.'),['طراحی سه‌بعدی و رندرینگ','طراحی داخلی و تجسم فضا','تولید تصویر با هوش مصنوعی','تولید ویدئو و موسیقی با هوش مصنوعی'],['3D design & rendering','Interior design & spatial visualisation','AI image generation','AI video & music generation']]
];
?>
<section class="section services-section" id="services" aria-labelledby="services-title">
  <div class="container">
    <div class="section-heading">
      <div><p class="eyebrow"><span class="eyebrow-line"></span><?= $t('حوزه‌های تخصصی','CAPABILITIES') ?></p><h2 id="services-title"><?= $t('چهار تخصص،<br><span>یک نگاه یکپارچه.</span>','Four disciplines.<br><span>One connected vision.</span>') ?></h2></div>
      <p class="section-intro"><?= $t('نیاز هر پروژه متفاوت است. حوزه‌های تخصصی ما مستقل از هم و در عین حال هماهنگ‌اند؛ ترکیبی که متناسب با مسئله واقعی شما شکل می‌گیرد.','Every project has a different need. Our disciplines work independently or together, shaped around the challenge at hand.') ?></p>
    </div>
    <div class="service-list swiper js-service-swiper">
      <div class="swiper-wrapper">
        <?php foreach($services as $i=>$s): ?>
        <article class="service-item swiper-slide service-discipline-<?= $i+1 ?>">
          <div class="service-card-top"><span class="service-number"><?= sprintf('%02d',$i+1) ?></span><span class="service-code"><?= $s[0] ?></span></div>
          <div class="service-image service-art service-art-<?= $i+1 ?>" aria-hidden="true"><span><?= $s[0] ?></span><i></i><b></b></div>
          <div class="service-content"><h3><?= $s[1] ?></h3><p><?= $s[2] ?></p>
            <ul><?php foreach($s[$isEn?4:3] as $item): ?><li><?= $item ?></li><?php endforeach; ?></ul>
            <a class="service-card-link" href="<?= $pageUrl('services') ?>"><?= $t('جزئیات خدمات','Explore discipline') ?><span aria-hidden="true">↗</span></a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <div class="swiper-controls"><div class="swiper-pagination service-pagination"></div><div class="swiper-arrows"><button class="swiper-button-prev service-prev" type="button" aria-label="<?= $t('اسلاید قبلی','Previous slide') ?>"></button><button class="swiper-button-next service-next" type="button" aria-label="<?= $t('اسلاید بعدی','Next slide') ?>"></button></div></div>
    </div>
    <a class="section-more" href="<?= $pageUrl('services') ?>"><?= $t('مشاهده تمام خدمات','Explore all services') ?><span>↗</span></a>
  </div>
</section>