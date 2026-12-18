<?php

function fc_parse_faq_lines($raw)
{
    $items = array();
    $lines = explode("\n", (string)$raw);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '|') === false) {
            continue;
        }
        $parts = explode('|', $line, 2);
        $q = trim((string)reset($parts));
        $a = trim((string)end($parts));
        if ($q !== '' && $a !== '') {
            $items[] = array('q' => $q, 'a' => $a);
        }
    }
    return $items;
}

function fc_render_json_ld($plugin)
{
    global $site, $page, $WHERE_AM_I;
    $ds = chr(47);
    $siteUrl = rtrim((string)$site->url(), $ds);
    $orgName = (string)$plugin->getValue('org_name');
    $orgCity = (string)$plugin->getValue('org_city');
    $phone   = (string)$plugin->getValue('public_phone');
    $email   = (string)$plugin->getValue('public_email');

    $schemas = array();

    $orgSchema = array(
        '@context' => 'https:' . $ds . $ds . 'schema.org',
        '@type'    => 'LocalBusiness',
        'name'     => $orgName,
        'url'      => $siteUrl . $ds,
        'telephone'=> $phone,
        'email'    => $email,
        'address'  => array(
            '@type'           => 'PostalAddress',
            'addressLocality' => $orgCity,
            'addressCountry'  => 'RU'
        )
    );
    $schemas[] = $orgSchema;

    if (isset($WHERE_AM_I) && $WHERE_AM_I === 'page' && isset($page) && is_object($page)) {
        $slug    = (string)$page->slug();
        $pageUrl = (string)$page->permalink();
        $title   = (string)$page->title();
        $desc    = (string)$page->description();
        $cover   = (string)$page->coverImage();
        $meta    = $plugin->getPageMeta($slug);
        $type    = isset($meta['fc_type']) ? $meta['fc_type'] : 'blog';

        $crumbs = array(
            '@context'        => 'https:' . $ds . $ds . 'schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => array(
                array(
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Главная',
                    'item'     => $siteUrl . $ds
                ),
                array(
                    '@type'    => 'ListItem',
                    'position' => 2,
                    'name'     => $title,
                    'item'     => $pageUrl
                )
            )
        );
        $schemas[] = $crumbs;

        if ($type === 'product') {
            $price = (string)($meta['fc_price'] ?? '0');
            $stock = (isset($meta['fc_stock']) && $meta['fc_stock'] === 'OutOfStock')
                ? 'https:' . $ds . $ds . 'schema.org' . $ds . 'OutOfStock'
                : 'https:' . $ds . $ds . 'schema.org' . $ds . 'InStock';

            $prodSchema = array(
                '@context'    => 'https:' . $ds . $ds . 'schema.org',
                '@type'       => 'Product',
                'name'        => $title,
                'description' => $desc !== '' ? $desc : $title,
                'sku'         => (string)($meta['fc_sku'] ?? $slug),
                'brand'       => array('@type' => 'Brand', 'name' => $orgName),
                'offers'      => array(
                    '@type'         => 'Offer',
                    'url'           => $pageUrl,
                    'priceCurrency' => 'RUB',
                    'price'         => $price,
                    'availability'  => $stock,
                    'seller'        => array('@type' => 'Organization', 'name' => $orgName)
                )
            );
            if ($cover !== '') {
                $prodSchema['image'] = array($cover);
            }

            if (function_exists('fc_get_product_rating_summary')) {
                $rating = fc_get_product_rating_summary($plugin, $slug);
                if ($rating['count'] > 0) {
                    $prodSchema['aggregateRating'] = array(
                        '@type'       => 'AggregateRating',
                        'ratingValue' => (string)$rating['avg'],
                        'reviewCount' => (string)$rating['count'],
                        'bestRating'  => '5',
                        'worstRating' => '1'
                    );
                }
            }
            $schemas[] = $prodSchema;
        } elseif ($type === 'blog' || $type === 'promo') {
            $blogSchema = array(
                '@context'      => 'https:' . $ds . $ds . 'schema.org',
                '@type'         => 'BlogPosting',
                'headline'      => $title,
                'description'   => $desc !== '' ? $desc : $title,
                'datePublished' => (string)$page->date('c'),
                'author'        => array('@type' => 'Organization', 'name' => $orgName),
                'publisher'     => array('@type' => 'Organization', 'name' => $orgName),
                'mainEntityOfPage' => $pageUrl
            );
            if ($cover !== '') {
                $blogSchema['image'] = array($cover);
            }
            $schemas[] = $blogSchema;
        }

        $faqItems = fc_parse_faq_lines($meta['fc_faq_raw'] ?? '');
        if (count($faqItems) > 0) {
            $faqEntities = array();
            foreach ($faqItems as $fi) {
                $faqEntities[] = array(
                    '@type'          => 'Question',
                    'name'           => $fi['q'],
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => $fi['a']
                    )
                );
            }
            $schemas[] = array(
                '@context'   => 'https:' . $ds . $ds . 'schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => $faqEntities
            );
        }
    }

    $out = '';
    foreach ($schemas as $sc) {
        $out .= '<script type="application/ld+json">' . json_encode($sc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . PHP_EOL;
    }
    return $out;
}