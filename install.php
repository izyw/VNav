<?php
/**
 * 一次性安装向导。装完请删除本文件或改名。
 *
 * 双语：界面语言在页面顶部选（默认中文，第二项 English），选中的这一项
 * 会写进 settings.site_lang，成为整站的默认界面语言；访客之后还能用
 * ?lang=en / ?lang=zh 自己切。
 */
declare(strict_types=1);
define('HP_ROOT', __DIR__);

// 装完就别再暴露安装向导：已安装直接 404，连页面都不渲染。
// 包里仍保留本文件供首次安装；生产环境也可直接删掉它。
if (is_file(__DIR__ . '/inc/config.php')) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/inc/compress.php';
require __DIR__ . '/inc/schema.php';
require __DIR__ . '/inc/i18n.php';

hp_compress_start(6);

/* 安装页还没有数据库，语言的三个来源都取不到 setting()：
   URL > 表单 > cookie > 中文。 */
$lang = '';
if (isset($_GET['lang'])) {
    $lang = hp_lang_valid((string)$_GET['lang']);
} elseif (isset($_POST['lang'])) {
    $lang = hp_lang_valid((string)$_POST['lang']);
}
if ($lang === '' && isset($_COOKIE[HP_LANG_COOKIE])) {
    $lang = hp_lang_valid((string)$_COOKIE[HP_LANG_COOKIE]);
}
if ($lang === '') {
    $lang = 'zh';
}
$EN = $lang === 'en';

/** 双语取词：$T('中文', 'English') */
$T = static function (string $zh, string $en) use ($EN): string {
    return $EN ? $en : $zh;
};

$cfgFile = __DIR__ . '/inc/config.php';
$exists  = is_file($cfgFile);
$msg = '';
$err = '';

// 已安装则硬拒绝：否则任何人重跑本页面都能重置管理员账号密码。
// 光靠页面提示「建议先备份」拦不住真正的滥用，必须是服务端拦截。
$locked = $exists;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $locked) {
    $err = $T(
        '检测到已安装（inc/config.php 存在），安装程序已锁定。如需重装，请先手动删除 inc/config.php 与 data/home.db。',
        'This site is already installed (inc/config.php exists), so the installer is locked. To reinstall, delete inc/config.php and data/home.db first.'
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    $user  = trim($_POST['user'] ?? 'admin');
    $pass  = (string)($_POST['pass'] ?? '');
    $title = trim($_POST['site_title'] ?? 'Vnav');
    // 单人 / 多人模式：安装时就得选，默认多人（与老版本行为一致）。
    $mode  = (string)($_POST['site_mode'] ?? 'multi');
    if ($mode !== 'single' && $mode !== 'multi') {
        $mode = 'multi';
    }

    if ($user === '' || strlen($pass) < 8) {
        $err = $T('账号不能为空，密码至少 8 位。', 'Username cannot be empty, and the password must be at least 8 characters.');
    } else {
        $dbPath = __DIR__ . '/data/home.db';
        if (!is_dir(__DIR__ . '/data')) {
            @mkdir(__DIR__ . '/data', 0775, true);
        }
        // icons 提前建好：压缩包里带的是空目录，某些解压工具会把它丢掉，
        // 这里兜一层。MetaFetcher 自己也会在写入时补建，双保险。
        if (!is_dir(__DIR__ . '/data/icons')) {
            @mkdir(__DIR__ . '/data/icons', 0775, true);
        }
        try {
            $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA journal_mode=WAL');
            hp_install_schema($pdo);

            /* 默认链接库：11 个分组、73 条站点（见 inc/seed.php）。
               只在 links 为空时灌 —— 带着自己的 home.db 来装的人不会被覆盖。
               失败不算安装失败：没有默认数据只是首页空着，站点本身是好的。
               英文安装时分组名跟着译（站点标题是品牌名，保持原样）。 */
            $seedMsg = '';
            try {
                require_once __DIR__ . '/inc/seed.php';
                $seed = hp_seed_apply($pdo, $lang);
                if (!$seed['skipped']) {
                    $seedMsg = $T(
                        '已导入 ' . $seed['groups'] . ' 个分组、' . $seed['links'] . ' 条常用站点（图标请在后台「图标」页点一次「补图标」抓取）。',
                        'Imported ' . $seed['groups'] . ' groups and ' . $seed['links'] . ' links. Fetch their icons from the admin page with one click.'
                    );
                }
            } catch (Throwable $e) {
                $seedMsg = $T('默认数据导入失败（不影响使用）：', 'Could not import the starter data (the site still works): ') . $e->getMessage();
            }

            if ($title !== '') {
                /* 必须是 upsert：全新安装时 settings 表刚建好、还是空的，
                   用 UPDATE 会命中 0 行 —— 站长填的标题被静默丢弃，
                   装完永远显示默认值。（site_mode 那行早就是 upsert 了。） */
                $pdo->prepare('INSERT INTO settings(user_id, k, v) VALUES(0, ?, ?)
                               ON CONFLICT(user_id, k) DO UPDATE SET v = excluded.v')
                    ->execute(['site_title', $title]);
            }
            // 模式选择覆盖 hp_seed_settings 写入的默认值。
            // 用 INSERT OR REPLACE 而非只 UPDATE：老库升级路径可能没有这一行。
            $pdo->prepare('INSERT INTO settings(user_id, k, v) VALUES(0, ?, ?)
                           ON CONFLICT(user_id, k) DO UPDATE SET v = excluded.v')
                ->execute(['site_mode', $mode]);
            // 界面语言：安装时选的这一项就是整站默认
            $pdo->prepare('INSERT INTO settings(user_id, k, v) VALUES(0, ?, ?)
                           ON CONFLICT(user_id, k) DO UPDATE SET v = excluded.v')
                ->execute(['site_lang', $lang]);

            $tpl = file_get_contents(__DIR__ . '/inc/config.sample.php');
            $tpl = str_replace(
                ["'secret'   => '',", "'admin_user' => 'admin',", "'admin_pass' => '',"],
                [
                    "'secret'   => '" . bin2hex(random_bytes(24)) . "',",
                    "'admin_user' => '" . addslashes($user) . "',",
                    "'admin_pass' => '" . addslashes(password_hash($pass, PASSWORD_BCRYPT, ['cost' => 11])) . "',",
                ],
                $tpl
            );
            // 生产默认关掉 debug
            $tpl = str_replace("'debug'    => false,", "'debug'    => false,", $tpl);
            file_put_contents($cfgFile, $tpl);

            /* 登录只认 users 表（见 login.php 的 password_verify），
               config.php 里那对 admin_user / admin_pass 从 v6 起就不参与校验，
               只留给「老库升级时导入首个管理员」用。以前这里只写配置不写 users，
               而 hp_install_schema 又只建表 —— 新建的库 users 是空的，
               装完拿什么密码都进不去。这里把表单填的账号真正落到 users；
               已存在同名账号（比如带了自己本机的 home.db）就更新密码，
               免得用户以为填了新密码却只能用旧密码登。 */
            $pdo->prepare(
                'INSERT INTO users(username, pass_hash, role, created_at) VALUES(?, ?, ?, ?)
                 ON CONFLICT(username) DO UPDATE SET pass_hash = excluded.pass_hash, role = excluded.role'
            )->execute([
                $user,
                password_hash($pass, PASSWORD_BCRYPT, ['cost' => 11]),
                'admin',
                date('Y-m-d H:i:s'),
            ]);

            $msg = $T('安装完成！当前为', 'Installation complete. Mode: ')
                 . '<strong>' . ($mode === 'single'
                        ? $T('单人模式', 'Single-user')
                        : $T('多人模式', 'Multi-user'))
                 . '</strong>'
                 . $T('（可在后台「模式切换」里随时改）。请立刻删除 install.php，然后进入主页。',
                     ' (you can change this later under “Switch mode”). Now delete install.php and open your site.')
                 . ($seedMsg !== '' ? ' ' . $seedMsg : '');
        } catch (Throwable $e) {
            $err = $T('安装失败：', 'Installation failed: ') . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $EN ? 'en' : 'zh-CN' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $T('安装', 'Install') ?> · Vnav</title>
<style>
:root{--bg:#14111c;--panel:#1e1a28;--line:#332c44;--text:#f2eee7;--dim:#a9a1b8;--accent:#f0b429}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;
  background:radial-gradient(120% 90% at 15% 0%,#2a2140 0%,#14111c 55%,#0e0b14 100%);
  color:var(--text);font:16px/1.6 "Instrument Sans","PingFang SC","Microsoft YaHei",sans-serif}
.card{width:100%;max-width:460px;background:var(--panel);border:1px solid var(--line);
  border-radius:20px;padding:32px;box-shadow:0 24px 60px -20px #000}
h1{font-size:26px;margin:0 0 6px;letter-spacing:-.02em}
p.sub{color:var(--dim);margin:0 0 24px;font-size:14px}
label{display:block;font-size:13px;color:var(--dim);margin:16px 0 6px;font-weight:600;letter-spacing:.02em}
input{width:100%;min-height:46px;padding:10px 14px;border-radius:11px;border:1px solid var(--line);
  background:#171320;color:var(--text);font-size:16px}
input:focus{outline:2px solid var(--accent);outline-offset:1px;border-color:transparent}
button{width:100%;min-height:48px;margin-top:26px;border:0;border-radius:12px;cursor:pointer;
  background:linear-gradient(180deg,var(--accent),#d99a10);color:#2a1c00;font-size:16px;font-weight:700}
button:hover{filter:brightness(1.06)}
.ok,.bad{padding:12px 14px;border-radius:11px;font-size:14px;margin-bottom:16px}
.ok{background:#12351f;color:#8fe6ab;border:1px solid #1f5c33}
.bad{background:#3a1420;color:#ff9db0;border:1px solid #6b2334}
code{background:#0e0b14;padding:2px 6px;border-radius:5px;font-size:13px}
a{color:var(--accent)}
.mode-opts{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:6px}
.mode-opt{position:relative;display:block;padding:12px 12px 12px 14px;border:1px solid var(--line);
  border-radius:12px;cursor:pointer;background:#171320;transition:border-color .15s,background .15s}
.mode-opt:hover{border-color:#6b5c8f}
.mode-opt input{position:absolute;opacity:0;width:1px;min-height:1px}
.mode-opt:has(input:checked){border-color:var(--accent);background:#241d12}
.mode-opt b{display:block;font-size:14px;color:var(--text);margin-bottom:3px}
.mode-opt small{display:block;font-size:11.5px;line-height:1.45;color:var(--dim)}
.mode-opt input:focus-visible~b{outline:2px solid var(--accent);outline-offset:2px}
/* 语言切换：两颗并排的小胶囊，第一项中文（默认），第二项 English */
.lang-switch{display:flex;gap:8px;margin:0 0 20px}
.lang-opt{flex:1;text-align:center;padding:8px 10px;border:1px solid var(--line);border-radius:10px;
  font-size:13.5px;font-weight:600;color:var(--dim);text-decoration:none;background:#171320;
  transition:border-color .15s,color .15s,background .15s}
.lang-opt:hover{border-color:#6b5c8f;color:var(--text)}
.lang-opt.is-on{border-color:var(--accent);background:#241d12;color:var(--text)}
</style>
</head>
<body>
<div class="card">
  <?php if (!$msg): ?>
  <div class="lang-switch" role="group" aria-label="<?= $T('界面语言', 'Interface language') ?>">
    <a class="lang-opt<?= $EN ? '' : ' is-on' ?>" href="?lang=zh" hreflang="zh-CN">中文</a>
    <a class="lang-opt<?= $EN ? ' is-on' : '' ?>" href="?lang=en" hreflang="en">English</a>
  </div>
  <?php endif; ?>

  <h1><?= $T('安装 Vnav', 'Install Vnav') ?></h1>
  <p class="sub"><?= $T('创建数据库与管理员账号，只需一次。', 'Create the database and your admin account. Takes about a minute.') ?></p>
  <?php if ($msg): ?>
    <div class="ok"><?= $msg /* 自带 <strong>，其余部分已在上面按语言拼好 */ ?></div>
    <p><a href="index.php">→ <?= $T('打开主页', 'Open the home page') ?></a>　<a href="login.php">→ <?= $T('后台登录', 'Admin sign-in') ?></a></p>
  <?php elseif ($locked): ?>
    <?php if ($err): ?><div class="bad"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <div class="bad"><?= $T('检测到', 'Found') ?> <code>inc/config.php</code><?= $T('已存在，安装程序已锁定。', ' — the installer is locked.') ?></div>
    <p><?= $T('站点已经在运行，直接进入即可：', 'Your site is already running. Go straight in:') ?></p>
    <p><a href="index.php">→ <?= $T('打开主页', 'Open the home page') ?></a>　<a href="login.php">→ <?= $T('后台登录', 'Admin sign-in') ?></a></p>
    <p class="sub" style="margin-top:22px"><?= $T('确实要重装，请先删除这两个：', 'To reinstall, delete these two files first:') ?>
      <code>inc/config.php</code>、<code>data/home.db</code>。</p>
  <?php else: ?>
    <?php if ($err): ?><div class="bad"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <label><?= $T('使用模式', 'Usage mode') ?></label>
      <div class="mode-opts" role="radiogroup" aria-label="<?= $T('使用模式', 'Usage mode') ?>">
        <label class="mode-opt">
          <input type="radio" name="site_mode" value="multi" checked>
          <b><?= $T('多人模式', 'Multi-user') ?></b>
          <small><?= $T('开放注册，每人一个账号，链接各自独立', 'Open sign-up: one account each, separate links') ?></small>
        </label>
        <label class="mode-opt">
          <input type="radio" name="site_mode" value="single">
          <b><?= $T('单人模式', 'Single-user') ?></b>
          <small><?= $T('自己用：不开放注册、链接免登录可见', 'Just for you: no sign-up, links public') ?></small>
        </label>
      </div>
      <label for="site_title"><?= $T('主页标题', 'Site title') ?></label>
      <input id="site_title" name="site_title" value="Vnav">
      <label for="user"><?= $T('管理员账号', 'Admin username') ?></label>
      <input id="user" name="user" value="admin" autocomplete="username" required>
      <label for="pass"><?= $T('密码（至少 8 位）', 'Password (at least 8 characters)') ?></label>
      <input id="pass" name="pass" type="password" autocomplete="new-password" minlength="8" required>
      <button type="submit"><?= $T('开始安装', 'Install now') ?></button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
