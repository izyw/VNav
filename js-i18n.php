<?php
/**
 * 按语言吐一份 JS。
 *
 * 为什么 JS 也要过这一道：前台/后台的提示语、对话框、按钮文字有上千条
 * 直接写在 assets/*.js 里，页面的输出缓冲管不到静态文件。让这些文件
 * 经过 PHP 走一遍，就能和页面共用同一张词典（inc/lang/en.php），
 * 中文源码只有一份，不用维护 en 副本、也不会出现「改了中文忘了改英文」。
 *
 * 地址形如 js-i18n.php?f=app&v=56&l=en：
 *   f  文件白名单，杜绝任意文件读取
 *   v  版本号，只用来做缓存键（与页面里 ?v= 同一个数）
 *   l  语言，页面渲染时就知道，不必再查库
 *
 * 代价是每个 JS 多一次 PHP 往返 —— 有 ETag + 长缓存兜着，实际只发生一次。
 */
declare(strict_types=1);
define('HP_ROOT', __DIR__);

require __DIR__ . '/inc/i18n.php';

// 白名单：改这里等于改「哪些脚本可以被翻译」
$__files = [
    'app'   => 'app.js',
    'admin' => 'admin.js',
    'ui'    => 'ui.js',
    'guest' => 'guest.js',
];

$__f = (string)($_GET['f'] ?? '');
if (!isset($__files[$__f])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('/* not found */');
}

$__path = __DIR__ . '/assets/' . $__files[$__f];
if (!is_file($__path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('/* not found */');
}

// 语言：只认显式传参，读不到就当中文（不查库 —— 这个请求不该为了一行设置去连 SQLite）
$__lang = hp_lang_valid((string)($_GET['l'] ?? ''));
if ($__lang === '') {
    $__lang = hp_lang_valid((string)($_COOKIE[HP_LANG_COOKIE] ?? ''));
}
if ($__lang === '') {
    $__lang = 'zh';
}

$__mtime = (int)filemtime($__path);
$__size  = (int)filesize($__path);
$__dictM = is_file(__DIR__ . '/inc/lang/en.php') ? (int)filemtime(__DIR__ . '/inc/lang/en.php') : 0;
$__etag  = '"' . dechex($__mtime) . '-' . dechex($__size) . '-' . $__lang . '-' . dechex($__dictM) . '"';

header('Content-Type: application/javascript; charset=utf-8');
header('ETag: ' . $__etag);
// 7 天：带 ?v= 的地址已经能靠版本号失效，但词典改动不一定会带上新版本号，
// 留一个一周的自我修正窗口，比永久缓存稳妥。
header('Cache-Control: public, max-age=604800');
header('X-Content-Type-Options: nosniff');

$__inm = (string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
if ($__inm !== '' && trim($__inm) === $__etag) {
    http_response_code(304);
    header('Content-Length: 0');
    exit;
}

$__src = (string)file_get_contents($__path);
if ($__lang === 'en') {
    // 只翻字符串字面量，注释保持中文（见 inc/i18n.php 的 hp_i18n_js）
    $__src = hp_i18n_js($__src, 'en');
}

$__accept = strtolower((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''));
if (strlen($__src) > 1024 && str_contains($__accept, 'gzip') && function_exists('gzencode')) {
    $__gz = gzencode($__src, 6);
    if ($__gz !== false && strlen($__gz) < strlen($__src)) {
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        echo $__gz;
        exit;
    }
}
header('Vary: Accept-Encoding');
echo $__src;
