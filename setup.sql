-- ระบบยืม-คืนหุ่น CPR — รันใน phpMyAdmin หลังเลือกฐานข้อมูล cpr_loan_db
--
-- ถ้าเคยรัน setup.sql เวอร์ชันก่อนหน้าแล้ว ให้รัน 3 บรรทัดนี้ก่อน (ข้อมูลใบยืมเดิมจะหาย / ตารางผู้ใช้ไม่ถูกลบ)
-- DROP TABLE IF EXISTS cpr_return_items;
-- DROP TABLE IF EXISTS cpr_loan_items;
-- DROP TABLE IF EXISTS cpr_loans;

CREATE TABLE IF NOT EXISTS cpr_loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref_code VARCHAR(8) NOT NULL UNIQUE,            -- คงไว้เพื่อรองรับฐานข้อมูลเดิม ไม่ใช้แสดงหรือติดตามสถานะ
  -- ส่วนที่ 1: ขอยืม
  loan_date DATE NOT NULL,
  borrower_name VARCHAR(150) NOT NULL,
  borrower_phone VARCHAR(30) NOT NULL,
  department VARCHAR(150),
  purpose VARCHAR(255),
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  total_days INT,
  cpr_qty INT NOT NULL DEFAULT 1,
  returned_cpr_qty INT NOT NULL DEFAULT 0,
  due_date DATE,                                  -- กำหนดส่งคืน (ค่าเริ่มต้น = date_to)
  -- สถานะ: 0=รอตรวจสอบ 1=อนุมัติ/กำลังยืม 4=แจ้งคืนแล้ว(รอยืนยัน) 2=คืนแล้ว 3=ไม่อนุมัติ
  status TINYINT NOT NULL DEFAULT 0,
  lender_name VARCHAR(150),                       -- ผู้ให้ยืม (เจ้าหน้าที่)
  approved_at DATETIME NULL,
  reject_reason VARCHAR(255) NULL,
  -- ส่วนที่ 2: ส่งคืน
  return_date DATE NULL,
  returner_name VARCHAR(150) NULL,
  receiver_name VARCHAR(150) NULL,                -- ผู้รับคืน (เจ้าหน้าที่)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (status),
  INDEX (date_from, date_to)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE cpr_loans ADD COLUMN IF NOT EXISTS returned_cpr_qty INT NOT NULL DEFAULT 0 AFTER cpr_qty;

CREATE TABLE IF NOT EXISTS cpr_manikins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  details TEXT NULL,
  category ENUM('standard', 'special') NOT NULL DEFAULT 'standard',
  color CHAR(7) NOT NULL DEFAULT '#2563eb',
  is_repair TINYINT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE cpr_manikins ADD COLUMN IF NOT EXISTS details TEXT NULL AFTER name;
ALTER TABLE cpr_manikins ADD COLUMN IF NOT EXISTS category ENUM('standard', 'special') NOT NULL DEFAULT 'standard' AFTER details;
ALTER TABLE cpr_manikins ADD COLUMN IF NOT EXISTS color CHAR(7) NOT NULL DEFAULT '#2563eb' AFTER category;
ALTER TABLE cpr_manikins ADD COLUMN IF NOT EXISTS is_repair TINYINT NOT NULL DEFAULT 0 AFTER color;

CREATE TABLE IF NOT EXISTS cpr_loan_manikins (
  loan_id INT NOT NULL,
  manikin_id INT NOT NULL,
  manikin_name VARCHAR(100) NOT NULL,
  is_returned TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (loan_id, manikin_id),
  INDEX (manikin_id),
  FOREIGN KEY (loan_id) REFERENCES cpr_loans(id) ON DELETE CASCADE,
  FOREIGN KEY (manikin_id) REFERENCES cpr_manikins(id) ON DELETE RESTRICT
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE cpr_loan_manikins ADD COLUMN IF NOT EXISTS is_returned TINYINT NOT NULL DEFAULT 0 AFTER manikin_name;

INSERT IGNORE INTO cpr_manikins (name, color) VALUES
  ('Tommy 1', '#2563EB'), ('Tommy 2', '#2563EB'), ('Tommy 3', '#2563EB'), ('Tommy 4', '#2563EB'),
  ('Taylor', '#2563EB'), ('Davin', '#2563EB'), ('Jacob', '#2563EB'), ('Edward', '#2563EB'),
  ('Madison', '#2563EB'), ('Angelina', '#2563EB'), ('Kimberly', '#2563EB'), ('Jasmine', '#2563EB'),
  ('Alexandra', '#2563EB'), ('Sarah', '#2563EB'), ('Morgan', '#2563EB');

UPDATE cpr_manikins SET color = '#2563EB' WHERE category = 'standard';

CREATE TABLE IF NOT EXISTS cpr_loan_items (       -- อุปกรณ์ที่ยืมเพิ่มเติม
  id INT AUTO_INCREMENT PRIMARY KEY,
  loan_id INT NOT NULL,
  item_name VARCHAR(200) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  returned_qty INT NOT NULL DEFAULT 0,
  FOREIGN KEY (loan_id) REFERENCES cpr_loans(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE cpr_loan_items ADD COLUMN IF NOT EXISTS returned_qty INT NOT NULL DEFAULT 0 AFTER qty;

CREATE TABLE IF NOT EXISTS cpr_return_items (     -- ตรวจสอบสภาพตอนคืน
  id INT AUTO_INCREMENT PRIMARY KEY,
  loan_id INT NOT NULL,
  item_name VARCHAR(200) NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  item_cond TINYINT NOT NULL DEFAULT 1,           -- 1=สมบูรณ์ 2=ชำรุด 3=สูญหาย
  detail VARCHAR(255),
  return_date DATE NULL,
  is_confirmed TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (loan_id) REFERENCES cpr_loans(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE cpr_return_items ADD COLUMN IF NOT EXISTS return_date DATE NULL AFTER detail;
ALTER TABLE cpr_return_items ADD COLUMN IF NOT EXISTS is_confirmed TINYINT NOT NULL DEFAULT 0 AFTER return_date;

UPDATE cpr_loans SET returned_cpr_qty = cpr_qty WHERE status = 2 AND returned_cpr_qty = 0;
UPDATE cpr_loan_manikins lm JOIN cpr_loans l ON l.id = lm.loan_id
  SET lm.is_returned = 1 WHERE l.status = 2 AND lm.is_returned = 0;
UPDATE cpr_loan_items li JOIN cpr_loans l ON l.id = li.loan_id
  SET li.returned_qty = li.qty WHERE l.status = 2 AND li.returned_qty = 0;
UPDATE cpr_return_items ri JOIN cpr_loans l ON l.id = ri.loan_id
  SET ri.is_confirmed = IF(l.status = 4, 0, 1);
UPDATE cpr_return_items ri JOIN cpr_loans l ON l.id = ri.loan_id
  SET ri.return_date = l.return_date WHERE ri.return_date IS NULL;
CREATE TABLE IF NOT EXISTS cpr_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'user',       -- admin | user
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cpr_settings (
  skey VARCHAR(50) PRIMARY KEY,
  svalue VARCHAR(255) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO cpr_settings (skey, svalue) VALUES ('total_cpr', '5');   -- จำนวนหุ่น CPR ทั้งหมด (แก้ได้ในหน้า "ตั้งค่า")
