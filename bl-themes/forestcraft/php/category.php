<?php
$ds = chr(47);
$siteUrl = fc_esc($site->url());
$catKey  = isset($category) && is_object($category) ? (string)$category->key() : '';
$catName = isset($category) && is_object($category) ? fc_esc($category->name()) : 'Раздел';
$catDesc = isset($category) && is_object($category) ? fc_esc($category->description()) : '';
$isGrid  = in_array($catKey, array('catalog', 'promo'));
?>
<div class="fc-container">
  <nav class="fc-breadcrumbs" aria-label="Хлебные крошки">
    <a href="<?php echo $siteUrl; ?>">Главная</a>
    <span>/</span>
    <span><?php echo $catName; ?></span>
  </nav>

  <header style="margin-bottom:26px;">
    <h1 style="margin:0 0 8px;font-size:1.95rem;"><?php echo $catName; ?></h1>
    <?php if ($catDesc !== ''): ?>
      <p style="margin:0;color:var(--text-muted);max-width:760px;"><?php echo $catDesc; ?></p>
    <?php endif; ?>
  </header>

  <?php if (!empty($content)): ?>
    <div class="fc-grid-3">
      <?php foreach ($content as $p):
        $meta = fc_page_meta((string)$p->slug());
        $pType = isset($meta['fc_type']) ? $meta['fc_type'] : 'blog';
        if ($isGrid || $pType === 'product' || $pType === 'promo') {
            echo fc_render_product_card($p, $meta);
        } else {
            $cover = (string)$p->coverImage();
      ?>
        <article class="fc-card">
          <a href="<?php echo fc_esc($p->permalink()); ?>" class="fc-card-media">
            <?php if ($cover !== ''): ?>
              <img src="<?php echo fc_esc($cover); ?>" alt="<?php echo fc_esc($p->title()); ?>" width="400" height="300" loading="lazy">
            <?php else: ?>
              <div class="fc-card-placeholder">Заметка заготовителя</div>
            <?php endif; ?>
          </a>
          <div class="fc-card-body">
            <div class="fc-card-top">
              <span><?php echo fc_esc($p->date('d.m.Y')); ?></span>
              <span><?php echo fc_reading_time($p->content()); ?></span>
            </div>
            <h2 class="fc-card-title"><a href="<?php echo fc_esc($p->permalink()); ?>"><?php echo fc_esc($p->title()); ?></a></h2>
            <p style="color:var(--text-muted);font-size:.9rem;margin:6px 0 14px;"><?php echo fc_esc($p->description()); ?></p>
            <div class="fc-card-foot">
              <a href="<?php echo fc_esc($p->permalink()); ?>">Читать далее →</a>
            </div>
          </div>
        </article>
      <?php } endforeach; ?>
    </div>

    <?php if (Paginator::numberOfPages() > 1): ?>
      <nav class="fc-pagination" aria-label="Навигация по страницам">
        <?php if (Paginator::showPrev()): ?>
          <a href="<?php echo Paginator::previousPageUrl(); ?>" class="fc-btn fc-btn-outline">← Назад</a>
        <?php endif; ?>
        <?php if (Paginator::showNext()): ?>
          <a href="<?php echo Paginator::nextPageUrl(); ?>" class="fc-btn fc-btn-outline">Вперед →</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php else: ?>
    <div class="fc-feat-box">
      <p>В этом разделе пока нет опубликованных материалов.</p>
    </div>
  <?php endif; ?>
</div>