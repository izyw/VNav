#!/usr/bin/env bash
# VNav 功能回归测试。出包前必跑。
#
# 覆盖：add_many 正常/去重/非法协议/隐藏与分组/跳过行号/空数组/超限/
#       无 CSRF/游客/会话过期，bulk hide+show 落库，以及批量粘贴的
#       逐行覆盖 UI 用例（有 Playwright 时自动跑）。
#       性能预算护栏（设 BUDGET_URL 时顺带跑 tools/perf-budget.php）。
#
# 用法：bash tools/smoke-test.sh
# 可选：PHP_BIN=... PORT=... NO_UI=1 bash tools/smoke-test.sh
#
# 测试只碰本地 data/home.db 的副本；退出时无条件还原。
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="${PHP_BIN:-C:/Users/lenovo/php-portable/php83/php.exe}"
PORT="${PORT:-8899}"
BASE="http://127.0.0.1:${PORT}"
DB="${ROOT}/data/home.db"
BAK="${ROOT}/data/.home.db.smoke-bak"
BOOT="${ROOT}/_test_boot.php"
TMP="$(mktemp -d)"
PASS=0
FAIL=0
SRV_PID=''

cleanup() {
  [ -n "${SRV_PID}" ] && kill "${SRV_PID}" 2>/dev/null
  if [ -f "${BAK}" ]; then cp -f "${BAK}" "${DB}"; rm -f "${BAK}"; fi
  rm -f "${BOOT}"
  rm -rf "${TMP}"
}
trap cleanup EXIT

say() { printf '%s\n' "$*"; }
pass() { PASS=$((PASS + 1)); say "  PASS  $1"; }
fail() { FAIL=$((FAIL + 1)); say "  FAIL  $1"; }

# jq <path>：从 stdin 的 JSON 取标量，例如 skipped.0.line
jq() {
  "${PHP_BIN}" -r '$d=json_decode(stream_get_contents(STDIN),true);foreach(explode(".",$argv[1]) as $k){$d=(is_array($d)&&array_key_exists($k,$d))?$d[$k]:null;}echo is_scalar($d)?$d:"";' "$1"
}
eq() { # eq <名称> <实际> <期望>
  if [ "$2" = "$3" ]; then pass "$1"; else fail "$1（实际=$2，期望=$3）"; fi
}
has() { # has <名称> <实际>：要求非空
  if [ -n "$2" ]; then pass "$1"; else fail "$1（实际为空）"; fi
}
post() { # post <cookie文件|-> <csrf|-> <json>
  local ck="$1" csrf="$2" payload="$3"
  local args=(-s -H 'Content-Type: application/json')
  [ "$ck" != '-' ] && args+=(-b "$ck")
  [ "$csrf" != '-' ] && args+=(-H "X-CSRF: ${csrf}")
  curl "${args[@]}" -d "$payload" "${BASE}/api.php"
}

say "== VNav 功能回归测试 =="
cp -f "${DB}" "${BAK}" || { say "备份数据库失败"; exit 2; }

cat > "${BOOT}" <<'PHP'
<?php
define('HP_ROOT', __DIR__);
require __DIR__ . '/inc/boot.php';
session_boot();
$_SESSION['uid'] = 1;
$_SESSION['logged_at'] = (($_GET['old'] ?? '') === '1') ? time() - 31 * 86400 : time();
$_SESSION['csrf'] = 'smokecsrf';
echo 'ok';
PHP

cd "${ROOT}"
"${PHP_BIN}" -S "127.0.0.1:${PORT}" > "${TMP}/server.log" 2>&1 &
SRV_PID=$!
ready=0
for _ in $(seq 1 40); do
  if curl -sf -c "${TMP}/cookies.txt" "${BASE}/_test_boot.php" > "${TMP}/boot.txt" 2>/dev/null; then ready=1; break; fi
  sleep 0.25
done
[ "${ready}" = 1 ] || { say "本地服务器没起来：${TMP}/server.log"; exit 2; }
eq '会话引导' "$(cat "${TMP}/boot.txt")" 'ok'

say "-- add_many --"
R1=$(post "${TMP}/cookies.txt" smokecsrf '{"action":"add_many","items":[
 {"url":"https://smoke-a.example.com","title":"Smoke A","line":1,"raw":"https://smoke-a.example.com"},
 {"url":"ftp://bad.example","title":"Bad","line":2,"raw":"ftp://bad.example"},
 {"url":"https://smoke-a.example.com","title":"Dup","line":3,"raw":"https://smoke-a.example.com"},
 {"url":"https://smoke-b.example.com","title":"Smoke B","hidden":1,"group_id":99999,"line":4,"raw":"https://smoke-b.example.com"}
]}')
eq '正常+跳过：added'   "$(printf '%s' "$R1" | jq added)" '2'
eq '跳过行号：非法协议' "$(printf '%s' "$R1" | jq skipped.0.line)" '2'
eq '跳过行号：重复'     "$(printf '%s' "$R1" | jq skipped.1.line)" '3'
eq '非法分组归未分组'   "$(printf '%s' "$R1" | jq links.1.group_id)" '0'
eq '隐藏落库（响应）'   "$(printf '%s' "$R1" | jq links.1.hidden)" '1'
ID_A=$(printf '%s' "$R1" | jq links.0.id)
ID_B=$(printf '%s' "$R1" | jq links.1.id)
HIDDEN_DB=$("${PHP_BIN}" -r '$d=new PDO("sqlite:data/home.db");echo $d->query("SELECT hidden FROM links WHERE id='"${ID_B}"'")->fetchColumn();')
eq '隐藏落库（数据库）' "${HIDDEN_DB}" '1'

R2=$(post "${TMP}/cookies.txt" smokecsrf '{"action":"add_many","items":[]}')
has '空数组被拒' "$(printf '%s' "$R2" | jq error)"
R3=$(post "${TMP}/cookies.txt" - '{"action":"add_many","items":[{"url":"https://x.example"}]}')
has '无 CSRF 被拒' "$(printf '%s' "$R3" | jq error)"
R4=$(post - smokecsrf '{"action":"add_many","items":[{"url":"https://x.example"}]}')
has '游客被拒' "$(printf '%s' "$R4" | jq error)"
OVER=$("${PHP_BIN}" -r '$a=[];for($i=0;$i<101;$i++)$a[]=["url"=>"https://over'"$$"'_".$i.".example.com","title"=>"T"];echo json_encode(["action"=>"add_many","items"=>$a]);')
R5=$(post "${TMP}/cookies.txt" smokecsrf "${OVER}")
has '超过 100 条被拒' "$(printf '%s' "$R5" | jq error)"

say "-- bulk hide / show --"
R6=$(post "${TMP}/cookies.txt" smokecsrf "{\"action\":\"bulk\",\"op\":\"hide\",\"ids\":[${ID_A},${ID_B}]}")
eq '批量隐藏 affected' "$(printf '%s' "$R6" | jq affected)" '2'
HIDDEN2=$("${PHP_BIN}" -r '$d=new PDO("sqlite:data/home.db");echo $d->query("SELECT GROUP_CONCAT(hidden) FROM links WHERE id IN ('"${ID_A}"','"${ID_B}"') ORDER BY id")->fetchColumn();')
eq '批量隐藏落库' "${HIDDEN2}" '1,1'
R7=$(post "${TMP}/cookies.txt" smokecsrf "{\"action\":\"bulk\",\"op\":\"show\",\"ids\":[${ID_A}]}")
eq '批量取消隐藏 affected' "$(printf '%s' "$R7" | jq affected)" '1'
SHOWN=$("${PHP_BIN}" -r '$d=new PDO("sqlite:data/home.db");echo $d->query("SELECT hidden FROM links WHERE id='"${ID_A}"'")->fetchColumn();')
eq '批量取消隐藏落库' "${SHOWN}" '0'

say "-- 会话绝对有效期 --"
curl -sf -c "${TMP}/old-cookies.txt" "${BASE}/_test_boot.php?old=1" > /dev/null 2>&1
R8=$(post "${TMP}/old-cookies.txt" smokecsrf '{"action":"add_many","items":[{"url":"https://expired.example.com"}]}')
has '31 天前的登录被拒' "$(printf '%s' "$R8" | jq error)"

say "-- 批量粘贴逐行覆盖 UI --"
if [ "${NO_UI:-0}" = 1 ]; then
  say "  SKIP  已设 NO_UI=1"
else
  if node "${ROOT}/tools/many-ui-test.mjs" "${BASE}/" > "${TMP}/ui.log" 2>&1; then
    sed 's/^/  /' "${TMP}/ui.log"
    pass '逐行覆盖 UI 用例'
  else
    sed 's/^/  /' "${TMP}/ui.log"
    fail '逐行覆盖 UI 用例'
  fi
fi

say "-- 性能预算护栏 --"
if [ -n "${BUDGET_URL:-}" ]; then
  if "${PHP_BIN}" "${ROOT}/tools/perf-budget.php" --url="${BUDGET_URL}" > "${TMP}/budget.log" 2>&1; then
    pass '性能预算护栏'
  else
    sed 's/^/  /' "${TMP}/budget.log"
    fail '性能预算护栏'
  fi
else
  say '  SKIP  未设 BUDGET_URL（示例：BUDGET_URL=https://home.000018.xyz/ bash tools/smoke-test.sh）'
fi

say "-- 汇总 --"
say "通过 ${PASS}，失败 ${FAIL}"
[ "${FAIL}" = 0 ]
