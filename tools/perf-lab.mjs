#!/usr/bin/env node
// VNav 性能实验室基线：移动端节流（CPU 4x + Slow 4G）下测 FCP/LCP/CLS 与资源瀑布。
// 用法：node tools/perf-lab.mjs [--url=https://home.000018.xyz/] [--runs=3] [--no-throttle] [--json-out=<path>]
// 只读：不写库、不改任何文件（--json-out 除外）。
import { chromium } from 'file:///C:/Users/lenovo/AppData/Local/npm-cache/_npx/705bc6b22212b352/node_modules/playwright/index.mjs';
import fs from 'node:fs';

const args = Object.fromEntries(process.argv.slice(2).map((a) => {
  const m = /^--([^=]+)(?:=(.*))?$/.exec(a);
  return m ? [m[1], m[2] === undefined ? '1' : m[2]] : [a, '1'];
}));
const URL_ = args.url || 'https://home.000018.xyz/';
const RUNS = Math.max(1, parseInt(args.runs || '3', 10));
const THROTTLE = args['no-throttle'] !== '1';
const EXE = 'C:/Users/lenovo/AppData/Local/ms-playwright/chromium-1248/chrome-win64/chrome.exe';

const INIT = `
  window.__perf = { fcp: 0, lcp: 0, cls: 0, clsSources: [] };
  try {
    new PerformanceObserver((l) => {
      for (const e of l.getEntries()) {
        if (e.name === 'first-contentful-paint') window.__perf.fcp = e.startTime;
      }
    }).observe({ type: 'paint', buffered: true });
    new PerformanceObserver((l) => {
      for (const e of l.getEntries()) {
        window.__perf.lcp = e.startTime;
        window.__perf.lcpEl = e.element ? (e.element.tagName + (e.element.className ? '.' + String(e.element.className).split(' ').join('.') : '')) : '';
      }
    }).observe({ type: 'largest-contentful-paint', buffered: true });
    new PerformanceObserver((l) => {
      for (const e of l.getEntries()) {
        if (!e.hadRecentInput) {
          window.__perf.cls += e.value;
          if (e.value > 0.001) {
            const s = e.sources && e.sources[0];
            window.__perf.clsSources.push({
              v: +e.value.toFixed(4),
              node: s && s.node ? (s.node.tagName + (s.node.className ? '.' + String(s.node.className).split(' ').join('.') : '')) : ''
            });
          }
        }
      }
    }).observe({ type: 'layout-shift', buffered: true });
  } catch (e) {}
`;

const median = (a) => {
  const s = [...a].sort((x, y) => x - y);
  const m = s.length >> 1;
  return s.length % 2 ? s[m] : (s[m - 1] + s[m]) / 2;
};
const r1 = (n) => Math.round(n * 10) / 10;

const browser = await chromium.launch({ executablePath: EXE, args: ['--no-proxy-server'] });
const runs = [];

for (let i = 0; i < RUNS; i++) {
  const ctx = await browser.newContext({
    viewport: { width: 412, height: 915 },
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
    userAgent: 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Mobile Safari/537.36',
  });
  const page = await ctx.newPage();
  await page.addInitScript(INIT);
  const cdp = await ctx.newCDPSession(page);
  await cdp.send('Network.enable');
  await cdp.send('Network.setCacheDisabled', { cacheDisabled: true });
  if (THROTTLE) {
    await cdp.send('Network.emulateNetworkConditions', {
      offline: false, latency: 150, downloadThroughput: 1.6 * 1024 * 1024 / 8, uploadThroughput: 750 * 1024 / 8,
    });
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  }

  const reqs = new Map(); // requestId -> { url, type, start, end, bytes, status }
  cdp.on('Network.requestWillBeSent', (e) => {
    if (!e.request.url.startsWith('http')) return;
    reqs.set(e.requestId, { url: e.request.url, type: e.type || '', start: e.timestamp, end: 0, bytes: 0, status: 0 });
  });
  cdp.on('Network.responseReceived', (e) => {
    const r = reqs.get(e.requestId);
    if (r) { r.status = e.response.status; r.type = r.type || e.type; r.mime = e.response.mimeType || ''; r.encoding = (e.response.headers['content-encoding'] || e.response.headers['Content-Encoding'] || '').toLowerCase(); }
  });
  cdp.on('Network.loadingFinished', (e) => {
    const r = reqs.get(e.requestId);
    if (r) { r.end = e.timestamp; r.bytes = e.encodedDataLength; }
  });

  let navStart = 0;
  cdp.on('Network.requestWillBeSent', (e) => {
    if (e.type === 'Document' && !navStart) navStart = e.timestamp;
  });

  const t0 = Date.now();
  await page.goto(URL_, { waitUntil: 'load', timeout: 60000 });
  const loadMs = Date.now() - t0;
  await page.waitForTimeout(3000);
  const perf = await page.evaluate(() => window.__perf);
  const nav = await page.evaluate(() => {
    const n = performance.getEntriesByType('navigation')[0] || {};
    return { ttfb: n.responseStart || 0, domContentLoaded: n.domContentLoadedEventEnd || 0, load: n.loadEventEnd || 0, transfer: n.transferSize || 0, encoded: n.encodedBodySize || 0, decoded: n.decodedBodySize || 0 };
  });

  const resources = [...reqs.values()].map((r) => ({
    url: r.url.replace(URL_.replace(/\/$/, ''), ''),
    host: new URL(r.url).host,
    type: r.type,
    status: r.status,
    bytes: r.bytes,
    start: navStart ? r1((r.start - navStart) * 1000) : 0,
    end: navStart ? r1((r.end - navStart) * 1000) : 0,
  })).sort((a, b) => a.start - b.start);

  runs.push({
    run: i + 1,
    viewport: '412x915@2',
    throttled: THROTTLE,
    fcp: Math.round(perf.fcp),
    lcp: Math.round(perf.lcp),
    lcpEl: perf.lcpEl || '',
    cls: +perf.cls.toFixed(4),
    clsSources: perf.clsSources || [],
    ttfb: Math.round(nav.ttfb),
    domContentLoaded: Math.round(nav.domContentLoaded),
    load: Math.round(nav.load),
    htmlBytesEncoded: nav.transfer,
    navMs: Math.round(loadMs),
    requestCount: resources.length,
    resources,
  });
  await ctx.close();
}
await browser.close();

const pick = (k) => median(runs.map((r) => r[k]));
const summary = {
  url: URL_,
  runs: RUNS,
  viewport: '412x915@2',
  throttled: THROTTLE,
  median: {
    fcp: Math.round(pick('fcp')),
    lcp: Math.round(pick('lcp')),
    cls: +pick('cls').toFixed(4),
    ttfb: Math.round(pick('ttfb')),
    domContentLoaded: Math.round(pick('domContentLoaded')),
    load: Math.round(pick('load')),
    requestCount: pick('requestCount'),
  },
  runDetail: runs.map((r) => ({ run: r.run, fcp: r.fcp, lcp: r.lcp, lcpEl: r.lcpEl, cls: r.cls, ttfb: r.ttfb, load: r.load, requests: r.requestCount })),
  lastResourceWaterfall: runs[runs.length - 1].resources,
};

const text = JSON.stringify(summary, null, 2);
if (args['json-out']) fs.writeFileSync(args['json-out'], text, 'utf8');
if (args['quiet'] === '1') {
  console.log(JSON.stringify({ median: summary.median, runDetail: summary.runDetail }, null, 2));
} else {
  console.log(text);
}
