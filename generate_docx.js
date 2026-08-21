const { Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType } = require('docx');
const fs = require('fs');
const path = require('path');

const captions = [
  "ภาพที่ 3.1 หน้าจอเข้าสู่ระบบสมาชิก (User Login)",
  "ภาพที่ 3.2 หน้าจอเข้าสู่ระบบผู้ดูแลระบบ (Admin Login)",
  "ภาพที่ 3.3 หน้าจอแดชบอร์ดหลักและฟีดกิจกรรมกีฬา (User Dashboard)",
  "ภาพที่ 3.4 หน้าจอสร้างกิจกรรมกีฬาและปักหมุดแผนที่ (Create Match & Map Picker)",
  "ภาพที่ 3.5 หน้าจอสมัครสมาชิกใหม่ (User Register)",
  "ภาพที่ 3.6 หน้าจอกรอกข้อมูลความสนใจ กีฬาที่ชอบ และระดับฝีมือ (Onboarding)",
  "ภาพที่ 3.7 หน้าจอค้นหาและกรองกิจกรรมกีฬาตามประเภทและพื้นที่ (Search Matches)",
  "ภาพที่ 3.8 หน้าจอแสดงรายละเอียดกิจกรรม สมาชิก และห้องแชทกลุ่ม (Match Detail & Group Chat)",
  "ภาพที่ 3.9 หน้าจอจัดการกิจกรรมที่ผู้ใช้เป็นผู้สร้าง (My Matches Management)",
  "ภาพที่ 3.10 หน้าจอประวัติการเข้าร่วมกิจกรรมกีฬา (Match History)",
  "ภาพที่ 3.11 หน้าจอรายการเพื่อนและคำขอเป็นเพื่อน (Friends List & Requests)",
  "ภาพที่ 3.12 หน้าจอสนทนาข้อความส่วนตัวระหว่างเพื่อน (Direct Message)",
  "ภาพที่ 3.13 หน้าจอแก้ไขข้อมูลส่วนตัวและจัดการแกลเลอรีรูปภาพ (Edit Profile & Gallery)",
  "ภาพที่ 3.14 หน้าจอแสดงโปรไฟล์สาธารณะของผู้ใช้งานอื่น (Public Profile View)",
  "ภาพที่ 3.15 หน้าจอแดชบอร์ดสรุปสถิติภาพรวมของผู้ดูแลระบบ (Admin Dashboard)",
  "ภาพที่ 3.16 หน้าจอตรวจสอบและจัดการบัญชีผู้ใช้งาน (Admin User Management)",
  "ภาพที่ 3.17 หน้าจอตรวจสอบและลบกิจกรรมที่ไม่เหมาะสม (Admin Match Moderation)"
];

const doc = new Document({
  sections: [
    {
      properties: {},
      children: [
        new Paragraph({
          text: "ข้อความกำกับภาพและเนื้อหาโครงงาน FitBuddy",
          heading: HeadingLevel.TITLE,
          alignment: AlignmentType.CENTER,
        }),
        new Paragraph({
          text: "รายการข้อความกำกับภาพหน้าจอ (คัดลอกไปวางใต้รูปใน Word ได้ทันที)",
          heading: HeadingLevel.HEADING_1,
        }),
        ...captions.map(c => new Paragraph({
          children: [new TextRun({ text: c, bold: true, font: "TH Sarabun New", size: 32 })],
          alignment: AlignmentType.CENTER,
          spacing: { after: 200 }
        }))
      ]
    }
  ]
});

Packer.toBuffer(doc).then(buffer => {
  fs.writeFileSync(path.join(__dirname, 'fitbuddy_captions.docx'), buffer);
  console.log("Created fitbuddy_captions.docx successfully!");
});
