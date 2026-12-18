<?php
$ds = chr(47);
$siteTitle  = fc_esc($site->title());
$siteSlogan = fc_esc($site->slogan());
$siteUrl    = fc_esc($site->url());

$pubEmail   = fc_cfg('public_email', 'info@zdravproduct.ru');
$pubPhone   = fc_cfg('public_phone', '+7 (900) 000-00-00');
$cleanPhone = fc_clean_phone($pubPhone);
$maxUrl     = trim(fc_cfg('max_url', ''));
$tgUser     = ltrim(trim(fc_cfg('tg_username', '')), '@');
$hoursMain  = fc_cfg('work_hours_main', 'Пн–Пт: 10:00 – 20:00');
$hoursSub   = fc_cfg('work_hours_sub', 'Сб–Вс: по договоренности');
$where      = isset($WHERE_AM_I) ? (string)$WHERE_AM_I : 'home';
$curUri     = (isset($url) && is_object($url) && method_exists($url, 'uri')) ? (string)$url->uri() : $ds;
$canonUrl   = ($curUri === $ds) ? $site->url() : rtrim((string)$site->url(), $ds) . $curUri;
?>
<!DOCTYPE html>
<html lang="<?php echo Theme::lang(); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php echo Theme::metaTags('title'); ?>
<?php echo Theme::metaTags('description'); ?>
<link rel="canonical" href="<?php echo fc_esc($canonUrl); ?>">
<?php echo Theme::css('css' . $ds . 'style.css?v=1.0.7'); ?>
<?php Theme::plugins('siteHead'); ?>
</head>
<body>
<?php Theme::plugins('siteBodyBegin'); ?>

<header class="fc-header">
  <div class="fc-container fc-header-top">
    <?php
    $siteLogoUrl = (method_exists($site, 'logo') && (string)$site->logo() !== '') ? (string)$site->logo() : '';
    $hasLogo     = ($siteLogoUrl !== '');
    $brandClass  = $hasLogo ? 'fc-brand fc-brand-wide' : 'fc-brand';
    ?>
    <a href="<?php echo $siteUrl; ?>" class="<?php echo $brandClass; ?>" aria-label="<?php echo $siteTitle; ?>">
      <?php if ($hasLogo): ?>
        <img src="<?php echo fc_esc($siteLogoUrl); ?>" alt="<?php echo $siteTitle; ?>" class="fc-brand-logo-wide" fetchpriority="high">
      <?php else: ?>
        <span class="fc-brand-mark" aria-hidden="true">🌲</span>
        <span class="fc-brand-text">
          <strong class="fc-brand-name"><?php echo $siteTitle; ?></strong>
          <span class="fc-brand-sub"><?php echo $siteSlogan !== '' ? $siteSlogan : 'Семейная заготовка дикоросов • СПб'; ?></span>
        </span>
      <?php endif; ?>
    </a>

    <div class="fc-header-contacts">
      <div class="fc-contact-col">
        <?php if ($pubEmail !== ''): ?>
          <a href="mailto:<?php echo fc_esc($pubEmail); ?>" class="fc-header-email"><?php echo fc_esc($pubEmail); ?></a>
        <?php endif; ?>
        <?php if ($pubPhone !== ''): ?>
          <a href="tel:<?php echo fc_esc($cleanPhone); ?>" class="fc-header-phone"><?php echo fc_esc($pubPhone); ?></a>
          <button type="button" class="fc-callback-link" data-fc-open-call>Заказать звонок</button>
        <?php endif; ?>
      </div>

      <?php if ($maxUrl !== '' || $tgUser !== ''): ?>
      <div class="fc-header-messengers" aria-label="Мессенджеры для быстрой связи">
        <?php if ($maxUrl !== ''): ?>
          <a href="<?php echo fc_esc($maxUrl); ?>" target="_blank" rel="noopener nofollow" class="fc-msg-circle fc-msg-max" title="Написать в MAX" aria-label="Мессенджер MAX">
            <?php echo fc_svg_max(); ?>
          </a>
        <?php endif; ?>
        <?php if ($tgUser !== ''): ?>
          <a href="<?php echo 'https:' . $ds . $ds . 't.me' . $ds . fc_esc($tgUser); ?>" target="_blank" rel="noopener nofollow" class="fc-msg-circle fc-msg-tg" title="Написать в Telegram" aria-label="Telegram">
            <?php echo fc_svg_telegram(); ?>
          </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="fc-work-hours">
        <span class="fc-wh-label">График работы:</span>
        <span class="fc-wh-main"><?php echo fc_esc($hoursMain); ?></span>
        <span class="fc-wh-sub"><?php echo fc_esc($hoursSub); ?></span>
      </div>

      <button type="button" class="fc-cart-trigger" data-fc-open-cart aria-label="Открыть корзину">
        <?php echo fc_svg_cart(); ?>
        <span class="fc-cart-label">Корзина</span>
        <span class="fc-cart-badge" data-fc-cart-count>0</span>
      </button>

      <button type="button" class="fc-burger" id="fc-burger-btn" aria-label="Открыть меню" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>

  <div class="fc-nav-bar" id="fc-nav-bar">
    <div class="fc-container fc-nav-inner">
      <nav class="fc-nav" aria-label="Основная навигация">
        <a href="<?php echo $siteUrl; ?>" class="fc-nav-link<?php echo ($where === 'home') ? ' is-active' : ''; ?>">Главная</a>
        <?php
        global $categories;
        $orderedCats = array('catalog', 'promo', 'blog');
        $renderedCats = array();
        if (isset($categories) && is_object($categories) && isset($categories->db) && is_array($categories->db)) {
            foreach ($orderedCats as $ck) {
                if (isset($categories->db[$ck])) {
                    $catObj = new Category($ck);
                    $activeCls = (isset($category) && is_object($category) && method_exists($category, 'key') && $category->key() === $ck) ? ' is-active' : '';
                    echo '<a href="' . fc_esc($catObj->permalink()) . '" class="fc-nav-link' . $activeCls . '">' . fc_esc($catObj->name()) . '</a>';
                    $renderedCats[$ck] = true;
                }
            }
            foreach ($categories->db as $ck => $catData) {
                if (isset($renderedCats[$ck])) {
                    continue;
                }
                $catObj = new Category($ck);
                $numPages = method_exists($catObj, 'numberOfPages') ? (int)$catObj->numberOfPages() : 0;
                if ($numPages > 0) {
                    $activeCls = (isset($category) && is_object($category) && method_exists($category, 'key') && $category->key() === $ck) ? ' is-active' : '';
                    echo '<a href="' . fc_esc($catObj->permalink()) . '" class="fc-nav-link' . $activeCls . '">' . fc_esc($catObj->name()) . '</a>';
                }
            }
        }

        $statics = (isset($staticContent) && is_array($staticContent)) ? $staticContent : buildStaticPages();
        $orderedStatics = array(
            'about'    => 'О нас',
            'delivery' => 'Доставка и оплата',
            'contacts' => 'Контакты'
        );
        $staticBySlug = array();
        if (is_array($statics)) {
            foreach ($statics as $sPage) {
                if (is_object($sPage)) {
                    $staticBySlug[(string)$sPage->slug()] = $sPage;
                }
            }
        }
        foreach ($orderedStatics as $sSlug => $shortLabel) {
            if (isset($staticBySlug[$sSlug])) {
                $sPage = $staticBySlug[$sSlug];
                $activeCls = (isset($page) && is_object($page) && method_exists($page, 'slug') && $page->slug() === $sSlug) ? ' is-active' : '';
                echo '<a href="' . fc_esc($sPage->permalink()) . '" class="fc-nav-link' . $activeCls . '">' . fc_esc($shortLabel) . '</a>';
            }
        }
        ?>
      </nav>

      <form class="fc-search-form" action="<?php echo rtrim($siteUrl, $ds) . $ds . 'search' . $ds; ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Поиск грибов и ягод..." aria-label="Поиск по сайту" required>
        <button type="submit" aria-label="Найти">🔍</button>
      </form>
    </div>
  </div>
</header>

<main id="main-content" class="fc-main">
