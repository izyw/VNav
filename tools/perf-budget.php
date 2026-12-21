<?php
declare(strict_types=1);
/**
 * VNav 性能预算护栏（本地 CLI，只读；只发 GET，不写库、不改文件）。
 *
 * 用法：
 *   php tools/perf-budget.php [--url=https://home.000018.xyz/] [--json]
 * 退出码：0 全 PASS；1 有 FAIL；2 网络/参数错误。
 *
 * 测量口径：直接以"线上真实传的字节"计（请求带 Accept-Encoding: br, gzip，
 * 不解码、不套 gzip，所以 strlen(body) 就是浏览器收到的字节数）。
 * 阈值集中在 $BUDGET，基线见 .artifacts/perf-baseline-2026-12-21.md（按基线 +10% 取整）。
 */

$opts = getopt('', ['url:', 'json', 'help']);
if (isset($opts['help'])) {
    fwrite(STDOUT, "Usage: php tools/perf-budget.php [--url=https://home.000018.xyz/] [--json]\n");
    exit(0);
}
$URL = $opts['url'] ?? 'https://home.000018.xyz/';
$AS_JSON = isset($opts['json']);

/* ---- 预算阈值（基线 + 约 10%）---- */
$BUDGET = [
    'html_br_max'        => 30000,   // 首页 HTML 压缩后字节
    'css_br_max'         => 78000,   // 阻塞 CSS 合计（基线 70,160）
    'js_br_max'          => 70000,   // defer JS 合计（基线 62,775）
    'app_js_br_max'      => 42000,   // 单个 app.js（基线 38,597）
    'sprite_webp_max'    => 75000,   // 图标雪碧图 webp（基线 68,568）
    'ext_img_max'        => 0,       // 跨域 <img> 数（阶段 1 后为 0；基线曾 6）
    'inline_script_max'  => 6500,    // 内联 <script> 合计（基线 5,310）
    'img_missing_wh_max' => 0,       // 缺 width/height 的 <img> 数
];

function fetch_raw(string $url, string $accept = 'br, gzip'): array
{
    $ch = curl_init($url);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER    => true,
        CURLOPT_FOLLOWLOCATION    => true,
        CURLOPT_MAXREDIRS         => 4,
        CURLOPT_TIMEOUT           => 25,
        CURLOPT_CONNECTTIMEOUT    => 8,
        CURLOPT_HTTP_CONTENT_DECODING => false, // 保持原始压缩字节，不自动解码
        CURLOPT_HTTPHEADER        => ['Accept-Encoding: ' . $accept, 'User-Agent: vnav-perf-budget/1.0'],
        CURLOPT_HEADERFUNCTION    => static function ($ch, string $line) use (&$headers): int {
            $len = strlen($line);
            $p = strpos($line, ':');
            if ($p !== false) {
                $headers[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
            } elseif (preg_match('~^HTTP/~', $line)) {
                $headers = []; // 重定向后重新计
            }
            return $len;
        },
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        return ['code' => 0, 'encoding' => '', 'bytes' => 0, 'body' => '', 'err' => $err];
    }
    return [
        'code'     => $code,
        'encoding' => strtolower($headers['content-encoding'] ?? ''),
        'bytes'    => strlen($body),
        'body'     => $body,
        'err'      => '',
    ];
}

function abs_url(string $base, string $href): string
{
    if (preg_match('~^https?://~i', $href)) {
        return $href;
    }
    $p = parse_url($base);
    $scheme = $p['scheme'] ?? 'https';
    $host = $p['host'] ?? '';
    $port = isset($p['port']) ? ':' . $p['port'] : '';
    if (str_starts_with($href, '//')) {
        return $scheme . ':' . $href;
    }
    $path = $p['path'] ?? '/';
    if (str_starts_with($href, '/')) {
        return $scheme . '://' . $host . $port . $href;
    }
    $dir = rtrim(substr($path, 0, (int)strrpos($path, '/') + 1), '/');
    $out = [];
    foreach (explode('/', $dir . '/' . $href) as $seg) {
        if ($seg === '' && $out) {
            continue;
        }
        if ($seg === '.') {
            continue;
        }
        if ($seg === '..') {
            array_pop($out);
            continue;
        }
        $out[] = $seg;
    }
    return $scheme . '://' . $host . $port . '/' . ltrim(implode('/', $out), '/');
}

function host_of(string $url): string
{
    return strtolower((string)parse_url($url, PHP_URL_HOST));
}

$baseHost = host_of($URL);
$home = fetch_raw($URL);
if ($home['code'] < 200 || $home['code'] >= 300 || $home['body'] === '') {
    fwrite(STDERR, "无法获取首页：HTTP {$home['code']} {$home['err']}\n");
    exit(2);
}
$html = $home['body']; // 原始压缩字节流（先当二进制）
if ($home['encoding'] === 'br' && function_exists('brotli_uncompress')) {
    $html = (string)brotli_uncompress($html);
} elseif ($home['encoding'] === 'br') {
    // 本机 PHP 没有 brotli 扩展：字节数已按 br 记下（上面 $home['bytes']），
    // 另取一份 gzip 版本的 HTML 只用于解析资源标签，不参与计量。
    $gzHome = fetch_raw($URL, 'gzip');
    $html = (string)@gzdecode($gzHome['body']);
} elseif ($home['encoding'] === 'gzip') {
    $html = (string)@gzdecode($html);
}
if ($html === '' || $html === false) {
    fwrite(STDERR, "首页 HTML 解码失败，无法解析资源清单\n");
    exit(2);
}

$results = [];
$check = static function (string $name, int $actual, int $max, string $unit = 'B', string $note = '') use (&$results): void {
    $ok = $actual <= $max;
    $results[] = ['name' => $name, 'ok' => $ok, 'actual' => $actual, 'max' => $max, 'unit' => $unit, 'note' => $note];
};

/* ---- 1. 首页 HTML 压缩后字节 ---- */
$check('首页 HTML 压缩后', $home['bytes'], $BUDGET['html_br_max'], 'B', 'encoding=' . ($home['encoding'] !== '' ? $home['encoding'] : 'identity'));

/* ---- 2. 资源清单 ---- */
$css = [];
$deferJs = [];
$blockJs = [];
$inlineJs = 0;
if (preg_match_all('~<link\b[^>]*>~i', $html, $m)) {
    foreach ($m[0] as $tag) {
        if (!preg_match('~\brel=["\']?([^"\'\s>]+)~i', $tag, $rm) || strtolower($rm[1]) !== 'stylesheet') {
            continue;
        }
        if (preg_match('~\bmedia=["\']([^"\']+)~i', $tag, $mm) && stripos($mm[1], 'print') !== false) {
            continue; // media=print 的异步 CSS 不计入阻塞
        }
        if (preg_match('~\bhref=["\']([^"\']+)~i', $tag, $hm)) {
            $css[] = abs_url($URL, html_entity_decode($hm[1], ENT_QUOTES));
        }
    }
}
if (preg_match_all('~<script\b([^>]*)>(.*?)</script>~is', $html, $m, PREG_SET_ORDER)) {
    foreach ($m as $sm) {
        $attrs = $sm[1];
        $hasSrc = preg_match('~\bsrc=["\']([^"\']+)~i', $attrs, $srcm);
        if ($hasSrc) {
            $src = abs_url($URL, html_entity_decode($srcm[1], ENT_QUOTES));
            if (preg_match('~\b(defer|async)\b~i', $attrs)) {
                $deferJs[] = $src;
            } else {
                $blockJs[] = $src;
            }
        } else {
            if (preg_match('~\btype=["\']([^"\']+)~i', $attrs, $tm) && stripos($tm[1], 'json') !== false) {
                continue; // JSON-LD 等数据块不算可执行脚本
            }
            $inlineJs += strlen($sm[2]);
        }
    }
}

$sizeOf = static function (string $url): array {
    $r = fetch_raw($url);
    return ['bytes' => $r['bytes'], 'code' => $r['code'], 'encoding' => $r['encoding']];
};

/* ---- 3. 阻塞 CSS ---- */
$cssTotal = 0;
$cssDetail = [];
foreach ($css as $u) {
    $s = $sizeOf($u);
    $cssTotal += $s['bytes'];
    $cssDetail[] = ['url' => $u, 'bytes' => $s['bytes'], 'encoding' => $s['encoding'], 'code' => $s['code']];
}
$check('阻塞 CSS 合计（' . count($css) . ' 个）', $cssTotal, $BUDGET['css_br_max'], 'B');

/* ---- 4. defer JS / 阻塞 JS ---- */
$jsTotal = 0;
$jsDetail = [];
foreach ($deferJs as $u) {
    $s = $sizeOf($u);
    $jsTotal += $s['bytes'];
    $jsDetail[] = ['url' => $u, 'bytes' => $s['bytes'], 'encoding' => $s['encoding'], 'code' => $s['code']];
}
$check('defer JS 合计（' . count($deferJs) . ' 个）', $jsTotal, $BUDGET['js_br_max'], 'B');
$check('阻塞 JS（无 defer/async）', count($blockJs), 0, '个');

foreach ($jsDetail as $d) {
    if (str_contains($d['url'], 'app.js')) {
        $check('app.js 单文件', $d['bytes'], $BUDGET['app_js_br_max'], 'B');
    }
}

/* ---- 5. 雪碧图 webp ---- */
$spriteUrl = '';
if (preg_match_all('~<link\b[^>]*\brel=["\']?preload["\']?[^>]*>~i', $html, $pm)) {
    foreach ($pm[0] as $tag) {
        if (preg_match('~\bas=["\']?image~i', $tag) && preg_match('~\bhref=["\']([^"\']+\.webp[^"\']*)~i', $tag, $hm)) {
            $spriteUrl = abs_url($URL, html_entity_decode($hm[1], ENT_QUOTES));
            break;
        }
    }
}
if ($spriteUrl === '') {
    $spriteUrl = abs_url($URL, 'assets/icons-sprite.v2.webp');
}
$sprite = $sizeOf($spriteUrl);
$check('雪碧图 webp', $sprite['bytes'], $BUDGET['sprite_webp_max'], 'B', 'code=' . $sprite['code']);

/* ---- 6. 内联 script ---- */
$check('内联 <script> 合计', $inlineJs, $BUDGET['inline_script_max'], 'B');

/* ---- 7. <img> 抽查：跨域 / 缺宽高 ---- */
$extImg = 0;
$missingWh = 0;
$imgTotal = 0;
if (preg_match_all('~<img\b[^>]*>~i', $html, $im)) {
    foreach ($im[0] as $tag) {
        $imgTotal++;
        if (preg_match('~\bsrc=["\'](https?://[^"\']+)~i', $tag, $sm) && host_of(html_entity_decode($sm[1], ENT_QUOTES)) !== $baseHost) {
            $extImg++;
        }
        $hasW = preg_match('~\bwidth=["\']?\d+~i', $tag);
        $hasH = preg_match('~\bheight=["\']?\d+~i', $tag);
        if (!$hasW || !$hasH) {
            $missingWh++;
        }
    }
}
$check('跨域 <img>', $extImg, $BUDGET['ext_img_max'], '个', '共 ' . $imgTotal . ' 张 <img>');
$check('<img> 缺 width/height', $missingWh, $BUDGET['img_missing_wh_max'], '个');

/* ---- 8. 资源版本号（同源 CSS/JS 必须 ?v= 或文件名含 vN）---- */
$noVer = [];
foreach (array_merge($css, $deferJs, $blockJs) as $u) {
    if (host_of($u) !== $baseHost) {
        continue;
    }
    $path = (string)parse_url($u, PHP_URL_PATH);
    $q = (string)parse_url($u, PHP_URL_QUERY);
    if (!preg_match('~(^|&)v=~', $q) && !preg_match('~\.v\d+\.~i', $path)) {
        $noVer[] = $u;
    }
}

$fail = 0;
foreach ($results as $r) {
    if (!$r['ok']) {
        $fail++;
    }
}

if ($AS_JSON) {
    $out = [
        'url' => $URL,
        'checks' => $results,
        'fail' => $fail,
        'css' => $cssDetail,
        'js' => $jsDetail,
        'sprite' => ['url' => $spriteUrl, 'bytes' => $sprite['bytes'], 'code' => $sprite['code']],
        'unversioned' => $noVer,
        'ext_img' => $extImg,
        'img_total' => $imgTotal,
    ];
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
    exit($fail > 0 ? 1 : 0);
}

echo "VNav 性能预算 · {$URL}\n";
foreach ($results as $r) {
    printf(
        "%s  %-28s %10s  %s %s%s\n",
        $r['ok'] ? 'PASS' : 'FAIL',
        $r['name'],
        number_format($r['actual']),
        $r['unit'] === 'B' ? '<=' : '<=',
        $r['unit'] === 'B' ? number_format($r['max']) . ' B' : number_format($r['max']) . ' ' . $r['unit'],
        $r['note'] !== '' ? '  (' . $r['note'] . ')' : ''
    );
}
foreach ($cssDetail as $d) {
    echo "  css  {$d['bytes']} B [{$d['encoding']}] {$d['url']}\n";
}
foreach ($jsDetail as $d) {
    echo "  js   {$d['bytes']} B [{$d['encoding']}] {$d['url']}\n";
}
if ($noVer) {
    echo "  WARN 未带版本号的资源（改后可能吃旧缓存）:\n";
    foreach ($noVer as $u) {
        echo "    - {$u}\n";
    }
}
echo '结果：' . (count($results) - $fail) . ' PASS / ' . $fail . " FAIL\n";
exit($fail > 0 ? 1 : 0);
