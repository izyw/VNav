<?php
/**
 * 界面语言（中文 / English）。
 *
 * 为什么是「词典 + 输出过滤」而不是把每处文案改成 t('key')：
 *   本站的文案是直接写在模板里的中文，散落在 index / admin / login 三个
 *   大文件和四个 JS 文件里，总数三千多条。全部改写成函数调用，等于把
 *   三个页面重写一遍，任何一处手误都是白屏；而且以后每次改文案还得
 *   同步去改 key。
 *
 *   这里反过来做：**源码继续用中文写**（作者读着顺、改着快），英文由
 *   inc/lang/en.php 这张「中文 → English」词典在输出时替换。
 *   代价是每条新文案都要在词典里补一行 —— tools/i18n-audit.php 会把
 *   漏掉的列出来，不会悄悄漏翻。
 *
 * 覆盖范围：
 *   - HTML 页面：整页输出缓冲里过滤（连内联 <script> 一起）；
 *   - JSON 接口：只翻 error / msg / message / hint / note 这几个「给人看的」
 *     字段，导出接口的数据一个字节都不动（翻了就等于破坏备份）；
 *   - 外部 JS：js-i18n.php 按语言吐一份翻好的，URL 里带 &l=en。
 *
 * 语言判定顺序：?lang= > cookie > 站点设置 site_lang（安装时选） > zh。
 */
declare(strict_types=1);
if (!defined('HP_ROOT')) { http_response_code(404); exit; }

const HP_LANG_COOKIE = 'vnav_lang';

/** 只认 zh / en 两个值，其他一律当没填 */
function hp_lang_valid(string $v): string
{
    $v = strtolower(trim($v));
    if ($v === 'en' || $v === 'en-us' || $v === 'en_us') {
        return 'en';
    }
    if ($v === 'zh' || $v === 'zh-cn' || $v === 'zh_cn') {
        return 'zh';
    }
    return '';
}

/**
 * 当前界面语言。
 * @return string 'zh' | 'en'
 */
function hp_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }

    // 1) URL 显式指定：顺便种 cookie，点完之后整站都跟着走
    if (isset($_GET['lang'])) {
        $q = hp_lang_valid((string)$_GET['lang']);
        if ($q !== '') {
            if (!headers_sent()) {
                setcookie(HP_LANG_COOKIE, $q, [
                    'expires'  => time() + 365 * 86400,
                    'path'     => '/',
                    'secure'   => (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
                                  || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            $_COOKIE[HP_LANG_COOKIE] = $q;
            return $lang = $q;
        }
    }

    // 2) 访客上一次的选择
    if (isset($_COOKIE[HP_LANG_COOKIE])) {
        $c = hp_lang_valid((string)$_COOKIE[HP_LANG_COOKIE]);
        if ($c !== '') {
            return $lang = $c;
        }
    }

    // 3) 站点默认值（安装时选的那一项）。没装库时 setting() 不存在，直接跳过 ——
    //    安装向导自己要能跑，不能被这里拖死。
    if (function_exists('setting')) {
        try {
            $s = hp_lang_valid(setting('site_lang', 'zh'));
            if ($s !== '') {
                return $lang = $s;
            }
        } catch (Throwable $e) {
            // 库还没建好：按中文走
        }
    }

    return $lang = 'zh';
}

/** <html lang="..."> 用的值 */
function hp_lang_attr(): string
{
    return hp_lang() === 'en' ? 'en' : 'zh-CN';
}

function hp_i18n_is_en(): bool
{
    return hp_lang() === 'en';
}

/** 中文 → English 词典。文件不存在时返回空表（等价于不翻译）。 */
function hp_i18n_dict(): array
{
    static $dict = null;
    if ($dict !== null) {
        return $dict;
    }
    $dict = [];
    $file = __DIR__ . '/lang/en.php';
    if (is_file($file)) {
        $arr = require $file;
        if (is_array($arr)) {
            $dict = $arr;
        }
    }
    return $dict;
}

/**
 * 把一段文本里的中文短语换成英文。
 * strtr() 的数组形式天然按「最长匹配」替换，所以「保存并关闭」不会被
 * 拆成「保存」+「并关闭」两次替换。
 */
function hp_i18n_text(string $s, ?string $lang = null): string
{
    if ($s === '') {
        return $s;
    }
    $isEn = $lang === null ? hp_i18n_is_en() : ($lang === 'en');
    if (!$isEn) {
        return $s;
    }
    $dict = hp_i18n_dict();
    if (!$dict) {
        return $s;
    }
    return strtr($s, $dict);
}

/**
 * 动态拼出来的句子（带变量的那种）。
 *
 * 词典按整句匹配，句子中间插了变量就匹配不上了 —— 「连续失败 3 次，
 * 已锁定 15 分钟」这种，只能在下笔的地方就把两种语言都写出来。
 * 用法：hp_t('已导入 %d 条', 'Imported %d links', $n)
 */
function hp_t(string $zh, string $en, ...$args): string
{
    $tpl = hp_i18n_is_en() ? $en : $zh;
    if (!$args) {
        return $tpl;
    }
    try {
        return vsprintf($tpl, $args);
    } catch (Throwable $e) {
        return $tpl;
    }
}

/* ===== 用户数据保护 =====
 *
 * 翻译是「整页 strtr」，而用户的书签标题、分组名、备注就在同一份 HTML 里。
 * 词典里只要有一个词同时是普通中文（百度 / 文档 / 时间），用户的标题就会
 * 被顺手改掉 —— 真的踩过：「百度一下，你就知道」变成「Baidu一下，你就知道」。
 *
 * 两条通道，都不需要改模板：
 *   1) 整词：h() 转义后登记。回调里只有当**整个文本节点**或**整个属性值**
 *      等于它时才保护 —— 所以 UI 里的「分组管理」不会被标题「分组」误判。
 *   2) 整块：hp_i18n_hold() 原样登记（页面里嵌的 JSON 数组）。够长，
 *      不可能撞上界面词，按子串整段保护。
 */

/** 登记一个「整词」数据（由 h() 自动调用，不必手写） */
function hp_i18n_data_mark(string $s): void
{
    if ($s === '' || !hp_i18n_is_en()) {
        return;
    }
    // 不含中文的（URL、纯英文标题）永远不可能被改写，省掉一次 strtr
    if (!preg_match('/\p{Han}/u', $s)) {
        return;
    }
    if (hp_i18n_text($s) === $s) {
        return; // 词典动不到它
    }
    $GLOBALS['__hp_data_words'][$s] = true;
}

/** 登记一段「原样保留」的数据块，返回原串（方便直接写在模板里） */
function hp_i18n_hold(string $s): string
{
    if ($s === '' || !hp_i18n_is_en() || hp_i18n_text($s) === $s) {
        return $s;
    }
    $GLOBALS['__hp_data_blobs'][] = $s;
    return $s;
}


/**
 * JSON 接口里给人看的字段才翻。
 * 刻意**不**碰其它字段：/api.php?action=export 吐的是整库数据，
 * 翻了就等于把用户的链接标题改成了英文，备份成了废纸。
 */
function hp_i18n_json(array $data): array
{
    if (!hp_i18n_is_en()) {
        return $data;
    }
    foreach (['error', 'msg', 'message', 'hint', 'note'] as $k) {
        if (isset($data[$k]) && is_string($data[$k]) && $data[$k] !== '') {
            $data[$k] = hp_i18n_text($data[$k]);
        }
    }
    return $data;
}

/**
 * JS 专用：只翻「引号里的内容」，注释原样保留。
 *
 * 为什么不直接把整份文件丢给 hp_i18n_text：注释里全是中文说明，逐词替换
 * 会得到「仅Sign in后加载」这种中英夹生的句子 —— 用户看不见，但任何人
 * 打开开发者工具或源码都会觉得这项目是半机翻的。只动字符串字面量，
 * 注释就保持作者写的中文，源码依旧可读。
 *
 * 匹配的是单/双引号与反引号包起来的片段（不含换行的普通引号形式）。
 * 即使正则把某段代码误当成字符串，替换也只影响其中的中文，不会改动
 * 任何 ASCII 语法 —— 所以不会把 JS 改坏。
 */
function hp_i18n_js(string $src, ?string $lang = null): string
{
    $isEn = $lang === null ? hp_i18n_is_en() : ($lang === 'en');
    if (!$isEn || $src === '' || !hp_i18n_dict()) {
        return $src;
    }
    $out = preg_replace_callback(
        '~"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'|`(?:[^`\\\\]|\\\\.)*`~s',
        static function (array $m): string {
            // 显式传 'en'：回调里不能再靠 hp_lang() 判一次（命令行 / 无反代
            // 理的环境下它可能解析成 zh，导致整段不翻）
            return hp_i18n_text($m[0], 'en');
        },
        $src
    );
    return $out ?? $src;
}

/**
 * 开启整页翻译缓冲。必须在 hp_compress_start() **之后**调用 ——
 * 输出缓冲是后进先出，晚开的先执行：翻译先拿到原始 HTML，压缩再拿
 * 翻译后的结果。反过来就变成对 gzip 二进制做字符串替换，页面直接废掉。
 */
function hp_i18n_start(): void
{
    if (!hp_i18n_is_en() || headers_sent()) {
        return;
    }
    if (!hp_i18n_dict()) {
        return;
    }
    ob_start(static function (string $buf): string {
        if ($buf === '' || strpos($buf, "\x1f\x8b") === 0) {
            return $buf; // 已经是压缩流（极端情况下被别处先压了）：原样放行
        }

        /* 所有要「原样保留」的片段都换成占位符：\x02 开头的控制字符不会
           出现在正常页面里，strtr 也不会碰它。翻译完统一还原。 */
        $hold = [];
        $ph = static function (string $s) use (&$hold): string {
            $k = "\x02HP" . count($hold) . "\x02";
            $hold[$k] = $s;
            return $k;
        };

        /* 1) HTML 注释：写给维护者看的，逐词替换会得到「<!-- === Sign in浮层 === -->」
              这种夹生句子，比保留中文更难看。 */
        $buf = preg_replace_callback(
            '~<!--.*?-->~s',
            static function (array $m) use (&$ph): string {
                return $ph($m[0]);
            },
            $buf
        ) ?? $buf;

        /* 1b) 内联 <script> / <style> 里的注释同理：那是给读代码的人看的。
               块注释和「独占一行的双斜杠注释」都保护起来 —— 网址里的双斜杠
               不在行首，不会被误判。 */
        $buf = preg_replace_callback(
            '~/\*.*?\*/~s',
            static function (array $m) use (&$ph): string {
                return $ph($m[0]);
            },
            $buf
        ) ?? $buf;
        $buf = preg_replace_callback(
            '~^[ \t]*//[^\n]*$~m',
            static function (array $m) use (&$ph): string {
                return $ph($m[0]);
            },
            $buf
        ) ?? $buf;

        /* 2) 用户数据：先整块（页面里嵌的 JSON 数组），再整词（表格单元格、
              卡片标题、属性值）。顺序不能反 —— 整词的占位符会把整块切碎。 */
        $blobs = $GLOBALS['__hp_data_blobs'] ?? [];
        if ($blobs) {
            $map = [];
            foreach ($blobs as $b) {
                if (!isset($map[$b])) {
                    $map[$b] = $ph($b);
                }
            }
            $buf = strtr($buf, $map);
        }

        $words = $GLOBALS['__hp_data_words'] ?? [];
        if ($words) {
            // 整个文本节点等于数据 → 保留；否则照常翻译（UI 文案不受影响）
            $buf = preg_replace_callback(
                '~>([^<>]{1,400})<~u',
                static function (array $m) use ($words, &$ph): string {
                    return isset($words[trim($m[1])]) ? '>' . $ph($m[1]) . '<' : $m[0];
                },
                $buf
            ) ?? $buf;
            // 整个属性值等于数据 → 保留（title / aria-label / data-* 都在这里）
            $buf = preg_replace_callback(
                '~="([^"<>]{1,400})"~u',
                static function (array $m) use ($words, &$ph): string {
                    return isset($words[trim($m[1])]) ? '="' . $ph($m[1]) . '"' : $m[0];
                },
                $buf
            ) ?? $buf;

            /* 3) 数据被拼进句子里的情况：aria-label="选择「百度一下，你就知道」"
                  这类，整节点匹配不上，只能按子串保护。为了不误伤界面词，这里
                  只用 3 个字以上的数据（标题、描述都在这个量级）——「分组」这种
                  两字数据仍旧走上面的整词通道，界面里的「分组管理」不受影响。 */
            $long = [];
            foreach ($words as $w => $_) {
                if (mb_strlen($w, 'UTF-8') >= 3) {
                    $long[$w] = true;
                }
            }
            if ($long) {
                $map = [];
                foreach ($long as $w => $_) {
                    $map[$w] = $ph($w);
                }
                $buf = strtr($buf, $map);
            }
        }

        $buf = hp_i18n_text($buf);

        /* 中文的「」翻成 “ ” 之后，英文词和引号会贴在一起：
           「回到「未分组」」→「go back to“Ungrouped”」。只在两处补空格 ——
           左引号前有英文、右引号后有英文；引号内侧不动，否则会变成
           「“ Ungrouped ”」。 */
        $buf = preg_replace(
            '/(?<=[A-Za-z0-9\)])(?=“)|(?<=”)(?=[A-Za-z0-9\(])/u',
            ' ',
            $buf
        ) ?? $buf;

        return $hold ? strtr($buf, $hold) : $buf;
    });
}
