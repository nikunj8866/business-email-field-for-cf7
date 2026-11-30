const puppeteer = require('puppeteer-core');
const OUT = process.argv[2];
const BASE = 'http://127.0.0.1:8899';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function shootForm(page, out) {
  const wrap = await page.$('.wpcf7');
  const title = await page.$('h1');
  const box = await wrap.boundingBox();
  const top = (await title.boundingBox()).y - 30;
  await page.screenshot({
    path: out,
    captureBeyondViewport: true,
    clip: { x: Math.max(0, box.x - 40), y: top, width: Math.min(1280, box.width + 80), height: box.y + box.height + 30 - top },
  });
}

async function fillDemo(page, email) {
  await page.goto(BASE + '/contact-sales/', { waitUntil: 'networkidle0' });
  const form = (await page.$$('form.wpcf7-form'))[0];
  await (await form.$('[name="your-name"]')).type('Jane Cooper');
  await (await form.$('[name="work-email"]')).type(email);
  await (await form.$('[name="company"]')).type('Acme Corp');
  await (await form.$('input[type="submit"]')).click();
}

(async () => {
  const browser = await puppeteer.launch({ executablePath: '/usr/bin/google-chrome', headless: true, args: ['--no-sandbox'] });
  const page = await browser.newPage();
  await page.setViewport({ width: 1280, height: 900 });

  // 1. Gmail rejected on a real AJAX submission.
  await fillDemo(page, 'jane.cooper@gmail.com');
  await page.waitForSelector('.wpcf7-not-valid-tip', { timeout: 15000 });
  await sleep(800);
  await shootForm(page, OUT + '/front-blocked.png');
  console.log('front-blocked error:', await page.$eval('.wpcf7-not-valid-tip', (e) => e.textContent));

  // 2. Work email accepted.
  await fillDemo(page, 'jane.cooper@acme.example');
  await page.waitForSelector('form.wpcf7-form.sent', { timeout: 15000 });
  await sleep(800);
  await shootForm(page, OUT + '/front-sent.png');
  console.log('front-sent: ok');

  // Admin login.
  await page.goto(BASE + '/wp-login.php', { waitUntil: 'networkidle0' });
  await page.type('#user_login', 'admin');
  await page.type('#user_pass', 'admin');
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('#wp-submit')]);

  // 3. Form editor.
  await page.goto(BASE + '/wp-admin/admin.php?page=wpcf7&post=5&action=edit', { waitUntil: 'networkidle0' });
  await page.addStyleTag({ content: '[id*="sqlite"]{display:none!important}' });
  await page.$$eval('#wpadminbar li', (els) => els.forEach((li) => { if (/SQLite/.test(li.textContent)) li.style.display = 'none'; }));
  await page.screenshot({ path: OUT + '/admin-editor.png' });
  console.log('admin-editor: ok');

  // 4. Tag generator dialog.
  await page.click('button[data-target="tag-generator-panel-business_email"]');
  const dlg = await page.waitForSelector('#tag-generator-panel-business_email[open]', { timeout: 10000 });
  await dlg.$eval('[data-tag-part="type-suffix"]', (el) => el.click());
  const name = await dlg.$('[data-tag-part="name"]');
  await name.evaluate((el) => { el.value = ''; });
  await name.type('work-email');
  await dlg.$eval('[data-tag-option^="autocomplete:email"]', (el) => el.click());
  await (await dlg.$('[data-tag-part="value"]')).type('you@company.com');
  await dlg.$eval('[data-tag-option="placeholder"]', (el) => el.click());
  await sleep(400);
  console.log('generated tag:', await dlg.$eval('[data-tag-part="tag"]', (e) => e.value));
  await dlg.screenshot({ path: OUT + '/admin-generator.png' });

  await browser.close();
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
