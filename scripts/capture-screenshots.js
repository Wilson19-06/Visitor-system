const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const baseUrl = 'http://localhost/visitor';
const outDir = path.join(__dirname, '..', 'docs', 'screenshots');

const pages = [
  { name: '01-login', path: '/login.php', auth: false },
  { name: '02-dashboard', path: '/dashboard.php', auth: true },
  { name: '03-visitors', path: '/visitors.php', auth: true },
  { name: '04-scan-qr', path: '/scan.php', auth: true },
  { name: '05-entrance-qr', path: '/entrance-qr.php', auth: true },
  { name: '06-blacklist', path: '/blacklist.php', auth: true },
  { name: '07-activity-log', path: '/activity-log.php', auth: true },
  { name: '08-user-manual', path: '/user-manual.php', auth: true },
];

async function main() {
  fs.mkdirSync(outDir, { recursive: true });

  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
  });
  const page = await context.newPage();

  await page.goto(`${baseUrl}/login.php`, { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);
  await page.screenshot({
    path: path.join(outDir, '01-login.png'),
    fullPage: true,
  });
  console.log('Saved 01-login.png');

  await page.fill('input[name="username"]', 'admin');
  await page.fill('input[name="password"]', '123');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard.php');

  const authPages = pages.filter((item) => item.auth);
  for (const item of authPages) {
    await page.goto(`${baseUrl}${item.path}`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(900);
    await page.screenshot({
      path: path.join(outDir, `${item.name}.png`),
      fullPage: true,
    });
    console.log(`Saved ${item.name}.png`);
  }

  await browser.close();
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
