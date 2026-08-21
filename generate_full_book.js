const { Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell, WidthType, BorderStyle, ShadingType } = require('docx');
const fs = require('fs');
const path = require('path');

const FONT_NAME = 'TH Sarabun New';
const SIZE_BODY = 32; // 16pt in half-points
const SIZE_H1 = 36;   // 18pt
const SIZE_H2 = 32;   // 16pt
const SIZE_TITLE = 40; // 20pt

function createTitle(text) {
  return new Paragraph({
    alignment: AlignmentType.CENTER,
    spacing: { before: 240, after: 200 },
    children: [
      new TextRun({ text, font: FONT_NAME, size: SIZE_TITLE, bold: true })
    ]
  });
}

function createH1(text) {
  return new Paragraph({
    alignment: AlignmentType.LEFT,
    spacing: { before: 240, after: 120 },
    children: [
      new TextRun({ text, font: FONT_NAME, size: SIZE_H1, bold: true })
    ]
  });
}

function createH2(text) {
  return new Paragraph({
    alignment: AlignmentType.LEFT,
    spacing: { before: 180, after: 80 },
    indent: { left: 720 },
    children: [
      new TextRun({ text, font: FONT_NAME, size: SIZE_H2, bold: true })
    ]
  });
}

function createP(text, isTab = true, isBold = false) {
  return new Paragraph({
    alignment: AlignmentType.BOTH,
    spacing: { after: 100, line: 360 }, // 1.25 line spacing
    indent: isTab ? { firstLine: 720 } : {},
    children: [
      new TextRun({ text, font: FONT_NAME, size: SIZE_BODY, bold: isBold })
    ]
  });
}

function createCaption(text) {
  return new Paragraph({
    alignment: AlignmentType.CENTER,
    spacing: { before: 120, after: 200 },
    children: [
      new TextRun({ text, font: FONT_NAME, size: SIZE_BODY, bold: true })
    ]
  });
}

function createBullet(title, text) {
  return new Paragraph({
    alignment: AlignmentType.BOTH,
    spacing: { after: 80, line: 360 },
    indent: { left: 720 },
    children: [
      new TextRun({ text: title + ' ', font: FONT_NAME, size: SIZE_BODY, bold: true }),
      new TextRun({ text: text, font: FONT_NAME, size: SIZE_BODY })
    ]
  });
}

// Table Helper
function createCell(text, bold = false, align = AlignmentType.LEFT, widthPercent = 20, isHeader = false) {
  return new TableCell({
    width: { size: widthPercent, type: WidthType.PERCENTAGE },
    shading: isHeader ? { fill: "F2F2F2", type: ShadingType.CLEAR } : undefined,
    children: [
      new Paragraph({
        alignment: align,
        spacing: { before: 60, after: 60 },
        children: [
          new TextRun({ text: text, font: FONT_NAME, size: 28, bold: bold })
        ]
      })
    ]
  });
}

// Test Cases Data
const testCasesData = [
  ["TC-01", "ยังไม่มีบัญชีในระบบ", "สมัครสมาชิกใหม่ (users)", "1. เข้าหน้า register.php\n2. กรอกข้อมูลครบถ้วน\n3. กดสมัครสมาชิก", "username: user1\npwd: 123456", "บันทึกข้อมูลลง users (Hash Bcrypt) และ Redirect ไป Login", "ผ่าน"],
  ["TC-02", "มีชื่อ user1 แล้ว", "ตรวจสอบชื่อซ้ำ (users)", "1. กรอก username ซ้ำ\n2. กดสมัครสมาชิก", "username: user1", "ระบบแจ้งเตือนชื่อซ้ำ ไม่อนุญาตให้สมัคร", "ผ่าน"],
  ["TC-03", "มีบัญชีในระบบ", "เข้าสู่ระบบสมาชิก (users)", "1. เข้าหน้า login.php\n2. กรอก Username/Password", "user1 / 123456", "สร้าง Session และเข้าสู่ Dashboard", "ผ่าน"],
  ["TC-04", "ล็อกอินครั้งแรก", "ตั้งค่าความสนใจ (Onboarding)", "1. เลือกกีฬา ระดับฝีมือ ย่าน\n2. กดบันทึก", "กีฬา: ฟุตบอล\nย่าน: อยุธยา", "อัปเดตข้อมูลลง users และพาเข้า Dashboard", "ผ่าน"],
  ["TC-05", "ล็อกอินเป็น Host", "สร้างกิจกรรมกีฬา (matches)", "1. เข้าหน้า create-match.php\n2. ระบุวันเวลา ปักหมุดแผนที่", "แบดมินตัน 4 คน\nพิกัด Google Maps", "บันทึกลง matches (open) และเพิ่ม Host ใน match_members", "ผ่าน"],
  ["TC-06", "มีกิจกรรมในระบบ", "ค้นหาและกรองแมตช์ (matches)", "1. เข้าหน้า search-matches.php\n2. เลือกตัวกรองกีฬา/วันที่", "Filter: แบดมินตัน", "แสดงเฉพาะกิจกรรมที่ตรงเงื่อนไขและแสดงหมุดบนแผนที่", "ผ่าน"],
  ["TC-07", "ล็อกอินเป็น Member", "ขอเข้าร่วมกิจกรรม (match_members)", "1. ดูรายละเอียดแมตช์\n2. กดขอเข้าร่วมกิจกรรม", "match_id: 1\nuser_id: 2", "บันทึกลง match_members สถานะ pending แจ้งเตือน Host", "ผ่าน"],
  ["TC-08", "มีคำขอ pending", "Host อนุมัติสมาชิก (match_members)", "1. Host เปิดดูคำขอ\n2. กดอนุมัติ (Approve)", "member_id: 2", "สถานะเป็น approved และ current_players +1", "ผ่าน"],
  ["TC-09", "อนุมัติจนเต็มโควตา", "ปรับสถานะเมื่อคนเต็ม (matches)", "1. อนุมัติจนครบ max_players", "current = max = 4", "สถานะแมตช์เปลี่ยนเป็น full อัตโนมัติ ปิดรับคนเพิ่ม", "ผ่าน"],
  ["TC-10", "มีสมาชิกในแมตช์", "Host เตะสมาชิก (match_members)", "1. Host กดลบออกจากกลุ่ม", "user_id: 2", "ลบแถวใน match_members และ current_players -1", "ผ่าน"],
  ["TC-11", "สมาชิก approved", "แชทกลุ่มห้องกิจกรรม (match_chats)", "1. พิมพ์ข้อความในห้องแมตช์\n2. กดส่งข้อความ", "message: สวัสดีครับ", "บันทึกลง match_chats แสดงผลแบบ Real-time AJAX", "ผ่าน"],
  ["TC-12", "ล็อกอินอยู่", "ส่งคำขอเพิ่มเพื่อน (friends)", "1. เข้าหน้าโปรไฟล์ผู้อื่น\n2. กดเพิ่มเพื่อน", "friend_id: 3", "บันทึกลง friends สถานะ pending แจ้งเตือนผู้รับ", "ผ่าน"],
  ["TC-13", "มีคำขอเพื่อน", "ตอบรับคำขอเพื่อน (friends)", "1. เข้าหน้า friends.php\n2. กดยอมรับ (Accept)", "request_id: 5", "อัปเดตสถานะเป็น accepted กลายเป็นเพื่อนกัน", "ผ่าน"],
  ["TC-14", "เป็นเพื่อนกันแล้ว", "แชทส่วนตัว 1 ต่อ 1 (direct_messages)", "1. เข้าหน้า chat.php\n2. เลือกเพื่อนและพิมพ์ส่ง", "message: สบายดีไหม", "บันทึกลง direct_messages แจ้งเตือนข้อความใหม่", "ผ่าน"],
  ["TC-15", "ล็อกอินอยู่", "แก้ไขโปรไฟล์ & แกลเลอรี (user_photos)", "1. เข้าหน้า profile.php\n2. แก้ไขข้อมูลและอัปรูป", "photo: activity.jpg", "บันทึกรูปลง uploads/ และบันทึก path ลง user_photos", "ผ่าน"],
  ["TC-16", "Host ทำกิจกรรมเสร็จ", "ปิดกิจกรรม (matches)", "1. กดจบกิจกรรม (Complete)", "match_id: 1", "สถานะเปลี่ยนเป็น completed ย้ายไปหน้าประวัติ", "ผ่าน"],
  ["TC-17", "ล็อกอินสิทธิ์ Admin", "แดชบอร์ดสถิติผู้ดูแลระบบ (users/matches)", "1. เข้าหน้า admin-dashboard.php", "role: admin", "แสดงสรุปสถิติผู้ใช้ แมตช์ และกราฟภาพรวม", "ผ่าน"],
  ["TC-18", "ล็อกอินสิทธิ์ Admin", "ลบกิจกรรมแบบ Cascade (matches)", "1. แอดมินกดลบกิจกรรม", "match_id: 1", "ลบแมตช์ พร้อมลบสมาชิกและแชทในแมตช์ทั้งหมดอัตโนมัติ", "ผ่าน"]
];

const testRows = [
  new TableRow({
    children: [
      createCell("รหัส", true, AlignmentType.CENTER, 8, true),
      createCell("Precondition", true, AlignmentType.CENTER, 14, true),
      createCell("กรณีทดสอบ (Test Case)", true, AlignmentType.CENTER, 18, true),
      createCell("ขั้นตอนการทดสอบ (Test Step)", true, AlignmentType.CENTER, 22, true),
      createCell("Test Data", true, AlignmentType.CENTER, 14, true),
      createCell("Expected Results", true, AlignmentType.CENTER, 18, true),
      createCell("สถานะ", true, AlignmentType.CENTER, 6, true)
    ]
  }),
  ...testCasesData.map(tc => new TableRow({
    children: [
      createCell(tc[0], true, AlignmentType.CENTER, 8),
      createCell(tc[1], false, AlignmentType.LEFT, 14),
      createCell(tc[2], false, AlignmentType.LEFT, 18),
      createCell(tc[3], false, AlignmentType.LEFT, 22),
      createCell(tc[4], false, AlignmentType.LEFT, 14),
      createCell(tc[5], false, AlignmentType.LEFT, 18),
      createCell(tc[6], true, AlignmentType.CENTER, 6)
    ]
  }))
];

const doc = new Document({
  styles: {
    default: {
      document: {
        run: { font: FONT_NAME, size: SIZE_BODY }
      }
    }
  },
  sections: [
    {
      properties: {
        page: {
          margin: { top: 1440, bottom: 1440, left: 1440, right: 1440 }
        }
      },
      children: [
        // ==========================================
        // TITLE
        // ==========================================
        createTitle("รายงานผลการดำเนินงานโครงงาน"),
        new Paragraph({
          alignment: AlignmentType.CENTER,
          spacing: { after: 360 },
          children: [
            new TextRun({ text: "ระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์ (FitBuddy)", font: FONT_NAME, size: SIZE_H1, bold: true })
          ]
        }),

        // ==========================================
        // CHAPTER 1
        // ==========================================
        createH1("บทที่ 1 บทนำ"),
        createP("1.1 ความเป็นมาและความสำคัญของโครงงาน", false, true),
        createP("ในปัจจุบัน การออกกำลังกายและการเล่นกีฬาเพื่อสุขภาพได้รับความนิยมอย่างแพร่หลายในทุกช่วงวัย อย่างไรก็ตาม ปัญหาสำคัญที่ผู้รักการเล่นกีฬามักประสบคือ 'การขาดเพื่อนร่วมเล่นกีฬา' หรือ 'การรวบรวมสมาชิกให้ครบตามจำนวนผู้เล่นที่จำเป็นในแต่ละประเภทกีฬา' เช่น ฟุตบอล ฟุตซอล บาสเกตบอล หรือแบดมินตัน ส่งผลให้กิจกรรมกีฬาหลายรายการต้องถูกยกเลิก หรือผู้ที่สนใจไม่สามารถออกกำลังกายตามที่ตั้งใจได้"),
        createP("ระบบ FitBuddy จึงได้รับการพัฒนาขึ้นเพื่อเป็นแพลตฟอร์มตัวกลาง (Sports Community Platform) ที่เชื่อมโยงผู้ที่ชื่นชอบกีฬาเข้าด้วยกัน โดยเปิดพื้นที่ให้ผู้ใช้สามารถสร้างห้องกิจกรรม ปักหมุดพิกัดแผนที่ ค้นหาเพื่อนเล่นกีฬาตามระดับฝีมือ และสื่อสารผ่านระบบแชทเรียลไทม์ได้อย่างมีประสิทธิภาพ"),

        createP("1.2 วัตถุประสงค์ของโครงงาน", false, true),
        createBullet("1.2.1", "เพื่อพัฒนาเว็บแอปพลิเคชันระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์ (FitBuddy)"),
        createBullet("1.2.2", "เพื่อทดสอบประสิทธิภาพการทำงานของระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์"),
        createBullet("1.2.3", "เพื่อประเมินความพึงพอใจของผู้ใช้งานที่มีต่อระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์"),

        createP("1.3 ขอบเขตของโครงงาน", false, true),
        createP("โครงงานนี้เป็นการพัฒนาเว็บแอปพลิเคชันด้วยภาษา HTML5, CSS3 (Modern Dark Glassmorphism), JavaScript (ES6+ AJAX) และภาษา PHP ร่วมกับฐานข้อมูล MySQL บนเว็บเซิร์ฟเวอร์จำลอง XAMPP โดยแบ่งขอบเขตการทำงานออกเป็น 2 ส่วนหลัก ได้แก่"),
        createBullet("1.3.1 ขอบเขตส่วนของผู้ดูแลระบบ (Admin):", "ระบบเข้าสู่ระบบแอดมิน, แดชบอร์ดรายงานสถิติภาพรวมของระบบ, ระบบจัดการและระงับบัญชีผู้ใช้งาน, และระบบตรวจสอบและลบกิจกรรมที่ไม่เหมาะสม"),
        createBullet("1.3.2 ขอบเขตส่วนของผู้ใช้งานทั่วไป (User/Member/Host):", "ระบบสมัครสมาชิกและเข้าสู่ระบบ (Bcrypt), การตั้งค่าความสนใจเริ่มต้น (Onboarding), การสร้างกิจกรรมกีฬาพร้อมปักหมุด Google Maps, การค้นหาและกรองกิจกรรม, การส่งคำขอเข้าร่วมและอนุมัติสมาชิก, ระบบห้องแชทกลุ่มกิจกรรมเรียลไทม์ (Match Chat), ระบบเพื่อน และระบบแชทส่วนตัว 1 ต่อ 1 (Direct Message)"),

        createP("1.4 ประโยชน์ที่คาดว่าจะได้รับ", false, true),
        createBullet("1.4.1", "ช่วยแก้ไขปัญหาการขาดแคลนเพื่อนร่วมเล่นกีฬาและการรวมกลุ่มคนเล่นกีฬา"),
        createBullet("1.4.2", "เพิ่มความสะดวกในการค้นหาสนามกีฬาและนัดหมายกิจกรรมผ่านระบบแผนที่พิกัด"),
        createBullet("1.4.3", "สร้างคอมมูนิตี้สังคมสุขภาพที่ปลอดภัยและมีการสื่อสารที่รวดเร็ว"),

        new Paragraph({ spacing: { before: 240 } }),

        // ==========================================
        // CHAPTER 2
        // ==========================================
        createH1("บทที่ 2 เอกสาร ทฤษฎี และงานวิจัยที่เกี่ยวข้อง"),
        createP("ในการศึกษาและพัฒนาโครงงานระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์ (FitBuddy) ผู้จัดทำได้ศึกษาเอกสาร ทฤษฎี และเทคโนโลยีที่เกี่ยวข้องเพื่อใช้เป็นแนวทางในการพัฒนาระบบ ดังนี้"),
        
        createP("2.1 ข้อมูลเบื้องต้นเกี่ยวกับระบบ FitBuddy", false, true),
        createP("ระบบ FitBuddy เป็นระบบเว็บแอปพลิเคชันเพื่อสังคมและการกีฬา ออกแบบมาเพื่อลดอุปสรรคในการนัดหมายกีฬา โดยทำหน้าที่เป็นศูนย์กลางรวบรวมกิจกรรมกีฬา คัดกรองระดับฝีมือ และเชื่อมต่อผู้คนในพื้นที่ใกล้เคียงเข้าด้วยกัน"),

        createP("2.2 วงจรการพัฒนาระบบ (System Development Life Cycle: SDLC)", false, true),
        createBullet("2.2.1 การวิเคราะห์ความต้องการ (Requirement Analysis):", "ศึกษาปัญหาและรวบรวมฟังก์ชันความต้องการของผู้เล่นกีฬา"),
        createBullet("2.2.2 การออกแบบระบบ (System Design):", "ออกแบบ DFD Level 0-2, Sitemap, UI Mockup และฐานข้อมูล Relational Database"),
        createBullet("2.2.3 การพัฒนาระบบ (Development/Coding):", "เขียนโปรแกรมด้วยภาษา PHP, HTML5/CSS3, JavaScript AJAX และฐานข้อมูล MySQL"),
        createBullet("2.2.4 การทดสอบระบบ (Testing):", "ตรวจสอบการทำงานตามกรณีทดสอบ (Test Cases TC-01 ถึง TC-18) ด้วยวิธี Black-Box Testing"),
        createBullet("2.2.5 การบำรุงรักษา (Maintenance):", "ดูแล ปรับปรุง และพัฒนาประสิทธิภาพของระบบอย่างต่อเนื่อง"),

        createP("2.3 ทฤษฎีและเทคโนโลยีที่ใช้ในการพัฒนาระบบ", false, true),
        createBullet("2.3.1 ภาษา PHP:", "ใช้ประมวลผลฝั่งเซิร์ฟเวอร์ จัดการ Session และ Prepared Statements ป้องกัน SQL Injection"),
        createBullet("2.3.2 ภาษา HTML5 & CSS3:", "ใช้สร้างโครงสร้างและออกแบบส่วนต่อประสานแบบ Modern Dark Glassmorphism"),
        createBullet("2.3.3 ภาษา JavaScript & AJAX:", "ใช้ควบคุมการโต้ตอบและดึงข้อมูลแชทแบบเรียลไทม์ (Polling Engine)"),
        createBullet("2.3.4 ระบบฐานข้อมูล MySQL (InnoDB):", "จัดเก็บข้อมูล 7 ตารางหลัก พร้อมคุณสมบัติ ON DELETE CASCADE"),
        createBullet("2.3.5 โปรแกรม XAMPP:", "ใช้จำลอง Web Server (Apache) และ Database Server ในการพัฒนา"),
        createBullet("2.3.6 ระบบความปลอดภัย Bcrypt:", "ใช้ฟังก์ชัน password_hash() เข้ารหัสผ่านแบบ One-way Hashing"),
        createBullet("2.3.7 Cloudflare Tunnel:", "ใช้เชื่อมต่อระบบ Localhost ออกสู่อินเทอร์เน็ตผ่าน HTTPS สำหรับการทดสอบจริง"),
        createBullet("2.3.8 Visual Studio Code:", "โปรแกรมแก้ไขซอร์สโค้ดหลักในการพัฒนาระบบ"),

        createP("2.4 ทฤษฎีเกี่ยวกับระบบฐานข้อมูล", false, true),
        createP("โครงงาน FitBuddy ใช้ระบบจัดการฐานข้อมูลเชิงสัมพันธ์ MySQL (RDBMS) บน Storage Engine แบบ InnoDB จำนวน 7 ตารางหลัก ได้แก่ users, matches, match_members, match_chats, friends, direct_messages และ user_photos โดยออกแบบตามหลักเกณฑ์การจัดระเบียบข้อมูลระดับที่ 3 (Third Normal Form: 3NF) เพื่อความถูกต้องและลดความซ้ำซ้อนของข้อมูลสูงสุด"),

        createP("2.5 งานวิจัยและระบบที่เกี่ยวข้อง", false, true),
        createP("จากการศึกษาระบบ Meetup Platform และ FastMatch Sports System ผู้จัดทำได้นำแนวคิดด้านการจัดการกิจกรรมและการปักหมุดพิกัดสนามมาประยุกต์ใช้ พร้อมทั้งยกระดับระบบด้วยห้องแชทกลุ่มเฉพาะแมตช์และแชทส่วนตัวแบบเรียลไทม์ เพื่อให้การสื่อสารสะดวกรวดเร็วยิ่งขึ้น"),

        new Paragraph({ spacing: { before: 240 } }),

        // ==========================================
        // CHAPTER 3
        // ==========================================
        createH1("บทที่ 3 วิธีการดำเนินงานโครงงาน"),
        createP("3.1 ประชากรและกลุ่มตัวอย่าง", false, true),
        createP("ประชากรและกลุ่มตัวอย่างที่ใช้ในการประเมินระบบ ประกอบด้วย ผู้เชี่ยวชาญและผู้ดูแลระบบจำนวน 5 คน และผู้ใช้งานทั่วไป (นักเรียน นักศึกษา และประชาชนผู้รักการเล่นกีฬา) จำนวน 25 คน รวมกลุ่มตัวอย่างทั้งสิ้น 30 คน"),

        createP("3.2 เครื่องมือและอุปกรณ์ที่ใช้ในการพัฒนา", false, true),
        createBullet("1) ด้านฮาร์ดแวร์ (Hardware):", "คอมพิวเตอร์พกพา Lenovo ThinkBook, ซีพียู 11th Gen Intel Core i5-1135G7 @ 2.40GHz (4 Cores / 8 Threads), หน่วยความจำ RAM 16 GB, หน่วยจัดเก็บข้อมูล SSD NVMe 1 TB"),
        createBullet("2) ด้านซอฟต์แวร์ (Software):", "ระบบปฏิบัติการ Windows 11, โปรแกรม XAMPP Server, Visual Studio Code, Google Chrome, และ Cloudflare Tunnel"),

        createP("3.3 การทดสอบระบบ (System Testing)", false, true),
        createP("ผู้พัฒนาได้ดำเนินการทดสอบระบบตามกรณีทดสอบ (Test Cases) ทั้งหมด 18 รายการ ครอบคลุมการทำงานทั้ง 7 ตารางฐานข้อมูล ดังตารางต่อไปนี้:"),

        new Table({
          width: { size: 100, type: WidthType.PERCENTAGE },
          rows: testRows
        }),

        createCaption("ตารางที่ 3.1 ผลการทดสอบการทำงานของระบบ FitBuddy (Test Cases TC-01 ถึง TC-18)"),

        createP("3.4 การนำไปติดตั้งและใช้งานจริง (Deployment)", false, true),
        createP("ระบบ FitBuddy ได้รับการติดตั้งและให้บริการบนสภาพแวดล้อมเซิร์ฟเวอร์จำลอง XAMPP และเชื่อมต่อระบบออนไลน์ผ่านบริการ Cloudflare Tunnel เพื่อให้ระบบสามารถเข้าถึงได้ผ่านโปรโตคอล HTTPS ที่มีความปลอดภัยสูง รองรับการเข้าทดสอบใช้งานจริงผ่านสมาร์ตโฟนและคอมพิวเตอร์จากทุกสถานที่"),

        createP("3.5 การเก็บรวบรวมข้อมูลและการประเมินความพึงพอใจ", false, true),
        createP("ผู้จัดทำได้ให้กลุ่มตัวอย่างทดลองใช้งานระบบตามสถานการณ์จำลอง (Scenario) และเก็บรวบรวมข้อมูลด้วยแบบประเมินความพึงพอใจมาตราส่วนประมาณค่า 5 ระดับ (Likert Scale) ครอบคลุม 4 ด้าน ได้แก่ ด้านฟังก์ชันการทำงาน, ด้านความง่ายในการใช้งาน, ด้านการออกแบบ UI/UX และด้านความปลอดภัยของข้อมูล"),

        createP("3.6 การออกแบบหน้าจอผู้ใช้งาน (User Interface: UI)", false, true),
        createP("รายการภาพหน้าจอแสดงผลของระบบ FitBuddy แต่ละฟังก์ชันการทำงานหลัก มีดังนี้:"),

        createCaption("ภาพที่ 3.1 หน้าจอเข้าสู่ระบบสมาชิก (User Login)"),
        createCaption("ภาพที่ 3.2 หน้าจอเข้าสู่ระบบผู้ดูแลระบบ (Admin Login)"),
        createCaption("ภาพที่ 3.3 หน้าจอแดชบอร์ดหลักและฟีดกิจกรรมกีฬา (User Dashboard)"),
        createCaption("ภาพที่ 3.4 หน้าจอสร้างกิจกรรมกีฬาและปักหมุดแผนที่ (Create Match & Map Picker)"),
        createCaption("ภาพที่ 3.5 หน้าจอค้นหาและกรองกิจกรรมกีฬา (Search Matches)"),
        createCaption("ภาพที่ 3.6 หน้าจอแสดงรายละเอียดกิจกรรม สมาชิก และห้องแชทกลุ่ม (Match Detail & Group Chat)"),
        createCaption("ภาพที่ 3.7 หน้าจอจัดการกิจกรรมที่ผู้ใช้เป็นผู้สร้าง (My Matches Management)"),
        createCaption("ภาพที่ 3.8 หน้าจอประวัติการเข้าร่วมกิจกรรมกีฬา (Match History)"),
        createCaption("ภาพที่ 3.9 หน้าจอระบบเพื่อนและคำขอเป็นเพื่อน (Friends List & Requests)"),
        createCaption("ภาพที่ 3.10 หน้าจอสนทนาข้อความส่วนตัวระหว่างเพื่อน (Direct Message)"),
        createCaption("ภาพที่ 3.11 หน้าจอแก้ไขข้อมูลส่วนตัวและแกลเลอรีรูปภาพ (Edit Profile & Gallery)"),
        createCaption("ภาพที่ 3.12 หน้าจอแสดงโปรไฟล์สาธารณะของผู้ใช้งานอื่น (Public Profile View)"),
        createCaption("ภาพที่ 3.13 หน้าจอเลือกกีฬาที่ชอบ ระดับฝีมือ และย่านที่อยู่ (Onboarding Wizard)"),
        createCaption("ภาพที่ 3.14 หน้าจอแดชบอร์ดสรุปสถิติภาพรวมของผู้ดูแลระบบ (Admin Dashboard)"),
        createCaption("ภาพที่ 3.15 หน้าจอตรวจสอบ ค้นหา และระงับบัญชีผู้ใช้งาน (Admin User Management)"),
        createCaption("ภาพที่ 3.16 หน้าจอตรวจสอบและลบกิจกรรมกีฬาที่ไม่เหมาะสม (Admin Match Moderation)")
      ]
    }
  ]
});

const outPath = path.join(__dirname, 'FitBuddy_Project_Book_Full.docx');
Packer.toBuffer(doc).then(buffer => {
  fs.writeFileSync(outPath, buffer);
  console.log("Master Word Document generated successfully at:", outPath);
});
