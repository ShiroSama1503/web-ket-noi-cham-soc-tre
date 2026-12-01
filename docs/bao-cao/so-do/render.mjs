// Xuất toàn bộ sơ đồ ra PNG: node docs/bao-cao/so-do/render.mjs [id ...]
// Dùng Playwright có sẵn trong frontend/node_modules.
import { createRequire } from 'node:module';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
import fs from 'node:fs';

const here = path.dirname(fileURLToPath(import.meta.url));
const require = createRequire(path.resolve(here, '../../../frontend/package.json'));
const { chromium } = require('playwright');

const out = path.join(here, 'png');
fs.mkdirSync(out, { recursive: true });
const page0 = pathToFileURL(path.join(here, 'index.html')).href;

const browser = await chromium.launch();
const page = await browser.newPage({ deviceScaleFactor: 2, viewport: { width: 1800, height: 1400 } });
await page.goto(page0);
const ids = process.argv.slice(2).length ? process.argv.slice(2) : await page.evaluate(() => Object.keys(DIAGRAMS));
for (const id of ids) {
  await page.goto(`${page0}?d=${id}`);
  await page.waitForFunction(() => window.__done === true);
  await page.locator('#canvas svg').screenshot({ path: path.join(out, `${id}.png`) });
  console.log('ok', id);
}
await browser.close();
