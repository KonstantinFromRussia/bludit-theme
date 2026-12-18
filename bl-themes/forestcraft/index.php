<?php
$ds = chr(47);
require_once(THEME_DIR . 'php' . $ds . 'helpers.php');
include(THEME_DIR . 'php' . $ds . 'header.php');

$is404 = false;
if (isset($page) && is_object($page) && method_exists($page, 'key') && $page->key() === 'error') {
    $is404 = true;
}
if (function_exists('http_response_code') && http_response_code() === 404) {
    $is404 = true;
}

$where = isset($WHERE_AM_I) ? (string)$WHERE_AM_I : 'home';

if ($is404) {
    include(THEME_DIR . 'php' . $ds . 'error.php');
} elseif ($where === 'page') {
    include(THEME_DIR . 'php' . $ds . 'page.php');
} elseif ($where === 'category') {
    include(THEME_DIR . 'php' . $ds . 'category.php');
} elseif ($where === 'search') {
    include(THEME_DIR . 'php' . $ds . 'search.php');
} else {
    include(THEME_DIR . 'php' . $ds . 'home.php');
}

include(THEME_DIR . 'php' . $ds . 'footer.php');