/**
 * 批量粘贴「逐行覆盖」回归用例（真实浏览器）。
 * 由 tools/smoke-test.sh 调用；也可单独跑：node tools/many-ui-test.mjs http://127.0.0.1:8899/
 *
 * 专测静态检查抓不到的交互缺陷：改过的标题/分组/隐藏，在 textarea
 * 增删一行之后必须还在；把该行删掉再加回来，必须回到默认值。
 */
import { chromium } from 'file:///C:/Users/lenovo/AppData/Local/npm-cache/_npx/705bc6b22212b352/node_modules/playwright/index.mjs';

const URL = process.argv[2] || 'http://127.0.0.1:8899/';
const EXE = 'C:/Users/lenovo/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe';
let pass = 0;
let fail = 0;
const check = (name, cond) => {
  console.log((cond ? 'PASS  ' : 'FAIL  ') + name);
  cond ? pass++ : fail++;
};

const browser = await chromium.launch({ executablePath: EXE });
try {
  const page = await browser.newPage();
  await page.goto(URL, { waitUntil: 'load' });
  // 游客只读态会把浮层 display:none；这里只验交互逻辑，不受只读样式干扰。
  await page.addStyleTag({ content: '#pasteBox,#pasteScrim{display:block !important}' });
  await page.evaluate(() => {
    document.getElementById('pasteBox').hidden = false;
    document.querySelector('.paste-scrim').hidden = false;
  });
  await page.click('[data-paste-tab="many"]');

  // 多人模式下页面不输出 pHidden；补一个只为让逐行隐藏控件出现。
  if (!await page.locator('#pHidden').count()) {
    await page.evaluate(() => {
      const cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.id = 'pHidden';
      document.getElementById('pasteForm').appendChild(cb);
    });
  }
  const ta = '#pManyUrls';
  const two = 'https://ui-a.example.com\nhttps://ui-b.example.com';
  const three = two + '\nhttps://ui-c.example.com';
  await page.fill(ta, two);
  let rows = page.locator('.paste-many-row:not(.is-invalid)');
  check('两行均可添加', await rows.count() === 2);

  const first = rows.nth(0);
  await first.locator('.pmrow-title').fill('改过的名字');
  const group = first.locator('select');
  if (await group.locator('option').count() > 1) await group.selectOption({ index: 1 });
  const groupVal = await group.inputValue();
  const eye = first.locator('.pmrow-eye');
  let eyeWas = false;
  if (await eye.count()) {
    eyeWas = await eye.evaluate(el => el.classList.contains('is-on'));
    await eye.click();
  }

  await page.fill(ta, three);
  rows = page.locator('.paste-many-row:not(.is-invalid)');
  check('追加一行后仍解析出三行', await rows.count() === 3);
  const after = rows.nth(0);
  check('标题覆盖保留', await after.locator('.pmrow-title').inputValue() === '改过的名字');
  check('分组覆盖保留', await after.locator('select').inputValue() === groupVal);
  if (eyeWas !== null && await after.locator('.pmrow-eye').count()) {
    const eyeNow = await after.locator('.pmrow-eye').evaluate(el => el.classList.contains('is-on'));
    check('隐藏覆盖保留', eyeNow === !eyeWas);
  }

  await rows.nth(0).locator('.pmrow-x').click();
  const removedText = await page.inputValue(ta);
  check('移除行时同步删掉文本框那一行', !removedText.includes('ui-a.example.com'));
  await page.fill(ta, three);
  rows = page.locator('.paste-many-row:not(.is-invalid)');
  const reAdded = await rows.nth(0).locator('.pmrow-title').inputValue();
  check('删掉再加回来回到默认标题', reAdded !== '改过的名字');
} catch (e) {
  console.log('FAIL  用例执行异常：' + (e?.message || e));
  fail++;
} finally {
  await browser.close();
}
console.log('UI 用例：通过 ' + pass + '，失败 ' + fail);
process.exit(fail ? 1 : 0);
