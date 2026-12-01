import { chromium } from 'playwright';
import fs from 'node:fs';

const base = process.env.CTG_HTTP_BASE_URL || 'http://127.0.0.1:8080';
const password = 'QA-Integration-Password-2026!';
const errors = [];
const browser = await chromium.launch({ headless: true });
fs.mkdirSync('artifacts/phase8', { recursive: true });

async function login(email) {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(base + '/?page=login', { waitUntil: 'networkidle' });
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('button[type="submit"]').click();
  await page.waitForURL(/page=account/, { timeout: 10000 });
  return { context, page };
}

async function assertNoHorizontalOverflow(page, width, label) {
  await page.setViewportSize({ width, height: 900 });
  await page.waitForLoadState('networkidle');
  const dimensions = await page.evaluate(() => ({
    viewport: window.innerWidth,
    document: document.documentElement.scrollWidth,
    body: document.body.scrollWidth
  }));
  if (dimensions.document > dimensions.viewport + 2 || dimensions.body > dimensions.viewport + 2) {
    throw new Error(`${label} overflows at ${width}px: ${JSON.stringify(dimensions)}`);
  }
}

try {
  const admin = await login('qa-admin@example.test');
  await admin.page.goto(base + '/?page=admin', { waitUntil: 'networkidle' });
  if (!(await admin.page.locator('[data-admin-page], .admin-page').count())) {
    throw new Error('Admin portal shell did not render.');
  }
  await admin.page.goto(base + '/?page=admin&section=conversations', { waitUntil: 'networkidle' });
  if (await admin.page.locator('[data-admin-messaging]').count() !== 1) {
    throw new Error('Admin messaging interface did not render exactly once.');
  }
  for (const width of [390, 768, 1440]) {
    await assertNoHorizontalOverflow(admin.page, width, 'Admin portal');
    await admin.page.screenshot({ path: `artifacts/phase8/admin-${width}.png`, fullPage: true });
  }

  const client = await login('qa-client-a@example.test');
  await client.page.goto(base + '/?page=client-portal', { waitUntil: 'networkidle' });
  if (!(await client.page.getByText('QA Client A Project', { exact: false }).count())) {
    throw new Error('Customer project was not rendered.');
  }
  if (!(await client.page.getByText('50%', { exact: true }).count())) {
    throw new Error('Customer project progress was not rendered as 50%.');
  }
  if (await client.page.locator('[data-client-messaging]').count() !== 1) {
    throw new Error('Customer messaging interface did not render exactly once.');
  }
  for (const width of [390, 768, 1440]) {
    await assertNoHorizontalOverflow(client.page, width, 'Client portal');
    await client.page.screenshot({ path: `artifacts/phase8/client-${width}.png`, fullPage: true });
  }

  if (errors.length) throw new Error('Browser page errors: ' + errors.join(' | '));
  console.log('Playwright smoke passed: admin/client portal rendering, progress binding, messaging roots, and 390/768/1440px overflow checks.');
  await admin.context.close();
  await client.context.close();
} finally {
  await browser.close();
}
