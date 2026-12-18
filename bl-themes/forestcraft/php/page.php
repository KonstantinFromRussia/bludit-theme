<?php
$ds = chr(47);
$siteUrl  = fc_esc($site->url());
$slug     = (string)$page->slug();
$title    = fc_esc($page->title());
$cover    = (string)$page->coverImage();
$catName  = (string)$page->category();
$catUrl   = (string)$page->categoryPermalink();
$meta     = fc_page_meta($slug);
$pType    = isset($meta['fc_type']) ? $meta['fc_type'] : 'blog';
$rawBody  = (string)$page->content();

$staticSlugs = array('about', 'delivery', 'contacts', 'offer', 'privacy');
$isStaticPage = ($pType === 'static') || in_array($slug, $staticSlugs) || (method_exists($page, 'isStatic') && $page->isStatic());

$plg = fc_theme_plugin();
$faqItems = function_exists('fc_parse_faq_lines') ? fc_parse_faq_lines($meta['fc_faq_raw'] ?? '') : array();
?>
<div class="fc-container">
  <nav class="fc-breadcrumbs" aria-label="Хлебные крошки">
    <a href="<?php echo $siteUrl; ?>">Главная</a>
    <?php if (!$isStaticPage && $catName !== '' && $catUrl !== ''): ?>
      <span>/</span>
      <a href="<?php echo fc_esc($catUrl); ?>"><?php echo fc_esc($catName); ?></a>
    <?php endif; ?>
    <span>/</span>
    <span><?php echo $title; ?></span>
  </nav>

  <?php if ($pType === 'product' || $pType === 'promo'):
    $price    = (int)($meta['fc_price'] ?? 0);
    $oldPrice = (int)($meta['fc_old_price'] ?? 0);
    $weight   = fc_esc($meta['fc_weight'] ?? '');
    $sku      = fc_esc($meta['fc_sku'] ?? '');
    $region   = fc_esc($meta['fc_region'] ?? '');
    $year     = fc_esc($meta['fc_year'] ?? '');
    $drying   = fc_esc($meta['fc_drying'] ?? '');
    $storage  = fc_esc($meta['fc_storage'] ?? '');
    $videoUrl = trim((string)($meta['fc_video_url'] ?? ''));
    $inStock  = !isset($meta['fc_stock']) || $meta['fc_stock'] !== 'OutOfStock';

    $tgUser   = ltrim(trim(fc_cfg('tg_username', '')), '@');
    $maxUrl   = trim(fc_cfg('max_url', ''));
    $reviews  = ($plg && function_exists('fc_get_product_reviews')) ? fc_get_product_reviews($plg, $slug) : array();
  ?>
    <article itemscope itemtype="https://schema.org/Product">
      <div class="fc-product-layout">
        <div class="fc-product-gallery">
          <?php if ($cover !== ''): ?>
            <img src="<?php echo fc_esc($cover); ?>" alt="<?php echo $title; ?>" width="640" height="480" fetchpriority="high">
          <?php else: ?>
            <div class="fc-card-placeholder">Фото дикороса</div>
          <?php endif; ?>
        </div>

        <div>
          <h1 style="margin:0 0 10px;font-size:1.95rem;"><?php echo $title; ?></h1>
          <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px;">
            <?php if ($price > 0): ?>
              <span style="font-size:1.65rem;font-weight:700;color:var(--gold);"><?php echo $price; ?> ₽</span>
              <?php if ($oldPrice > $price): ?>
                <span class="fc-old-price" style="font-size:1.1rem;"><?php echo $oldPrice; ?> ₽</span>
              <?php endif; ?>
            <?php endif; ?>
            <span class="fc-badge" style="position:static;"><?php echo $inStock ? 'В наличии' : 'Под заказ'; ?></span>
          </div>

          <div class="fc-product-actions">
            <?php if ($inStock && $price > 0): ?>
              <button type="button" class="fc-btn fc-btn-accent" data-fc-add data-slug="<?php echo fc_esc($slug); ?>" data-title="<?php echo $title; ?>" data-price="<?php echo $price; ?>" data-weight="<?php echo $weight; ?>">Добавить в корзину</button>
            <?php endif; ?>
            <?php if ($tgUser !== ''):
              $tgText = rawurlencode('Здравствуйте! Подскажите по товару: ' . $page->title());
            ?>
              <a href="<?php echo 'https:' . $ds . $ds . 't.me' . $ds . fc_esc($tgUser) . '?text=' . $tgText; ?>" target="_blank" rel="noopener nofollow" class="fc-btn fc-btn-outline">Спросить в Telegram</a>
            <?php endif; ?>
            <?php if ($maxUrl !== ''): ?>
              <a href="<?php echo fc_esc($maxUrl); ?>" target="_blank" rel="noopener nofollow" class="fc-btn fc-btn-outline">Написать в MAX</a>
            <?php endif; ?>
          </div>

          <table class="fc-specs-table">
            <tbody>
              <?php if ($sku !== ''): ?><tr><td>Артикул</td><td><?php echo $sku; ?></td></tr><?php endif; ?>
              <?php if ($weight !== ''): ?><tr><td>Фасовка / вес</td><td><?php echo $weight; ?></td></tr><?php endif; ?>
              <?php if ($region !== ''): ?><tr><td>Регион сбора</td><td><?php echo $region; ?></td></tr><?php endif; ?>
              <?php if ($year !== ''): ?><tr><td>Год урожая</td><td><?php echo $year; ?></td></tr><?php endif; ?>
              <?php if ($drying !== ''): ?><tr><td>Обработка / сушка</td><td><?php echo $drying; ?></td></tr><?php endif; ?>
              <?php if ($storage !== ''): ?><tr><td>Срок и условия хранения</td><td><?php echo $storage; ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="fc-section fc-article-wrap" style="max-width:100%;">
        <h2>Описание и особенности заготовки</h2>
        <div class="fc-content"><?php echo $rawBody; ?></div>

        <?php if ($videoUrl !== ''): ?>
          <div style="margin-top:24px;padding:16px;background:var(--bg-main);border:1px solid var(--border);border-radius:12px;">
            <strong>Видеообзор партии:</strong> <a href="<?php echo fc_esc($videoUrl); ?>" target="_blank" rel="noopener nofollow">Смотреть видеообзор →</a>
          </div>
        <?php endif; ?>
      </div>

      <?php if (count($faqItems) > 0): ?>
        <section class="fc-section">
          <h2 class="fc-section-title" style="margin-bottom:16px;">Вопросы и ответы о товаре</h2>
          <div class="fc-faq-list">
            <?php foreach ($faqItems as $fi): ?>
              <details class="fc-faq-item">
                <summary><?php echo fc_esc($fi['q']); ?></summary>
                <p><?php echo fc_esc($fi['a']); ?></p>
              </details>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <section class="fc-section">
        <h2 class="fc-section-title" style="margin-bottom:16px;">Отзывы покупателей (<?php echo count($reviews); ?>)</h2>
        <?php if (count($reviews) > 0): ?>
          <?php foreach ($reviews as $rev):
            $stars = str_repeat('★', max(1, min(5, (int)($rev['rating'] ?? 5))));
          ?>
            <div class="fc-review-card">
              <div class="fc-review-head">
                <strong><?php echo fc_esc($rev['author'] ?? 'Покупатель'); ?> <span style="color:var(--text-muted);font-weight:400;">(<?php echo fc_esc($rev['source'] ?? 'Сайт'); ?> • <?php echo fc_esc($rev['date'] ?? ''); ?>)</span></strong>
                <span class="fc-review-stars"><?php echo $stars; ?></span>
              </div>
              <p style="margin:0;color:var(--text-main);"><?php echo fc_esc($rev['text'] ?? ''); ?></p>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="fc-feat-box"><p>Отзывов на этот товар пока нет. Поделитесь впечатлениями после получения заказа в Telegram или MAX!</p></div>
        <?php endif; ?>
      </section>

      <?php
      $related = fc_get_pages_by_type('product', 4);
      $relFiltered = array();
      foreach ($related as $rp) {
          if ((string)$rp['page']->slug() !== $slug) {
              $relFiltered[] = $rp;
          }
          if (count($relFiltered) >= 3) {
              break;
          }
      }
      if (count($relFiltered) > 0):
      ?>
        <section class="fc-section">
          <h2 class="fc-section-title" style="margin-bottom:18px;">Другие дикоросы из нашей заготовки</h2>
          <div class="fc-grid-3">
            <?php foreach ($relFiltered as $rf) { echo fc_render_product_card($rf['page'], $rf['meta']); } ?>
          </div>
        </section>
      <?php endif; ?>
    </article>

  <?php else:
    $toc = (!$isStaticPage && $pType === 'blog') ? fc_build_toc($rawBody) : array();
    $wrapStyle = $isStaticPage ? 'max-width:100%;' : '';
  ?>
    <article class="fc-article-wrap" style="<?php echo $wrapStyle; ?>">
      <header style="margin-bottom:20px;">
        <h1 style="margin:0 0 10px;font-size:1.95rem;line-height:1.25;"><?php echo $title; ?></h1>
        <?php if (!$isStaticPage && $pType === 'blog'): ?>
          <div style="display:flex;gap:14px;font-size:.86rem;color:var(--text-muted);">
            <span>Опубликовано: <?php echo fc_esc($page->date('d.m.Y')); ?></span>
            <span>•</span>
            <span><?php echo fc_reading_time($rawBody); ?></span>
          </div>
        <?php endif; ?>
      </header>

      <?php if ($cover !== ''): ?>
        <div style="margin-bottom:22px;border-radius:12px;overflow:hidden;">
          <img src="<?php echo fc_esc($cover); ?>" alt="<?php echo $title; ?>" width="800" height="450" fetchpriority="high">
        </div>
      <?php endif; ?>

      <?php if (count($toc) >= 2): ?>
        <nav class="fc-toc" aria-label="Содержание статьи">
          <div class="fc-toc-title">Содержание статьи</div>
          <ul>
            <?php foreach ($toc as $tItem): ?>
              <li style="margin-left:<?php echo ($tItem['level'] === '3') ? '14px' : '0'; ?>;">
                <a href="#<?php echo fc_esc($tItem['id']); ?>"><?php echo fc_esc($tItem['title']); ?></a>
              </li>
            <?php endforeach; ?>
          </ul>
        </nav>
      <?php endif; ?>

      <div class="fc-content"><?php echo $rawBody; ?></div>

      <?php if (count($faqItems) > 0): ?>
        <div style="margin-top:28px;">
          <h3>Частые вопросы по теме</h3>
          <div class="fc-faq-list">
            <?php foreach ($faqItems as $fi): ?>
              <details class="fc-faq-item">
                <summary><?php echo fc_esc($fi['q']); ?></summary>
                <p><?php echo fc_esc($fi['a']); ?></p>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </article>

    <?php if (!$isStaticPage && $pType === 'blog'):
      $recProds = fc_get_pages_by_type('product', 3);
      if (count($recProds) > 0):
    ?>
      <section class="fc-section">
        <div class="fc-section-head">
          <h2 class="fc-section-title">Дикоросы из нашей витрины</h2>
          <a href="<?php echo rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'catalog'; ?>">Весь каталог →</a>
        </div>
        <div class="fc-grid-3">
          <?php foreach ($recProds as $rp) { echo fc_render_product_card($rp['page'], $rp['meta']); } ?>
        </div>
      </section>
    <?php endif; endif; ?>
  <?php endif; ?>
</div>