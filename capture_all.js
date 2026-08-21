const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');

const CHROME_PATH = fs.existsSync('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe')
  ? 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'
  : 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';

const OUT_DIR = path.join(__dirname, 'screenshots');
if (!fs.existsSync(OUT_DIR)) {
  fs.mkdirSync(OUT_DIR, { recursive: true });
}

// Complete List of All Pages in the System
const pagesToCapture = [
  // 1. Public & Auth
  { name: '01_Landing_Page', url: 'http://localhost/fitbuddy/index.php', role: 'public', fullPage: true },
  { name: '02_Login_Page', url: 'http://localhost/fitbuddy/login.php', role: 'public' },
  { name: '03_Register_Page', url: 'http://localhost/fitbuddy/register.php', role: 'public' },
  { name: '04_Onboarding_Page', url: 'http://localhost/fitbuddy/onboarding.php', role: 'public' },
  { name: '05_Admin_Login_Page', url: 'http://localhost/fitbuddy/admin-login.php', role: 'public' },

  // 2. Member Hub & Matches
  { name: '06_Dashboard_Feed', url: 'http://localhost/fitbuddy/dashboard.php', role: 'user', fullPage: true },
  { name: '07_Create_Match_Page', url: 'http://localhost/fitbuddy/create-match.php', role: 'user', fullPage: true },
  { name: '08_Search_Matches_Page', url: 'http://localhost/fitbuddy/search-matches.php', role: 'user', fullPage: true },
  { name: '09_Match_Detail_Page', url: 'http://localhost/fitbuddy/match-detail.php?id=1', role: 'user', fullPage: true },
  { name: '10_My_Matches_Page', url: 'http://localhost/fitbuddy/my-matches.php', role: 'user', fullPage: true },
  { name: '11_Match_History_Page', url: 'http://localhost/fitbuddy/history.php', role: 'user', fullPage: true },

  // 3. Social & Chat
  { name: '12_Friends_List_Page', url: 'http://localhost/fitbuddy/friends.php', role: 'user', fullPage: true },
  { name: '13_Direct_Chat_Page', url: 'http://localhost/fitbuddy/chat.php', role: 'user', fullPage: true },
  { name: '14_Edit_Profile_Page', url: 'http://localhost/fitbuddy/profile.php', role: 'user', fullPage: true },
  { name: '15_View_Public_Profile', url: 'http://localhost/fitbuddy/view-profile.php?id=2', role: 'user', fullPage: true },

  // 4. Admin Dashboard & Management
  { name: '16_Admin_Dashboard', url: 'http://localhost/fitbuddy/admin-dashboard.php', role: 'admin', fullPage: true },
  { name: '17_Admin_Users_Management', url: 'http://localhost/fitbuddy/admin-users.php', role: 'admin', fullPage: true },
  { name: '18_Admin_Matches_Moderation', url: 'http://localhost/fitbuddy/admin-matches.php', role: 'admin', fullPage: true },

  // 5. Diagrams & System Presentation Suite
  { name: '19_System_Architecture_Diagram', url: 'http://localhost/fitbuddy/architecture_diagram.html', role: 'public', fullPage: true },
  { name: '20_Sitemap_Diagram', url: 'http://localhost/fitbuddy/sitemap_diagram.html', role: 'public', fullPage: true },
  { name: '21_DFD_Level_0_Diagram', url: 'http://localhost/fitbuddy/dfd_level0_diagram.html', role: 'public', fullPage: true },
  { name: '22_DFD_Level_1_Diagram', url: 'http://localhost/fitbuddy/dfd_level1_diagram.html', role: 'public', fullPage: true },
  { name: '23_DFD_Level_2_Diagram', url: 'http://localhost/fitbuddy/dfd_level2_diagram.html', role: 'public', fullPage: true },
  { name: '24_Interactive_Presentation_Suite', url: 'http://localhost/fitbuddy/dfd.html', role: 'public', fullPage: true },
  { name: '25_Chapter_3_Document', url: 'http://localhost/fitbuddy/chapter3_document.html', role: 'public', fullPage: false }
];

async function captureAll() {
  console.log('🚀 Launching Headless Chrome from:', CHROME_PATH);
  const browser = await puppeteer.launch({
    executablePath: CHROME_PATH,
    headless: true,
    args: [
      '--no-sandbox',
      '--disable-setuid-sandbox',
      '--disable-gpu',
      '--window-size=1440,960'
    ]
  });

  const page = await browser.newPage();
  await page.setViewport({ width: 1440, height: 960, deviceScaleFactor: 1.5 });

  let currentRole = 'none';

  for (let i = 0; i < pagesToCapture.length; i++) {
    const item = pagesToCapture[i];
    const outPath = path.join(OUT_DIR, `${item.name}.png`);
    console.log(`[${i + 1}/${pagesToCapture.length}] Capturing ${item.name}...`);

    // Switch session if needed
    if (item.role === 'user' && currentRole !== 'user') {
      await page.goto('http://localhost/fitbuddy/test_session.php', { waitUntil: 'networkidle0' });
      currentRole = 'user';
    } else if (item.role === 'admin' && currentRole !== 'admin') {
      await page.goto('http://localhost/fitbuddy/test_session.php?admin=1', { waitUntil: 'networkidle0' });
      currentRole = 'admin';
    }

    try {
      await page.goto(item.url, { waitUntil: 'networkidle0', timeout: 15000 });
      // Short sleep for animations/fonts to settle
      await new Promise(r => setTimeout(r, 600));

      await page.screenshot({
        path: outPath,
        fullPage: !!item.fullPage
      });
      console.log(`  ✅ Saved: ${item.name}.png`);
    } catch (err) {
      console.log(`  ⚠️ Warning on ${item.name}:`, err.message);
      // Try simple screenshot on error
      try {
        await page.screenshot({ path: outPath });
      } catch (e) {}
    }
  }

  await browser.close();
  console.log('\n🎉 ALL SCREENSHOTS CAPTURED SUCCESSFULLY in:', OUT_DIR);
}

captureAll().catch(err => {
  console.error('Fatal error:', err);
  process.exit(1);
});
