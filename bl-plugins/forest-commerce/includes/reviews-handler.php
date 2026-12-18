<?php

function fc_reviews_db_path()
{
    return PATH_DATABASES . 'forest-reviews.json';
}

function fc_load_reviews()
{
    $file = fc_reviews_db_path();
    if (!file_exists($file)) {
        return array();
    }
    $raw = file_get_contents($file);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}

function fc_save_reviews($list)
{
    file_put_contents(fc_reviews_db_path(), json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function fc_get_product_reviews($plg, $slug)
{
    $all = fc_load_reviews();
    $res = array();
    foreach ($all as $r) {
        if (isset($r['slug']) && $r['slug'] === $slug) {
            $res[] = $r;
        }
    }
    return $res;
}

function fc_get_product_rating_summary($plg, $slug)
{
    $items = fc_get_product_reviews($plg, $slug);
    $cnt = count($items);
    if ($cnt === 0) {
        return array('count' => 0, 'avg' => 0);
    }
    $sum = 0;
    foreach ($items as $it) {
        $sum += (int)($it['rating'] ?? 5);
    }
    return array('count' => $cnt, 'avg' => round($sum / $cnt, 1));
}

function fc_admin_render_reviews($plg)
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fc_add_review'])) {
        $slug   = trim((string)($_POST['rev_slug'] ?? ''));
        $author = trim((string)($_POST['rev_author'] ?? ''));
        $source = trim((string)($_POST['rev_source'] ?? 'Telegram'));
        $rating = max(1, min(5, (int)($_POST['rev_rating'] ?? 5)));
        $text   = trim((string)($_POST['rev_text'] ?? ''));

        if ($slug !== '' && $author !== '' && $text !== '') {
            $all = fc_load_reviews();
            array_unshift($all, array(
                'id'     => 'rev_' . time() . '_' . mt_rand(10, 99),
                'slug'   => $slug,
                'author' => $author,
                'source' => $source,
                'rating' => $rating,
                'text'   => $text,
                'date'   => date('d.m.Y')
            ));
            fc_save_reviews($all);
            echo '<div class="alert alert-success">Отзыв успешно добавлен в карточку товара!</div>';
        } else {
            echo '<div class="alert alert-warning">Заполните slug товара, имя покупателя и текст отзыва.</div>';
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fc_del_review']) && isset($_POST['rev_id'])) {
        $delId = (string)$_POST['rev_id'];
        $all = fc_load_reviews();
        $filtered = array();
        foreach ($all as $r) {
            if (($r['id'] ?? '') !== $delId) {
                $filtered[] = $r;
            }
        }
        fc_save_reviews($filtered);
        echo '<div class="alert alert-info">Отзыв удален.</div>';
    }

    $reviews = fc_load_reviews();

    $html  = '<div class="card p-3 mb-4 bg-light" id="fc-rev-box">';
    $html .= '<h5 class="mb-3">Добавить отзыв покупателя</h5>';
    $html .= '<div class="row">';
    $html .= '<div class="col-md-4 mb-2"><label>Slug товара (из URL)</label><input type="text" id="fc_rev_slug" class="form-control" placeholder="lisichki-sushenye"></div>';
    $html .= '<div class="col-md-4 mb-2"><label>Имя покупателя</label><input type="text" id="fc_rev_author" class="form-control" placeholder="Елена, СПб"></div>';
    $html .= '<div class="col-md-2 mb-2"><label>Оценка (1-5)</label><select id="fc_rev_rating" class="form-control"><option value="5">5 ★</option><option value="4">4 ★</option><option value="3">3 ★</option></select></div>';
    $html .= '<div class="col-md-2 mb-2"><label>Источник</label><input type="text" id="fc_rev_source" class="form-control" value="Telegram"></div>';
    $html .= '</div>';
    $html .= '<div class="mb-2"><label>Текст отзыва</label><textarea id="fc_rev_text" rows="2" class="form-control"></textarea></div>';
    $html .= '<button type="button" class="btn btn-success btn-sm" onclick="fcSubmitReview()">Сохранить отзыв</button>';
    $html .= '</div>';

    $html .= '<h5>Опубликованные отзывы (' . count($reviews) . ')</h5>';
    if (count($reviews) === 0) {
        $html .= '<div class="alert alert-secondary">Отзывов пока нет.</div>';
        return $html;
    }

    $html .= '<table class="table table-bordered table-sm"><thead><tr><th>Дата</th><th>Товар (slug)</th><th>Автор</th><th>Оценка</th><th>Текст</th><th></th></tr></thead><tbody>';
    foreach ($reviews as $r) {
        $rid = htmlspecialchars((string)($r['id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars((string)($r['date'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
        $html .= '<td><code>' . htmlspecialchars((string)($r['slug'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code></td>';
        $html .= '<td>' . htmlspecialchars((string)($r['author'] ?? ''), ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars((string)($r['source'] ?? ''), ENT_QUOTES, 'UTF-8') . ')</td>';
        $html .= '<td>' . (int)($r['rating'] ?? 5) . ' ★</td>';
        $html .= '<td>' . htmlspecialchars((string)($r['text'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
        $html .= '<td><button type="button" class="btn btn-danger btn-sm" onclick="fcDeleteReview(\'' . $rid . '\')">Удалить</button></td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';

    return $html;
}