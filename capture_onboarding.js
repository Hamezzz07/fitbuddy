const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = fs.existsSync('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')
  ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'
  : 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const OUT_PATH = path.join(__dirname, 'screenshots', '04_Onboarding_Page.png');

async function captureOnboarding() {
  console.log('🚀 Launching Headless Chrome to capture real Onboarding page...');
  const browser = await puppeteer.launch({
    executablePath: CHROME_PATH,
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-gpu', '--window-size=1440,960']
  });

  const page = await browser.newPage();
  await page.setViewport({ width: 1440, height: 960, deviceScaleFactor: 1.5 });

  // Navigate to preview_onboarding.php which authenticates as a new user and forwards to onboarding.php
  await page.goto('http://localhost/fitbuddy/preview_onboarding.php', { waitUntil: 'networkidle0' });
  await new Promise(r => setTimeout(r, 1000));

  await page.screenshot({ path: OUT_PATH, fullPage: true });
  console.log('✅ Real Onboarding page saved to:', OUT_PATH);

  await browser.close();
}

captureOnboarding().catch(console.error);
