<?php

function fc_get_statuses()
{
    return array(
        'new'       => 'Новый',
        'confirmed' => 'Подтвержден (ждёт оплату)',
        'paid'      => 'Оплачен (чек выбит)',
        'shipped'   => 'Отправлен (трек-код)',
        'done'      => 'Выполнен',
        'canceled'  => 'Отменен'
    );
}

function fc_get_delivery_methods()
{
    return array(
        'pickup' => 'Самовывоз (Санкт-Петербург)',
        'pochta' => 'Почта России',
        'ozon'   => 'Ozon Доставка (пункты выдачи)',
        '5post'  => '5Post (Пятёрочка / Перекрёсток)'
    );
}

function fc_send_notifications($plugin, $text)
{
    $token = trim((string)$plugin->getValue('tg_bot_token'));
    $chatId = trim((string)$plugin->getValue('tg_chat_id'));
    $emailTo = trim((string)$plugin->getValue('notify_email'));
    $ds = chr(47);

    if ($token !== '' && $chatId !== '') {
        $apiUrl = 'https:' . $ds . $ds . 'api.telegram.org' . $ds . 'bot' . $token . $ds . 'sendMessage';
        $payload = array(
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'HTML'
        );
        if (function_exists('curl_init')) {
            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_exec($ch);
            curl_close($ch);
        } else {
            $opts = array(
                'http' => array(
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => http_build_query($payload),
                    'timeout' => 6
                )
            );
            $ctx = stream_context_create($opts);
            @file_get_contents($apiUrl, false, $ctx);
        }
    }

    if ($emailTo !== '' && filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
        $subject = '=?UTF-8?B?' . base64_encode('Новая заявка с сайта zdravproduct.ru') . '?=';
        $plain = strip_tags(str_replace(array('<br>', '<br/>', '<br />'), "\n", $text));
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: noreply@zdravproduct.ru\r\n";
        @mail($emailTo, $subject, $plain, $headers);
    }
}

function fc_handle_frontend_post($plugin)
{
    $action = isset($_POST['fc_action']) ? trim((string)$_POST['fc_action']) : '';
    if ($action !== 'create_order' && $action !== 'request_callback') {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    $paths = $plugin->getStoragePaths();
    $ordersFile = isset($paths['orders']) ? $paths['orders'] : '';
    if ($ordersFile === '') {
        echo json_encode(array('ok' => false, 'message' => 'Ошибка хранилища заказов.'));
        exit;
    }

    $agree = isset($_POST['agree']) ? trim((string)$_POST['agree']) : '';
    if ($agree !== '1') {
        echo json_encode(array('ok' => false, 'message' => 'Необходимо согласие с Политикой ПДн и Офертой.'));
        exit;
    }

    $name  = htmlspecialchars(trim((string)($_POST['name'] ?? '')), ENT_QUOTES, 'UTF-8');
    $phone = htmlspecialchars(trim((string)($_POST['phone'] ?? '')), ENT_QUOTES, 'UTF-8');
    if ($name === '' || $phone === '') {
        echo json_encode(array('ok' => false, 'message' => 'Укажите ваше имя и номер телефона.'));
        exit;
    }

    $orders = file_exists($ordersFile) ? json_decode(file_get_contents($ordersFile), true) : array();
    if (!is_array($orders)) {
        $orders = array();
    }

    $id = 'ZP-' . date('ymd') . '-' . rand(100, 999);
    $createdAt = date('d.m.Y H:i');

    if ($action === 'request_callback') {
        $callTime = htmlspecialchars(trim((string)($_POST['call_time'] ?? '')), ENT_QUOTES, 'UTF-8');
        $pageUrl  = htmlspecialchars(trim((string)($_POST['page_url'] ?? '')), ENT_QUOTES, 'UTF-8');
        $record = array(
            'id'         => $id,
            'kind'       => 'callback',
            'status'     => 'new',
            'created_at' => $createdAt,
            'name'       => $name,
            'phone'      => $phone,
            'email'      => '',
            'delivery'   => '',
            'address'    => '',
            'comment'    => 'Удобное время: ' . ($callTime !== '' ? $callTime : 'в рабочее время'),
            'page_url'   => $pageUrl,
            'items'      => array(),
            'total'      => 0
        );
        array_unshift($orders, $record);
        file_put_contents($ordersFile, json_encode($orders, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $msg = "<b>Обратный звонок ({$id})</b>\nИмя: {$name}\nТелефон: {$phone}\nВремя: {$callTime}\nСтраница: {$pageUrl}";
        fc_send_notifications($plugin, $msg);

        echo json_encode(array('ok' => true, 'message' => 'Заявка на звонок принята! Мы перезвоним вам в ближайшее время.'));
        exit;
    }

    $email    = htmlspecialchars(trim((string)($_POST['email'] ?? '')), ENT_QUOTES, 'UTF-8');
    $delivery = htmlspecialchars(trim((string)($_POST['delivery'] ?? 'pickup')), ENT_QUOTES, 'UTF-8');
    $address  = htmlspecialchars(trim((string)($_POST['address'] ?? '')), ENT_QUOTES, 'UTF-8');
    $comment  = htmlspecialchars(trim((string)($_POST['comment'] ?? '')), ENT_QUOTES, 'UTF-8');
    $itemsRaw = isset($_POST['items_json']) ? (string)$_POST['items_json'] : '[]';
    $items    = json_decode($itemsRaw, true);

    if (!is_array($items) || count($items) === 0) {
        echo json_encode(array('ok' => false, 'message' => 'Корзина пуста. Добавьте товары перед оформлением.'));
        exit;
    }

    $cleanItems = array();
    $total = 0;
    $linesText = '';
    foreach ($items as $it) {
        if (!is_array($it)) {
            continue;
        }
        $title  = htmlspecialchars(trim((string)($it['title'] ?? 'Товар')), ENT_QUOTES, 'UTF-8');
        $weight = htmlspecialchars(trim((string)($it['weight'] ?? '')), ENT_QUOTES, 'UTF-8');
        $price  = (int)($it['price'] ?? 0);
        $qty    = max(1, (int)($it['qty'] ?? 1));
        $sum    = $price * $qty;
        $total += $sum;
        $cleanItems[] = array(
            'slug'   => htmlspecialchars(trim((string)($it['slug'] ?? '')), ENT_QUOTES, 'UTF-8'),
            'title'  => $title,
            'weight' => $weight,
            'price'  => $price,
            'qty'    => $qty,
            'sum'    => $sum
        );
        $wStr = $weight !== '' ? " ({$weight})" : '';
        $linesText .= "• {$title}{$wStr} × {$qty} шт. = {$sum} ₽\n";
    }

    $delivMethods = fc_get_delivery_methods();
    $delivLabel = isset($delivMethods[$delivery]) ? $delivMethods[$delivery] : $delivery;

    $record = array(
        'id'         => $id,
        'kind'       => 'order',
        'status'     => 'new',
        'created_at' => $createdAt,
        'name'       => $name,
        'phone'      => $phone,
        'email'      => $email,
        'delivery'   => $delivLabel,
        'address'    => $address,
        'comment'    => $comment,
        'items'      => $cleanItems,
        'total'      => $total
    );
    array_unshift($orders, $record);
    file_put_contents($ordersFile, json_encode($orders, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

    $msg = "<b>Новый заказ {$id} на сумму {$total} ₽</b>\n"
         . "Покупатель: {$name}\nТелефон: {$phone}\nEmail: {$email}\n"
         . "Доставка: {$delivLabel}\nАдрес/ПВЗ: {$address}\nКомментарий: {$comment}\n\n"
         . "<b>Состав заказа:</b>\n{$linesText}";
    fc_send_notifications($plugin, $msg);

    echo json_encode(array(
        'ok'      => true,
        'orderId' => $id,
        'message' => 'Заказ ' . $id . ' создан. С вами свяжется наш менеджер для уточнения деталей и доставки.'
    ));
    exit;
}

function fc_handle_admin_post($plugin)
{
    $act = isset($_POST['fc_admin_action']) ? (string)$_POST['fc_admin_action'] : '';
    $paths = $plugin->getStoragePaths();
    $ordersFile = isset($paths['orders']) ? $paths['orders'] : '';
    if ($ordersFile === '' || !file_exists($ordersFile)) {
        return;
    }

    $orders = json_decode(file_get_contents($ordersFile), true);
    if (!is_array($orders)) {
        return;
    }

    if ($act === 'update_status') {
        $targetId  = isset($_POST['order_id']) ? (string)$_POST['order_id'] : '';
        $newStatus = isset($_POST['new_status']) ? (string)$_POST['new_status'] : '';
        foreach ($orders as $k => $ord) {
            if (isset($ord['id']) && $ord['id'] === $targetId) {
                $orders[$k]['status'] = $newStatus;
            }
        }
        file_put_contents($ordersFile, json_encode($orders, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    } elseif ($act === 'delete_order') {
        $targetId = isset($_POST['order_id']) ? (string)$_POST['order_id'] : '';
        $filtered = array();
        foreach ($orders as $ord) {
            if (!isset($ord['id']) || $ord['id'] !== $targetId) {
                $filtered[] = $ord;
            }
        }
        file_put_contents($ordersFile, json_encode($filtered, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}

function fc_render_admin_orders($plugin, $orders, $baseUrl)
{
    $statuses = fc_get_statuses();
    $csrf = isset($GLOBALS['security']) ? $GLOBALS['security']->getTokenCSRF() : '';

    if (count($orders) === 0) {
        return '<div class="alert alert-info">Заказов и заявок на звонок пока нет.</div>';
    }

    $html = '<div class="table-responsive"><table class="table table-bordered table-sm" style="background:#fff;">';
    $html .= '<thead class="thead-light"><tr><th>№ / Дата</th><th>Клиент и доставка</th><th>Состав / Суть</th><th>Сумма</th><th>Статус (самозанятый)</th><th>Действие</th></tr></thead><tbody>';

    foreach ($orders as $ord) {
        $id      = htmlspecialchars((string)($ord['id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $date    = htmlspecialchars((string)($ord['created_at'] ?? ''), ENT_QUOTES, 'UTF-8');
        $kind    = (isset($ord['kind']) && $ord['kind'] === 'callback') ? '<span class="badge badge-warning">Звонок</span>' : '<span class="badge badge-success">Заказ</span>';
        $name    = htmlspecialchars((string)($ord['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $phone   = htmlspecialchars((string)($ord['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
        $email   = htmlspecialchars((string)($ord['email'] ?? ''), ENT_QUOTES, 'UTF-8');
        $deliv   = htmlspecialchars((string)($ord['delivery'] ?? ''), ENT_QUOTES, 'UTF-8');
        $addr    = htmlspecialchars((string)($ord['address'] ?? ''), ENT_QUOTES, 'UTF-8');
        $comm    = htmlspecialchars((string)($ord['comment'] ?? ''), ENT_QUOTES, 'UTF-8');
        $total   = (int)($ord['total'] ?? 0);
        $curStat = isset($ord['status']) ? (string)$ord['status'] : 'new';

        $itemsHtml = '';
        if (isset($ord['items']) && is_array($ord['items']) && count($ord['items']) > 0) {
            foreach ($ord['items'] as $it) {
                $t = htmlspecialchars((string)($it['title'] ?? ''), ENT_QUOTES, 'UTF-8');
                $w = htmlspecialchars((string)($it['weight'] ?? ''), ENT_QUOTES, 'UTF-8');
                $q = (int)($it['qty'] ?? 1);
                $s = (int)($it['sum'] ?? 0);
                $itemsHtml .= '<div>• ' . $t . ($w !== '' ? ' (' . $w . ')' : '') . ' × ' . $q . ' = ' . $s . ' ₽</div>';
            }
        }
        if ($comm !== '') {
            $itemsHtml .= '<div class="text-muted small mt-1">Комментарий: ' . $comm . '</div>';
        }

        $html .= '<tr>';
        $html .= '<td><b>' . $id . '</b><br><small>' . $date . '</small><br>' . $kind . '</td>';
        $html .= '<td><b>' . $name . '</b><br>Тел: ' . $phone . ($email !== '' ? '<br>Email: ' . $email : '') . ($deliv !== '' ? '<br>Доставка: ' . $deliv : '') . ($addr !== '' ? '<br>ПВЗ/Адрес: ' . $addr : '') . '</td>';
        $html .= '<td>' . $itemsHtml . '</td>';
        $html .= '<td><b>' . ($total > 0 ? $total . ' ₽' : '—') . '</b></td>';
        $html .= '<td><form method="post" action="' . $baseUrl . '?fctab=orders" style="display:flex;gap:4px;">';
        $html .= '<input type="hidden" name="tokenCSRF" value="' . $csrf . '">';
        $html .= '<input type="hidden" name="fc_admin_action" value="update_status">';
        $html .= '<input type="hidden" name="order_id" value="' . $id . '">';
        $html .= '<select name="new_status" class="form-control form-control-sm">';
        foreach ($statuses as $sk => $sv) {
            $sel = ($curStat === $sk) ? ' selected' : '';
            $html .= '<option value="' . $sk . '"' . $sel . '>' . $sv . '</option>';
        }
        $html .= '</select><button type="submit" class="btn btn-sm btn-primary">OK</button></form></td>';
        $html .= '<td><form method="post" action="' . $baseUrl . '?fctab=orders" onsubmit="return confirm(\'Удалить запись?\');">';
        $html .= '<input type="hidden" name="tokenCSRF" value="' . $csrf . '">';
        $html .= '<input type="hidden" name="fc_admin_action" value="delete_order">';
        $html .= '<input type="hidden" name="order_id" value="' . $id . '">';
        $html .= '<button type="submit" class="btn btn-sm btn-outline-danger">Удалить</button></form></td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table></div>';
    return $html;
}

function fc_render_modals($plugin)
{
    $freeFrom = (int)$plugin->getValue('free_delivery_from');
    $pickup   = htmlspecialchars((string)$plugin->getValue('pickup_address'), ENT_QUOTES, 'UTF-8');
    $privUrl  = htmlspecialchars((string)$plugin->getValue('privacy_url'), ENT_QUOTES, 'UTF-8');
    $offUrl   = htmlspecialchars((string)$plugin->getValue('offer_url'), ENT_QUOTES, 'UTF-8');
    $delivs   = fc_get_delivery_methods();

    $delivOpts = '';
    foreach ($delivs as $dk => $dv) {
        $delivOpts .= '<option value="' . $dk . '">' . $dv . '</option>';
    }

    $html = '<div id="fc-cart-modal" class="fc-modal" aria-hidden="true" data-free-from="' . $freeFrom . '" data-pickup="' . $pickup . '">';
    $html .= '<div class="fc-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="fc-cart-title">';
    $html .= '<div class="fc-modal-head"><h3 id="fc-cart-title">Корзина дикоросов</h3><button type="button" class="fc-close" data-fc-close>&times;</button></div>';
    $html .= '<div class="fc-modal-body">';
    $html .= '<div id="fc-free-ship-bar" class="fc-ship-bar"></div>';
    $html .= '<div id="fc-cart-items" class="fc-cart-items"></div>';
    $html .= '<form id="fc-order-form" class="fc-form">';
    $html .= '<div class="fc-field"><label>Ваше имя *</label><input type="text" name="name" required placeholder="Иван"></div>';
    $html .= '<div class="fc-row-2"><div class="fc-field"><label>Телефон *</label><input type="tel" name="phone" required placeholder="+7 (999) 000-00-00"></div>';
    $html .= '<div class="fc-field"><label>Email (для чека и трека)</label><input type="email" name="email" placeholder="name@mail.ru"></div></div>';
    $html .= '<div class="fc-field"><label>Способ доставки *</label><select name="delivery" id="fc-delivery-select">' . $delivOpts . '</select></div>';
    $html .= '<div class="fc-field"><label id="fc-address-label">Город и адрес / номер пункта выдачи (ПВЗ)</label><input type="text" name="address" id="fc-address-input" placeholder="Например: г. Москва, ПВЗ Ozon на ул. Ленина 10"></div>';
    $html .= '<div class="fc-field"><label>Комментарий к заказу</label><textarea name="comment" rows="2" placeholder="Пожелания по фасовке или времени связи"></textarea></div>';
    $html .= '<label class="fc-check"><input type="checkbox" name="agree" value="1" required> Я согласен с <a href="' . $privUrl . '" target="_blank">Политикой обработки ПДн (152-ФЗ)</a> и <a href="' . $offUrl . '" target="_blank">Публичной офертой</a></label>';
    $html .= '<div id="fc-order-msg" class="fc-msg"></div>';
    $html .= '<button type="submit" class="fc-btn-primary fc-btn-block">Оформить заказ</button>';
    $html .= '</form></div></div></div>';

    $html .= '<div id="fc-call-modal" class="fc-modal" aria-hidden="true">';
    $html .= '<div class="fc-modal-dialog fc-modal-sm" role="dialog" aria-modal="true" aria-labelledby="fc-call-title">';
    $html .= '<div class="fc-modal-head"><h3 id="fc-call-title">Заказать обратный звонок</h3><button type="button" class="fc-close" data-fc-close>&times;</button></div>';
    $html .= '<div class="fc-modal-body"><form id="fc-call-form" class="fc-form">';
    $html .= '<div class="fc-field"><label>Ваше имя *</label><input type="text" name="name" required placeholder="Как к вам обращаться"></div>';
    $html .= '<div class="fc-field"><label>Номер телефона *</label><input type="tel" name="phone" required placeholder="+7 (999) 000-00-00"></div>';
    $html .= '<div class="fc-field"><label>Удобное время или вопрос</label><input type="text" name="call_time" placeholder="Например: сегодня после 18:00"></div>';
    $html .= '<label class="fc-check"><input type="checkbox" name="agree" value="1" required> Согласен на обработку персональных данных (<a href="' . $privUrl . '" target="_blank">152-ФЗ</a>)</label>';
    $html .= '<div id="fc-call-msg" class="fc-msg"></div>';
    $html .= '<button type="submit" class="fc-btn-primary fc-btn-block">Жду звонка</button>';
    $html .= '</form></div></div></div>';

    $html .= '<div id="fc-cookie-bar" class="fc-cookie-bar" style="display:none;">';
    $html .= '<span>Мы используем файлы cookie для работы корзины и улучшения сайта в соответствии с <a href="' . $privUrl . '">Политикой ПДн</a>.</span>';
    $html .= '<button type="button" id="fc-cookie-ok" class="fc-btn-sm">Хорошо</button></div>';

    return $html;
}