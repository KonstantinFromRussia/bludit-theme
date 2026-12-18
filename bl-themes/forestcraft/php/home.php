<?php
$ds = chr(47);
$siteUrl = fc_esc($site->url());
$products = fc_get_pages_by_type('product', 6);
$posts    = fc_get_pages_by_type('blog', 3);

$catCatalogUrl = rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'catalog';
$catBlogUrl    = rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'blog';
$catPromoUrl   = rtrim($siteUrl, $ds) . $ds . 'category' . $ds . 'promo';
?>
<div class="fc-container">
  <section class="fc-hero">
    <div>
      <span class="fc-hero-kicker">Семейная заготовка • Санкт-Петербург и СЗФО</span>
      <h1>Натуральные дикоросы для здорового образа жизни: лесные грибы и ягоды</h1>
      <p class="fc-hero-lead">Собираем вручную в чистых лесах Карелии, Ленинградской и Вологодской областей. Бережная сушка при 40–45 °C сохраняет природный аромат, витамины и пользу каждого сбора.</p>
      <div class="fc-hero-actions">
        <a href="<?php echo $catCatalogUrl; ?>" class="fc-btn fc-btn-accent">Перейти в витрину дикоросов</a>
        <a href="<?php echo $catPromoUrl; ?>" class="fc-btn fc-btn-outline">Сезонные акции</a>
      </div>
    </div>

    <div class="fc-hero-card">
      <ul class="fc-hero-list">
        <li><span>🌲</span><span><strong>Ручной сбор вдали от трасс</strong> — отбираем только крепкие, здоровые грибы и спелую ягоду.</span></li>
        <li><span>🌡️</span><span><strong>Деликатная сушка 40–45 °C</strong> — без перегрева и потери полезных свойств.</span></li>
        <li><span>📦</span><span><strong>Отправка по всей России</strong> — Почта России, Ozon Доставка, 5Post и самовывоз в СПб.</span></li>
        <li><span>🧾</span><span><strong>Официальный чек НПД</strong> — работаем как самозанятые, выдаем чек из «Мой налог».</span></li>
      </ul>
    </div>
  </section>

  <section class="fc-section">
    <div class="fc-section-head">
      <h2 class="fc-section-title">Витрина дикоросов</h2>
      <a href="<?php echo $catCatalogUrl; ?>">Смотреть весь каталог →</a>
    </div>

    <?php if (count($products) > 0): ?>
      <div class="fc-grid-3">
        <?php
        foreach ($products as $item) {
            echo fc_render_product_card($item['page'], $item['meta']);
        }
        ?>
      </div>
    <?php else: ?>
      <div class="fc-feat-box">
        <p>Скоро здесь появятся свежие сборы грибов и ягод. Добавьте первую страницу с типом «Товар витрины» в админ-панели Bludit.</p>
      </div>
    <?php endif; ?>
  </section>

  <section class="fc-section">
    <div class="fc-section-head">
      <h2 class="fc-section-title">Почему выбирают нашу заготовку</h2>
    </div>
    <div class="fc-grid-4">
      <div class="fc-feat-box">
        <h3>1. Прозрачное происхождение</h3>
        <p>В каждой карточке указываем точный регион сбора, год урожая и способ обработки партии.</p>
      </div>
      <div class="fc-feat-box">
        <h3>2. Двойная переборка</h3>
        <p>Перебираем урожай дважды: перед сушкой и перед фасовкой, чтобы в упаковке не было лесного мусора.</p>
      </div>
      <div class="fc-feat-box">
        <h3>3. Надежная упаковка</h3>
        <p>Фасуем в герметичные барьерные пакеты и вакуум — продукт защищен от влаги и посторонних запахов в пути.</p>
      </div>
      <div class="fc-feat-box">
        <h3>4. Прямой контакт без посредников</h3>
        <p>Вы общаетесь напрямую с заготовителем в Telegram, MAX или по телефону до и после отправки заказа.</p>
      </div>
    </div>
  </section>

  <section class="fc-section">
    <div class="fc-eeat">
      <div>
        <h2>Кто стоит за проектом ZdravProduct</h2>
        <p>Мы — небольшая семейная мастерская заготовки дикоросов из Санкт-Петербурга. Каждый сезон сами выезжаем в проверенные боры и на болота Северо-Запада, чтобы заготовить белые грибы, лисички, подосиновики, клюкву, бруснику и чернику так, как делаем это для своей семьи.</p>
        <p>Мы не перекупаем обезличенное сырье мешками: каждая партия проходит через наши руки — от лесной корзины до аккуратной упаковки и отправки вам.</p>
      </div>
      <div class="fc-eeat-stats">
        <div class="fc-stat-item"><strong>40–45 °C</strong><span>Бережная температура сушки</span></div>
        <div class="fc-stat-item"><strong>100%</strong><span>Ручная переборка сырья</span></div>
        <div class="fc-stat-item"><strong>Чек НПД</strong><span>Официально через «Мой налог»</span></div>
        <div class="fc-stat-item"><strong>4 службы</strong><span>Доставка из Санкт-Петербурга</span></div>
      </div>
    </div>
  </section>

  <?php if (count($posts) > 0): ?>
  <section class="fc-section">
    <div class="fc-section-head">
      <h2 class="fc-section-title">Дневник заготовителя: статьи и рецепты</h2>
      <a href="<?php echo $catBlogUrl; ?>">Все заметки блога →</a>
    </div>
    <div class="fc-grid-3">
      <?php foreach ($posts as $bp):
        $bPage = $bp['page'];
        $bCover = (string)$bPage->coverImage();
      ?>
        <article class="fc-card">
          <a href="<?php echo fc_esc($bPage->permalink()); ?>" class="fc-card-media">
            <?php if ($bCover !== ''): ?>
              <img src="<?php echo fc_esc($bCover); ?>" alt="<?php echo fc_esc($bPage->title()); ?>" width="400" height="300" loading="lazy">
            <?php else: ?>
              <div class="fc-card-placeholder">Заметки о дикоросах</div>
            <?php endif; ?>
          </a>
          <div class="fc-card-body">
            <div class="fc-card-top">
              <span><?php echo fc_esc($bPage->date('d.m.Y')); ?></span>
              <span><?php echo fc_reading_time($bPage->content()); ?></span>
            </div>
            <h3 class="fc-card-title"><a href="<?php echo fc_esc($bPage->permalink()); ?>"><?php echo fc_esc($bPage->title()); ?></a></h3>
            <p style="color:var(--text-muted);font-size:.9rem;margin:6px 0 14px;"><?php echo fc_esc($bPage->description()); ?></p>
            <div class="fc-card-foot">
              <a href="<?php echo fc_esc($bPage->permalink()); ?>">Читать статью →</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="fc-section">
    <div class="fc-section-head">
      <h2 class="fc-section-title">Частые вопросы о заказе и доставке</h2>
    </div>
    <div class="fc-faq-list">
      <details class="fc-faq-item">
        <summary>Как происходит оформление и оплата заказа?</summary>
        <p>Вы добавляете нужные дикоросы в корзину, выбираете удобный способ доставки (Самовывоз в Санкт-Петербурге, Почта России, Ozon Доставка или 5Post) и оставляете телефон/email. Мы проверяем наличие, подтверждаем стоимость доставки, после чего вы оплачиваете заказ и получаете официальный чек самозанятого.</p>
      </details>
      <details class="fc-faq-item">
        <summary>В каких регионах вы собираете грибы и ягоды?</summary>
        <p>Основной сбор ведется в экологически чистых районах Ленинградской области, Республики Карелия и Вологодской области — вдали от промышленных центров и крупных автомагистралей.</p>
      </details>
      <details class="fc-faq-item">
        <summary>Как упакованы сушеные грибы, чтобы они не отсырели в дороге?</summary>
        <p>Мы используем плотные герметичные пакеты и вакуумную упаковку, а для пересылки дополнительно защищаем посылку жесткой коробкой, чтобы сохранить целостность шляпок и пластинок.</p>
      </details>
    </div>
  </section>
</div>