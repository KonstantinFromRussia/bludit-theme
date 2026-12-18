<?php
$ds = chr(47);
$siteUrl = fc_esc($site->url());
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$found = array();

if ($q !== '') {
    global $pages;
    $list = $pages->getList(1, -1, true, true, true, false, false);
    $needle = mb_strtolower($q, 'UTF-8');
    if (is_array($list)) {
        foreach ($list as $key) {
            $p = buildPage($key);
            if (!$p || !is_object($p)) {
                continue;
            }
            $hay = mb_strtolower($p->title() . ' ' . $p->description() . ' ' . strip_tags($p->content()), 'UTF-8');
            if (mb_strpos($hay, $needle, 0, 'UTF-8') !== false) {
                $found[] = array('page' => $p, 'meta' => fc_page_meta($key));
            }
        }
    }
}
?>
<div class="fc-container">
  <nav class="fc-breadcrumbs" aria-label="Хлебные крошки">
    <a href="<?php echo $siteUrl; ?>">Главная</a>
    <span>/</span>
    <span>Поиск по сайту</span>
  </nav>

  <h1 style="margin:0 0 18px;font-size:1.85rem;">Поиск по витрине и блогу</h1>

  <form class="fc-search-form" action="<?php echo rtrim($siteUrl, $ds) . $ds . 'search' . $ds; ?>" method="get" style="max-width:480px;margin-bottom:26px;">
    <input type="search" name="q" value="<?php echo fc_esc($q); ?>" placeholder="Введите название гриба, ягоды или вопрос..." style="width:100%;padding:11px 14px;" required>
    <button type="submit" style="padding:0 16px;">Найти</button>
  </form>

  <?php if ($q !== ''): ?>
    <p style="color:var(--text-muted);margin-bottom:20px;">По запросу <strong>«<?php echo fc_esc($q); ?>»</strong> найдено материалов: <?php echo count($found); ?></p>
    <?php if (count($found) > 0): ?>
      <div class="fc-grid-3">
        <?php foreach ($found as $item):
          $p = $item['page'];
          $m = $item['meta'];
          if ((isset($m['fc_type']) && ($m['fc_type'] === 'product' || $m['fc_type'] === 'promo'))) {
              echo fc_render_product_card($p, $m);
          } else {
        ?>
          <article class="fc-card">
            <div class="fc-card-body">
              <h2 class="fc-card-title"><a href="<?php echo fc_esc($p->permalink()); ?>"><?php echo fc_esc($p->title()); ?></a></h2>
              <p style="color:var(--text-muted);font-size:.9rem;"><?php echo fc_esc($p->description()); ?></p>
              <div class="fc-card-foot"><a href="<?php echo fc_esc($p->permalink()); ?>">Открыть страницу →</a></div>
            </div>
          </article>
        <?php } endforeach; ?>
      </div>
    <?php else: ?>
      <div class="fc-feat-box">
        <p>Ничего не найдено. Попробуйте изменить запрос или загляните в <a href="<?php echo rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'catalog'; ?>">каталог дикоросов</a>.</p>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>