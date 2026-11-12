-- ============================================================
-- spd_inspection.sql — ทะเบียนผลการตรวจรับ (รันครั้งเดียวในฐาน spd)
-- ปลอดภัยต่อการรันซ้ำ
-- ============================================================

-- แผนกควบคุม: ระบบหาเองจากชื่อแผนกที่มีคำว่า "ควบคุม" (ไม่ต้องตั้งค่า)

CREATE TABLE IF NOT EXISTS `inspection_register` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` INT UNSIGNED NULL,          -- คลัง (departments.id)
  `inspect_date` DATE NULL,                  -- วันที่
  `control_no` VARCHAR(100) NULL,            -- เลขควบคุม
  `admin_no` VARCHAR(100) NULL,              -- เลขธุรการ
  `kks_no` VARCHAR(100) NULL,                -- คคซ.
  `req_unit` VARCHAR(255) NULL,              -- หน่วยเบิก (กรอกเอง)
  `contract_no` VARCHAR(100) NULL,           -- เลขที่สัญญา
  `amount` VARCHAR(100) NULL,                -- จำนวน
  `items` TEXT NULL,                         -- รายการ
  `report_file` VARCHAR(255) NULL,           -- ไฟล์รายงานผลการตรวจรับ
  `fiscal_year` INT NULL,
  `created_at` DATETIME NULL, `created_by` INT UNSIGNED NULL,
  `updated_at` DATETIME NULL, `updated_by` INT UNSIGNED NULL,
  `deleted_at` DATETIME NULL, `deleted_by` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  KEY `idx_insp_date` (`inspect_date`),
  KEY `idx_insp_warehouse` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ถ้าเคยรันเวอร์ชันแรกไปแล้ว (มีคอลัมน์ affiliation) -> เปลี่ยนชื่อเป็น contract_no
ALTER TABLE `inspection_register`
  CHANGE COLUMN IF EXISTS `affiliation` `contract_no` VARCHAR(100) NULL;

-- ยกเลิกสิทธิ์รายบุคคล (ถ้าเคยรันเวอร์ชันที่เพิ่มคอลัมน์นี้ไปแล้ว)
ALTER TABLE `users` DROP COLUMN IF EXISTS `can_inspection`;

-- หน่วยเบิก: เปลี่ยนจากเลือก (req_department_id -> agencies) เป็นกรอกเอง (req_unit)
-- ย้ายชื่อหน่วยเดิมมาเป็นข้อความก่อน แล้วลบคอลัมน์เก่า (รันซ้ำ/ติดตั้งใหม่ได้)
ALTER TABLE `inspection_register`
  ADD COLUMN IF NOT EXISTS `req_unit` VARCHAR(255) NULL AFTER `kks_no`,
  ADD COLUMN IF NOT EXISTS `req_department_id` INT UNSIGNED NULL;
UPDATE `inspection_register` ir
  JOIN `agencies` a ON a.id = ir.req_department_id
SET ir.req_unit = a.agency_name
WHERE ir.req_unit IS NULL OR ir.req_unit = '';
ALTER TABLE `inspection_register` DROP COLUMN IF EXISTS `req_department_id`;
