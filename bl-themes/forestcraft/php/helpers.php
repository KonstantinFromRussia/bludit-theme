<?php

function fc_theme_plugin()
{
    global $plugins;
    if (isset($plugins['all']['pluginForestCommerce'])) {
        return $plugins['all']['pluginForestCommerce'];
    }
    return null;
}

function fc_cfg($key, $default = '')
{
    $plg = fc_theme_plugin();
    if ($plg && method_exists($plg, 'getValue')) {
        $val = (string)$plg->getValue($key);
        return $val !== '' ? $val : $default;
    }
    return $default;
}

function fc_page_meta($slug)
{
    $plg = fc_theme_plugin();
    if ($plg && method_exists($plg, 'getPageMeta')) {
        return $plg->getPageMeta($slug);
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

function fc_esc($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function fc_clean_phone($phone)
{
    return preg_replace('/[^0-9+]/', '', (string)$phone);
}

function fc_svg_telegram()
{
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>';
}

function fc_svg_max()
{
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.48 2 2 6.23 2 11.45c0 2.98 1.46 5.64 3.74 7.38-.15 1.16-.58 2.47-1.21 3.42-.14.21.04.48.29.43 1.56-.32 3.38-.95 4.53-1.65.85.22 1.74.34 2.65.34 5.52 0 10-4.23 10-9.45S17.52 2 12 2zm-3.6 12.2H6.7V8.7h1.6l2.1 3.2 2.1-3.2h1.6v5.5h-1.7v-3l-2 2.9-2-2.9v3zm8.9 0h-1.8l-.4-1.1h-2l-.4 1.1h-1.7l2.1-5.5h2l2.2 5.5zm-3.7-2.4h1.1l-.55-1.6-.55 1.6z"/></svg>';
}

function fc_svg_cart()
{
    return '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>';
}

function fc_get_pages_by_type($targetType, $limit = 0)
{
    global $pages;
    $result = array();
    if (!isset($pages) || !is_object($pages)) {
        return $result;
    }
    $list = $pages->getList(1, -1, true, false, true, false, false);
    if (!is_array($list)) {
        return $result;
    }
    foreach ($list as $key) {
        $p = buildPage($key);
        if (!$p || !is_object($p)) {
            continue;
        }
        $meta = fc_page_meta($key);
        $type = isset($meta['fc_type']) ? $meta['fc_type'] : 'blog';
        $catKey = method_exists($p, 'categoryKey') ? (string)$p->categoryKey() : '';

        if ($type === $targetType || ($targetType === 'product' && $catKey === 'catalog') || ($targetType === 'promo' && $catKey === 'promo')) {
            $result[] = array('page' => $p, 'meta' => $meta);
            if ($limit > 0 && count($result) >= $limit) {
                break;
            }
        }
    }
    return $result;
}

function fc_reading_time($htmlContent)
{
    $text = strip_tags((string)$htmlContent);
    $words = preg_split('/\s+/u', trim($text));
    $count = is_array($words) ? count($words) : 0;
    $mins = max(1, (int)ceil($count / 170));
    return $mins . ' мин. чтения';
}

function fc_build_toc(&$htmlContent)
{
    $toc = array();
    $idx = 0;
    $htmlContent = preg_replace_callback('/<h([23])([^>]*)>(.*?)<\/h\1>/is', function($m) use (&$toc, &$idx) {
        $idx++;
        $level = $m[1];
        $attrs = $m[2];
        $inner = trim(strip_tags($m[3]));
        $id = 'sec-' . $idx;
        if (preg_match('/id=["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
            $id = $idMatch[1];
        } else {
            $attrs .= ' id="' . $id . '"';
        }
        if ($inner !== '') {
            $toc[] = array('id' => $id, 'title' => $inner, 'level' => $level);
        }
        return '<h' . $level . $attrs . '>' . $m[3] . '</h' . $level . '>';
    }, (string)$htmlContent);

    return $toc;
}

function fc_render_product_card($p, $meta)
{
    $slug     = fc_esc($p->slug());
    $title    = fc_esc($p->title());
    $url      = fc_esc($p->permalink());
    $cover    = (string)$p->coverImage();
    $price    = (int)($meta['fc_price'] ?? 0);
    $oldPrice = (int)($meta['fc_old_price'] ?? 0);
    $weight   = fc_esc($meta['fc_weight'] ?? '');
    $region   = fc_esc($meta['fc_region'] ?? '');
    $year     = fc_esc($meta['fc_year'] ?? '');
    $inStock  = !isset($meta['fc_stock']) || $meta['fc_stock'] !== 'OutOfStock';

    $plg = fc_theme_plugin();
    $ratingHtml = '';
    if ($plg && function_exists('fc_get_product_rating_summary')) {
        $r = fc_get_product_rating_summary($plg, (string)$p->slug());
        if ($r['count'] > 0) {
            $ratingHtml = '<span class="fc-card-rating" title="Рейтинг покупателей">★ ' . $r['avg'] . ' (' . $r['count'] . ')</span>';
        }
    }

    $html = '<article class="fc-card">';
    $html .= '<a href="' . $url . '" class="fc-card-media">';
    if ($oldPrice > $price && $price > 0) {
        $disc = round((($oldPrice - $price) / $oldPrice) * 100);
        $html .= '<span class="fc-badge fc-badge-promo">−' . $disc . '%</span>';
    } elseif ($year !== '') {
        $html .= '<span class="fc-badge">Урожай ' . $year . '</span>';
    }
    if ($cover !== '') {
        $html .= '<img src="' . fc_esc($cover) . '" alt="' . $title . '" width="400" height="300" loading="lazy">';
    } else {
        $html .= '<div class="fc-card-placeholder">Дикоросы СПб</div>';
    }
    $html .= '</a>';

    $html .= '<div class="fc-card-body">';
    $html .= '<div class="fc-card-top">';
    if ($region !== '') {
        $html .= '<span class="fc-card-region">' . $region . '</span>';
    }
    $html .= $ratingHtml;
    $html .= '</div>';

    $html .= '<h3 class="fc-card-title"><a href="' . $url . '">' . $title . '</a></h3>';
    if ($weight !== '') {
        $html .= '<div class="fc-card-weight">Фасовка: ' . $weight . '</div>';
    }

    $html .= '<div class="fc-card-foot">';
    $html .= '<div class="fc-card-prices">';
    if ($price > 0) {
        $html .= '<span class="fc-price">' . $price . ' ₽</span>';
        if ($oldPrice > $price) {
            $html .= '<span class="fc-old-price">' . $oldPrice . ' ₽</span>';
        }
    } else {
        $html .= '<span class="fc-price">По запросу</span>';
    }
    $html .= '</div>';

    if ($inStock && $price > 0) {
        $html .= '<button type="button" class="fc-btn fc-btn-accent" data-fc-add data-slug="' . $slug . '" data-title="' . $title . '" data-price="' . $price . '" data-weight="' . $weight . '">В корзину</button>';
    } else {
        $html .= '<a href="' . $url . '" class="fc-btn fc-btn-outline">Подробнее</a>';
    }
    $html .= '</div></div></article>';

    return $html;
}