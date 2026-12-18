<?php

class pluginForestCommerce extends Plugin {

    private $ordersFile;
    private $reviewsFile;
    private $metaFile;

    public function init()
    {
        $ds = chr(47);
        $dbDir = PATH_CONTENT . 'databases' . $ds;
        $this->ordersFile  = $dbDir . 'forest-orders.json';
        $this->reviewsFile = $dbDir . 'forest-reviews.json';
        $this->metaFile    = $dbDir . 'forest-pages-meta.json';

        $this->dbFields = array(
            'public_email'       => 'info@zdravproduct.ru',
            'public_phone'       => '+7 (900) 000-00-00',
            'max_url'            => '',
            'tg_username'        => '',
            'tg_channel_url'     => '',
            'work_hours_main'    => 'Пн–Пт: 10:00 – 20:00',
            'work_hours_sub'     => 'Сб–Вс: по договоренности',
            'free_delivery_from' => '3500',
            'pickup_address'     => 'Санкт-Петербург, по предварительной договоренности',
            'tg_bot_token'       => '',
            'tg_chat_id'         => '',
            'notify_email'       => 'info@zdravproduct.ru',
            'org_name'           => 'ZdravProduct — семейная заготовка дикоросов',
            'org_city'           => 'Санкт-Петербург',
            'privacy_url'        => $ds . 'privacy',
            'offer_url'          => $ds . 'offer'
        );
    }

    public function beforeAll()
    {
        $ds = chr(47);
        $incDir = __DIR__ . $ds . 'includes' . $ds;
        if (file_exists($incDir . 'orders-handler.php')) {
            require_once($incDir . 'orders-handler.php');
        }
        if (file_exists($incDir . 'reviews-handler.php')) {
            require_once($incDir . 'reviews-handler.php');
        }
        if (file_exists($incDir . 'schema-generator.php')) {
            require_once($incDir . 'schema-generator.php');
        }

        if (isset($_POST) && isset($_POST['fc_action'])) {
            if (function_exists('fc_handle_frontend_post')) {
                fc_handle_frontend_post($this);
            }
        }
    }

    public function getStoragePaths()
    {
        return array(
            'orders'  => $this->ordersFile,
            'reviews' => $this->reviewsFile,
            'meta'    => $this->metaFile
        );
    }

    public function getAllPageMeta()
    {
        if (!file_exists($this->metaFile)) {
            return array();
        }
        $raw = file_get_contents($this->metaFile);
        $data = json_decode($raw, true);
        return is_array($data) ? $data : array();
    }

    public function getPageMeta($slug)
    {
        $all = $this->getAllPageMeta();
        if (isset($all[$slug]) && is_array($all[$slug])) {
            return $all[$slug];
        }
        return array(
            'fc_type'       => 'blog',
            'fc_sku'        => '',
            'fc_price'      => '',
            'fc_old_price'  => '',
            'fc_weight'     => '',
            'fc_stock'      => 'InStock',
            'fc_region'     => '',
            'fc_year'       => '2026',
            'fc_drying'     => '',
            'fc_storage'    => '',
            'fc_video_url'  => '',
            'fc_faq_raw'    => ''
        );
    }

    public function savePageMeta($slug, $meta)
    {
        $all = $this->getAllPageMeta();
        $all[$slug] = $meta;
        file_put_contents($this->metaFile, json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function form()
    {
        $ds = chr(47);
        $incDir = __DIR__ . $ds . 'includes' . $ds;
        if (file_exists($incDir . 'orders-handler.php')) {
            require_once($incDir . 'orders-handler.php');
        }
        if (file_exists($incDir . 'reviews-handler.php')) {
            require_once($incDir . 'reviews-handler.php');
        }

        if (isset($_POST['fc_admin_action']) && function_exists('fc_handle_admin_post')) {
            fc_handle_admin_post($this);
        }

        $orders = file_exists($this->ordersFile) ? json_decode(file_get_contents($this->ordersFile), true) : array();
        if (!is_array($orders)) {
            $orders = array();
        }

        $newCount = 0;
        foreach ($orders as $ord) {
            if (isset($ord['status']) && $ord['status'] === 'new') {
                $newCount++;
            }
        }

        $baseUrl = HTML_PATH_ADMIN_ROOT . 'configure-plugin' . $ds . $this->className();
        $activeTab = 'settings';
        if (isset($_GET['fctab'])) {
            $activeTab = (string)$_GET['fctab'];
        } elseif (isset($_POST['fc_add_review']) || isset($_POST['fc_del_review'])) {
            $activeTab = 'reviews';
        } elseif (isset($_POST['fc_admin_action']) || isset($_POST['fc_update_status'])) {
            $activeTab = 'orders';
        }

        $html = '<div id="fc-admin-tabs" style="margin-bottom:20px;display:flex;flex-wrap:wrap;gap:10px;border-bottom:1px solid #ddd;padding-bottom:12px;">';
        $html .= '<button type="button" data-fc-tab-btn="settings" class="btn btn-sm ' . ($activeTab === 'settings' ? 'btn-primary' : 'btn-outline-secondary') . '">Настройки магазина и шапки</button>';
        $html .= '<button type="button" data-fc-tab-btn="orders" class="btn btn-sm ' . ($activeTab === 'orders' ? 'btn-primary' : 'btn-outline-secondary') . '">Заказы и звонки (' . $newCount . ' новых)</button>';
        $html .= '<button type="button" data-fc-tab-btn="reviews" class="btn btn-sm ' . ($activeTab === 'reviews' ? 'btn-primary' : 'btn-outline-secondary') . '">Отзывы на товары</button>';
        $html .= '</div>';

        $html .= '<div id="fc-pane-settings" style="display:' . ($activeTab === 'settings' ? 'block' : 'none') . ';">';
        $fields = array(
            'public_email'       => 'Публичный Email в шапке',
            'public_phone'       => 'Публичный телефон в шапке',
            'max_url'            => 'Ссылка на мессенджер MAX (max_url)',
            'tg_username'        => 'Ник личного Telegram (без @, tg_username)',
            'tg_channel_url'     => 'Ссылка на Telegram-канал / группу (для подвала и блога)',
            'work_hours_main'    => 'График работы (основная строка, work_hours_main)',
            'work_hours_sub'     => 'График работы (доп. строка, work_hours_sub)',
            'free_delivery_from' => 'Бесплатная доставка от суммы (₽)',
            'pickup_address'     => 'Адрес / район самовывоза в СПб',
            'tg_bot_token'       => 'Telegram Bot Token (уведомления владельцу)',
            'tg_chat_id'         => 'Telegram Chat ID (уведомления владельцу)',
            'notify_email'       => 'Email для получения заказов и звонков',
            'org_name'           => 'Название проекта (для Schema.org)',
            'org_city'           => 'Город (для Schema.org)',
            'privacy_url'        => 'Относительный путь к Политике ПДн',
            'offer_url'          => 'Относительный путь к Публичной оферте'
        );

        foreach ($fields as $key => $label) {
            $val = htmlspecialchars((string)$this->getValue($key), ENT_QUOTES, 'UTF-8');
            $html .= '<div class="form-group">';
            $html .= '<label for="fc_' . $key . '">' . $label . '</label>';
            $html .= '<input id="fc_' . $key . '" name="' . $key . '" type="text" class="form-control" value="' . $val . '">';
            $html .= '</div>';
        }
        $html .= '</div>';

        $html .= '<div id="fc-pane-orders" style="display:' . ($activeTab === 'orders' ? 'block' : 'none') . ';">';
        if (function_exists('fc_render_admin_orders')) {
            $html .= fc_render_admin_orders($this, $orders, $baseUrl);
        } else {
            $html .= '<div class="alert alert-warning">Модуль заказов не загружен.</div>';
        }
        $html .= '</div>';

        $html .= '<div id="fc-pane-reviews" style="display:' . ($activeTab === 'reviews' ? 'block' : 'none') . ';">';
        if (function_exists('fc_admin_render_reviews')) {
            ob_start();
            $revRes = fc_admin_render_reviews($this);
            $revBuf = ob_get_clean();
            $html .= $revBuf . (string)$revRes;
        } elseif (function_exists('fc_render_admin_reviews')) {
            $html .= fc_render_admin_reviews($this, $baseUrl);
        } else {
            $html .= '<div class="alert alert-warning">Модуль отзывов не загружен.</div>';
        }
        $html .= '</div>';

        $html .= <<<'FCJS'
<script>
(function(){
  function switchFcTab(name){
    var panes = ["settings","orders","reviews"];
    for(var i=0; i<panes.length; i++){
      var p = document.getElementById("fc-pane-" + panes[i]);
      if(p) p.style.display = (panes[i] === name) ? "block" : "none";
    }
    var btns = document.querySelectorAll("[data-fc-tab-btn]");
    for(var j=0; j<btns.length; j++){
      var bName = btns[j].getAttribute("data-fc-tab-btn");
      btns[j].className = "btn btn-sm " + (bName === name ? "btn-primary" : "btn-outline-secondary");
    }
  }
  document.addEventListener("click", function(e){
    var btn = e.target.closest("[data-fc-tab-btn]");
    if(btn){
      e.preventDefault();
      var target = btn.getAttribute("data-fc-tab-btn");
      switchFcTab(target);
      if(window.history && window.history.replaceState){
        window.history.replaceState(null, "", "#tab-" + target);
      }
    }
  });
  document.addEventListener("DOMContentLoaded", function(){
    var h = window.location.hash || "";
    if(h === "#tab-orders") switchFcTab("orders");
    if(h === "#tab-reviews") switchFcTab("reviews");
  });
})();
function fcPostAdminAction(fields) {
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = window.location.href;
    for (var k in fields) {
        if (fields.hasOwnProperty(k)) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = k;
            inp.value = fields[k];
            f.appendChild(inp);
        }
    }
    document.body.appendChild(f);
    f.submit();
}
function fcSubmitReview() {
    var slug = document.getElementById('fc_rev_slug').value.trim();
    var author = document.getElementById('fc_rev_author').value.trim();
    var rating = document.getElementById('fc_rev_rating').value;
    var source = document.getElementById('fc_rev_source').value.trim();
    var text = document.getElementById('fc_rev_text').value.trim();
    if (!slug || !author || !text) {
        alert('Пожалуйста, заполните Slug товара, Имя покупателя и Текст отзыва.');
        return;
    }
    fcPostAdminAction({
        fc_add_review: '1',
        rev_slug: slug,
        rev_author: author,
        rev_rating: rating,
        rev_source: source,
        rev_text: text
    });
}
function fcDeleteReview(rid) {
    if (!confirm('Удалить этот отзыв?')) return;
    fcPostAdminAction({
        fc_del_review: '1',
        rev_id: rid
    });
}
function fcUpdateOrderStatus(oid) {
    var sel = document.getElementById('fc_st_' + oid);
    if (!sel) return;
    fcPostAdminAction({
        fc_update_status: '1',
        order_id: oid,
        new_status: sel.value
    });
}
</script>
FCJS;
        return $html;
    }

    public function adminSidebar()
    {
        $ds = chr(47);
        $orders = file_exists($this->ordersFile) ? json_decode(file_get_contents($this->ordersFile), true) : array();
        $newCount = 0;
        if (is_array($orders)) {
            foreach ($orders as $ord) {
                if (isset($ord['status']) && $ord['status'] === 'new') {
                    $newCount++;
                }
            }
        }
        $url = HTML_PATH_ADMIN_ROOT . 'configure-plugin' . $ds . $this->className() . '#tab-orders';
        $badge = $newCount > 0 ? ' <span class="badge badge-danger">' . $newCount . '</span>' : '';
        return '<a href="' . $url . '" class="nav-link"><span class="fa fa-shopping-basket"></span>Заказы и отзывы' . $badge . '</a>';
    }

    public function adminBodyEnd()
    {
        global $url;
        $uri = method_exists($url, 'uri') ? $url->uri() : '';
        if (strpos($uri, 'new-content') === false && strpos($uri, 'edit-content') === false) {
            return '';
        }

        $slug = '';
        if (strpos($uri, 'edit-content') !== false) {
            $parts = explode(chr(47), trim($uri, chr(47)));
            $slug = end($parts);
        }
        $m = $this->getPageMeta($slug);

        $types = array(
            'product' => 'Товар витрины (дикорос)',
            'blog'    => 'Статья блога',
            'promo'   => 'Акция / спецпредложение',
            'static'  => 'Инфо / юридическая страница'
        );
        $stocks = array(
            'InStock'    => 'В наличии',
            'OutOfStock' => 'Нет в наличии (под заказ)'
        );

        $out = '<div id="fc-page-metabox" style="background:#f8f9fa;border:1px solid #dee2e6;border-radius:6px;padding:16px;margin:20px 0;">';
        $out .= '<h5 style="margin-bottom:14px;font-weight:600;">Forest Commerce: Параметры дикоросов и SEO 2026</h5>';
        $out .= '<div class="row">';

        $out .= '<div class="col-md-4 form-group"><label>Тип страницы</label><select name="fc_type" class="form-control">';
        foreach ($types as $tk => $tv) {
            $sel = (isset($m['fc_type']) && $m['fc_type'] === $tk) ? ' selected' : '';
            $out .= '<option value="' . $tk . '"' . $sel . '>' . $tv . '</option>';
        }
        $out .= '</select></div>';

        $out .= '<div class="col-md-4 form-group"><label>Наличие</label><select name="fc_stock" class="form-control">';
        foreach ($stocks as $sk => $sv) {
            $sel = (isset($m['fc_stock']) && $m['fc_stock'] === $sk) ? ' selected' : '';
            $out .= '<option value="' . $sk . '"' . $sel . '>' . $sv . '</option>';
        }
        $out .= '</select></div>';

        $textInputs = array(
            'fc_sku'       => 'Артикул (SKU)',
            'fc_price'     => 'Цена (₽, только число)',
            'fc_old_price' => 'Старая цена (₽, если акция)',
            'fc_weight'    => 'Фасовка / вес (напр. 100 г)',
            'fc_region'    => 'Регион сбора (напр. Карелия)',
            'fc_year'      => 'Год урожая (напр. 2026)',
            'fc_drying'    => 'Способ сушки / обработки',
            'fc_storage'   => 'Условия и срок хранения',
            'fc_video_url' => 'Ссылка на видеообзор'
        );

        foreach ($textInputs as $fk => $fl) {
            $fv = isset($m[$fk]) ? htmlspecialchars((string)$m[$fk], ENT_QUOTES, 'UTF-8') : '';
            $out .= '<div class="col-md-4 form-group"><label>' . $fl . '</label>';
            $out .= '<input type="text" name="' . $fk . '" class="form-control" value="' . $fv . '"></div>';
        }

        $faqVal = isset($m['fc_faq_raw']) ? htmlspecialchars((string)$m['fc_faq_raw'], ENT_QUOTES, 'UTF-8') : '';
        $out .= '<div class="col-md-12 form-group"><label>FAQ страницы (формат: Вопрос | Ответ — каждый с новой строки)</label>';
        $out .= '<textarea name="fc_faq_raw" rows="4" class="form-control" placeholder="Как правильно заваривать? | Залить водой 80 градусов на 15 минут.">' . $faqVal . '</textarea></div>';
        $out .= '</div></div>';

        $js = '<script>document.addEventListener("DOMContentLoaded",function(){var box=document.getElementById("fc-page-metabox");var form=document.getElementById("jsform");if(box&&form){form.appendChild(box);}});</script>';
        return $out . $js;
    }

    public function afterPageCreate($key)
    {
        $this->capturePagePost($key);
    }

    public function afterPageModify($key)
    {
        $this->capturePagePost($key);
    }

    private function capturePagePost($key)
    {
        if (!isset($_POST['fc_type'])) {
            return;
        }
        $keys = array(
            'fc_type', 'fc_sku', 'fc_price', 'fc_old_price', 'fc_weight',
            'fc_stock', 'fc_region', 'fc_year', 'fc_drying', 'fc_storage',
            'fc_video_url', 'fc_faq_raw'
        );
        $meta = array();
        foreach ($keys as $k) {
            $meta[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
        }
        $this->savePageMeta($key, $meta);
    }

    public function siteHead()
    {
        $ds = chr(47);
        $base = HTML_PATH_PLUGINS . 'forest-commerce' . $ds . 'assets' . $ds;
        $out = '<link rel="stylesheet" href="' . $base . 'front.css?v=1.0.2">' . PHP_EOL;
        if (function_exists('fc_render_json_ld')) {
            $out .= fc_render_json_ld($this);
        }
        return $out;
    }

    public function siteBodyEnd()
    {
        $ds = chr(47);
        $base = HTML_PATH_PLUGINS . 'forest-commerce' . $ds . 'assets' . $ds;
        $out = '';
        if (function_exists('fc_render_modals')) {
            $out .= fc_render_modals($this);
        }
        $out .= '<script src="' . $base . 'front.js?v=1.0.2" defer></script>' . PHP_EOL;
        return $out;
    }
}
