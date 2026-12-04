<?php
/**
 * 词典覆盖检查 + 待译清单。
 *
 *   php tools/i18n-audit.php                 只看汇总：每个文件还有多少条没翻
 *   php tools/i18n-audit.php --list=index.php 列出该文件里所有未翻译的中文片段
 *   php tools/i18n-audit.php --list=all       全部列出来
 *
 * 提取规则：
 *   - PHP 文件先用 token_get_all 剥掉注释（注释里的中文不用翻，翻也没意义）；
 *   - JS 文件按行剥掉 // 与块注释；
 *   - 剩下的文本里，连续的「汉字 + 全角标点」算一个片段 —— 这正是
 *     inc/i18n.php 在输出时替换的单位，所以这里列出来的就是缺的条目。
 *
 * 这个脚本只读不写，不会改任何文件。
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$dictFile = $root . '/inc/lang/en.php';
define('HP_ROOT', $root);
$dict = is_file($dictFile) ? (array)require $dictFile : [];

$targets = [
    'index.php', 'admin.php', 'login.php', 'install.php',
    'inc/seed.php', 'inc/layouts.php', 'inc/skins.php', 'inc/engines.php',
    'inc/groupnav.php', 'inc/changelog.php', 'inc/accounts.php',
    'assets/app.js', 'assets/admin.js', 'assets/ui.js', 'assets/guest.js',
];

/** 把注释换成等量换行，保住行号 */
function strip_php_comments(string $src): string
{
    $out = '';
    foreach (token_get_all($src) as $t) {
        if (is_array($t)) {
            [$id, $text] = $t;
            if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
                $out .= str_repeat("\n", substr_count($text, "\n"));
                continue;
            }
            $out .= $text;
        } else {
            $out .= $t;
        }
    }
    return $out;
}

/** JS 的 // 与块注释，同样保住行号 */
function strip_js_comments(string $src): string
{
    $out = '';
    $len = strlen($src);
    $i = 0;
    $state = 'code'; // code | sq | dq | tpl | line | block
    while ($i < $len) {
        $c = $src[$i];
        $n = $i + 1 < $len ? $src[$i + 1] : '';
        if ($state === 'code') {
            if ($c === '/' && $n === '/') { $state = 'line'; $out .= '  '; $i += 2; continue; }
            if ($c === '/' && $n === '*') { $state = 'block'; $out .= '  '; $i += 2; continue; }
            if ($c === "'") { $state = 'sq'; }
            elseif ($c === '"') { $state = 'dq'; }
            elseif ($c === '`') { $state = 'tpl'; }
            $out .= $c; $i++; continue;
        }
        if ($state === 'line') {
            if ($c === "\n") { $state = 'code'; $out .= "\n"; }
            $i++; continue;
        }
        if ($state === 'block') {
            if ($c === '*' && $n === '/') { $state = 'code'; $out .= '  '; $i += 2; continue; }
            $out .= $c === "\n" ? "\n" : ' ';
            $i++; continue;
        }
        // 字符串内：原样保留，处理转义
        if ($c === '\\') { $out .= $c . $n; $i += 2; continue; }
        if (($state === 'sq' && $c === "'") || ($state === 'dq' && $c === '"') || ($state === 'tpl' && $c === '`')) {
            $state = 'code';
        }
        $out .= $c; $i++;
    }
    return $out;
}

$runsRe = '/[\x{4e00}-\x{9fa5}\x{3001}\x{3002}\x{FF0C}\x{FF1A}\x{FF1B}\x{FF01}\x{FF1F}\x{FF08}\x{FF09}\x{201C}\x{201D}\x{2018}\x{2019}\x{300A}\x{300B}\x{2026}\x{2014}\x{FF05}]+/u';

$listArg = null;
foreach ($argv as $a) {
    if (str_starts_with($a, '--list=')) {
        $listArg = substr($a, 7);
    }
}

$totalMissing = 0;
$report = [];
$detail = [];

foreach ($targets as $rel) {
    $path = $root . '/' . $rel;
    if (!is_file($path)) {
        continue;
    }
    $src = (string)file_get_contents($path);
    $clean = str_ends_with($rel, '.js') ? strip_js_comments($src) : strip_php_comments($src);
    // HTML 注释整段抹掉（保留换行，行号不变）：模板里大段中文注释不该算进待译清单
    $clean = preg_replace_callback(
        '/<!--.*?-->/s',
        static fn(array $m): string => str_repeat("\n", substr_count($m[0], "\n")),
        $clean
    ) ?? $clean;

    $lines = explode("\n", $clean);
    $missing = [];
    $ctx = [];
    foreach ($lines as $i => $line) {
        if (!preg_match('/[\x{4e00}-\x{9fa5}]/u', $line)) {
            continue;
        }
        /* PHP 文件里 <script> 中的 // 与 /* 注释不归 PHP 的词法器管，
           这里按行补一刀：整行是注释的跳过。否则几千条注释文字会混进
           待译清单，翻它们纯属浪费。 */
        $t = ltrim($line);
        if (preg_match('~^(//|\*|/\*|<!--)~', $t)) {
            continue;
        }
        if (str_ends_with(trim($line), '*/') && !str_contains($line, '<')) {
            continue;
        }
        preg_match_all($runsRe, $line, $m);
        foreach ($m[0] as $run) {
            $run = trim($run);
            if (mb_strlen($run) < 2) {
                continue; // 单字多半是「与」「的」这种连接词，翻不翻都读得通
            }
            if (isset($dict[$run])) {
                continue;
            }
            if (!isset($missing[$run])) {
                $missing[$run] = $i + 1;
                $ctx[$run] = trim(preg_replace('/\s+/u', ' ', $line));
            }
        }
    }
    $report[$rel] = count($missing);
    $totalMissing += count($missing);
    if ($listArg !== null && ($listArg === 'all' || $listArg === $rel)) {
        $detail[$rel] = ['runs' => $missing, 'ctx' => $ctx];
    }
}

if ($detail) {
    foreach ($detail as $rel => $pack) {
        echo "===== {$rel} =====\n";
        foreach ($pack['runs'] as $run => $lineNo) {
            $c = $pack['ctx'][$run] ?? '';
            if (mb_strlen($c) > 150) {
                $c = mb_substr($c, 0, 150) . '…';
            }
            echo 'L' . $lineNo . "\t" . $run . "\t⟪ " . $c . " ⟫\n";
        }
        echo "\n";
    }
    exit(0);
}

printf("%-22s %s\n", 'FILE', 'MISSING');
foreach ($report as $rel => $n) {
    printf("%-22s %d\n", $rel, $n);
}
printf("%-22s %d\n", 'TOTAL', $totalMissing);
