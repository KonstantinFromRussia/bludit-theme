<?php
$ds = chr(47);
$siteUrl = fc_esc($site->url());
$catCatalogUrl = rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'catalog';
$catBlogUrl    = rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'blog';
$popular = fc_get_pages_by_type('product', 3);
?>
<div class="fc-container">
  <div class="fc-hero" style="grid-template-columns:1fr;text-align:center;padding:44px 24px;">
    <div>
      <span class="fc-hero-kicker">Ошибка 404</span>
      <h1>Похоже, эта лесная тропинка заросла</h1>
      <p class="fc-hero-lead" style="max-width:620px;margin:0 auto 24px;">Запрошенная страница не найдена или была перемещена. Вернитесь на главную или выберите свежие дикоросы в нашей витрине.</p>
      <div class="fc-hero-actions" style="justify-content:center;">
        <a href="<?php echo $siteUrl; ?>" class="fc-btn fc-btn-accent">На главную</a>
        <a href="<?php echo $catCatalogUrl; ?>" class="fc-btn fc-btn-outline">Витрина дикоросов</a>
        <a href="<?php echo $catBlogUrl; ?>" class="fc-btn fc-btn-outline">Блог заготовителя</a>
      </div>
    </div>
  </div>

  <?php if (count($popular) > 0): ?>
    <section class="fc-section">
      <h2 class="fc-section-title" style="margin-bottom:18px;">Популярные дикоросы</h2>
      <div class="fc-grid-3">
        <?php foreach ($popular as $pop) { echo fc_render_product_card($pop['page'], $pop['meta']); } ?>
      </div>
    </section>
  <?php endif; ?>
</div>