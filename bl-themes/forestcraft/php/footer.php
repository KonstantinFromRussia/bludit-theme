<?php
$ds = chr(47);
$siteTitle  = fc_esc($site->title());
$siteUrl    = fc_esc($site->url());
$pubEmail   = fc_cfg('public_email', 'info@zdravproduct.ru');
$pubPhone   = fc_cfg('public_phone', '+7 (900) 000-00-00');
$cleanPhone = fc_clean_phone($pubPhone);
$maxUrl     = trim(fc_cfg('max_url', ''));
$tgUser     = ltrim(trim(fc_cfg('tg_username', '')), '@');
$tgChannel  = trim(fc_cfg('tg_channel_url', ''));
$pickup     = fc_cfg('pickup_address', 'Санкт-Петербург');
$privacyUrl = fc_cfg('privacy_url', $ds . 'privacy');
$offerUrl   = fc_cfg('offer_url', $ds . 'offer');
$yearNow    = date('Y');
?>
</main>

<footer class="fc-footer">
  <div class="fc-container fc-footer-grid">
    <div>
      <div class="fc-footer-title">🌲 <?php echo $siteTitle; ?></div>
      <p>Семейная заготовка лесных грибов, ягод и таёжных дикоросов с бережной сушкой при 40–45 °C. Отправка заказов из Санкт-Петербурга по всей России.</p>
      <p><strong>Самовывоз:</strong> <?php echo fc_esc($pickup); ?></p>
    </div>

    <div>
      <div class="fc-footer-heading">Информация покупателям</div>
      <ul class="fc-footer-links">
        <li><a href="<?php echo rtrim($siteUrl, $ds) . $ds . 'catalog' . $ds; ?>">Каталог дикоросов</a></li>
        <li><a href="<?php echo rtrim($siteUrl, $ds) . $ds . 'promo' . $ds; ?>">Акции и наборы</a></li>
        <li><a href="<?php echo rtrim($siteUrl, $ds) . $ds . 'blog' . $ds; ?>">Блог заготовителя</a></li>
        <li><a href="<?php echo fc_esc($privacyUrl); ?>">Политика обработки персональных данных</a></li>
        <li><a href="<?php echo fc_esc($offerUrl); ?>">Публичная оферта и оплата</a></li>
      </ul>
    </div>

    <div>
      <div class="fc-footer-heading">Связаться с нами</div>
      <div class="fc-footer-contacts">
        <?php if ($pubPhone !== ''): ?>
          <a href="tel:<?php echo fc_esc($cleanPhone); ?>"><?php echo fc_esc($pubPhone); ?></a>
        <?php endif; ?>
        <?php if ($pubEmail !== ''): ?>
          <a href="mailto:<?php echo fc_esc($pubEmail); ?>"><?php echo fc_esc($pubEmail); ?></a>
        <?php endif; ?>
      </div>
      <div class="fc-footer-socials">
        <?php if ($maxUrl !== ''): ?>
          <a href="<?php echo fc_esc($maxUrl); ?>" target="_blank" rel="noopener nofollow" class="fc-soc-pill">MAX Мессенджер</a>
        <?php endif; ?>
        <?php if ($tgUser !== ''): ?>
          <a href="<?php echo 'https:' . $ds . $ds . 't.me' . $ds . fc_esc($tgUser); ?>" target="_blank" rel="noopener nofollow" class="fc-soc-pill">Написать в Telegram</a>
        <?php endif; ?>
        <?php if ($tgChannel !== ''): ?>
          <a href="<?php echo fc_esc($tgChannel); ?>" target="_blank" rel="noopener nofollow" class="fc-soc-pill">Telegram-канал</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="fc-container fc-footer-bottom">
    <p class="fc-disclaimer">Продукция представлена как пищевые лесные дикоросы, сувенирные и коллекционные сборы. Не является лекарственным средством или БАД. 18+.</p>
    <div class="fc-copy">© <?php echo $yearNow; ?> <?php echo $siteTitle; ?> • Санкт-Петербург</div>
  </div>
</footer>

<button type="button" id="fc-scroll-top" class="fc-scroll-top" aria-label="Наверх" title="Наверх">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <polyline points="18 15 12 9 6 15"></polyline>
  </svg>
</button>

<?php echo Theme::js('js' . $ds . 'theme.js?v=1.0.2'); ?>
<?php Theme::plugins('siteBodyEnd'); ?>
</body>
</html>
