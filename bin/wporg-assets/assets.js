const puppeteer = require('puppeteer-core');
const path = require('path');
const DIR = process.argv[2];
const OUT = process.argv[3];

(async () => {
  const browser = await puppeteer.launch({ executablePath: '/usr/bin/google-chrome', headless: true, args: ['--no-sandbox', '--allow-file-access-from-files'] });
  const page = await browser.newPage();

  // Banners: render at 1544x500, then the 772x250 version at half scale.
  for (const [name, scale] of [['banner-1544x500.png', 1], ['banner-772x250.png', 0.5]]) {
    await page.setViewport({ width: 1544, height: 500, deviceScaleFactor: scale });
    await page.goto('file://' + path.join(DIR, 'banner.html'), { waitUntil: 'networkidle0' });
    await page.screenshot({ path: path.join(OUT, name) });
  }

  // Icons from the SVG.
  for (const size of [128, 256]) {
    // The SVG is 256px; zoom it to the target size.
    await page.setViewport({ width: 256, height: 256, deviceScaleFactor: size / 256 });
    await page.goto('file://' + path.join(DIR, 'icon.svg'), { waitUntil: 'load' });
    await page.screenshot({ path: path.join(OUT, `icon-${size}x${size}.png`) });
  }

  await browser.close();
})().catch((e) => {
  console.error(e);
  process.exit(1);
});
