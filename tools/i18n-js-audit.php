<?php
/**
 * JS 字面量覆盖检查（只读）：列出英文界面下不会被翻译的中文字面量。
 * 用法：php tools/i18n-js-audit.php [app|admin|ui|guest]
 */
declare(strict_types=1);
define('HP_ROOT', dirname(__DIR__));
require HP_ROOT . '/inc/i18n.php';

$files = ['app' => 'app.js', 'admin' => 'admin.js', 'ui' => 'ui.js', 'guest' => 'guest.js'];
$only = $argv[1] ?? '';
$total = 0;
foreach ($files as $f => $file) {
    if ($only !== '' && $only !== $f) {
        continue;
    }
    $src = (string)@file_get_contents(HP_ROOT . '/assets/' . $file);
    preg_match_all('~"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'|`(?:[^`\\\\]|\\\\.)*`~s', $src, $m);
    $miss = [];
    foreach ($m[0] as $lit) {
        if (!preg_match('/\p{Han}/u', $lit)) {
            continue;
        }
        if (hp_i18n_text($lit, 'en') === $lit) {
            $miss[$lit] = true;
        }
    }
    $total += count($miss);
    echo str_pad($file, 12), count($miss), " 条未覆盖\n";
    foreach (array_keys($miss) as $lit) {
        echo '    ', mb_substr($lit, 0, 80, 'UTF-8'), "\n";
    }
}
echo "合计 ", $total, " 条\n";
