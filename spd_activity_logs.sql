-- ============================================================
-- spd_activity_logs.sql — เก็บประวัติการใช้งาน (ใครทำอะไร เมื่อไร) — รันซ้ำได้
-- ============================================================
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `username` VARCHAR(50) NULL,
  `full_name` VARCHAR(150) NULL,
  `module` VARCHAR(50) NOT NULL,          -- เช่น requisition
  `action` VARCHAR(30) NOT NULL,          -- create / update / delete / restore / deliver / cancel_delivery
  `record_id` INT UNSIGNED NULL,
  `record_label` VARCHAR(100) NULL,       -- เช่น เลขที่หน่วยจ่าย
  `detail` TEXT NULL,                     -- รายละเอียด / ค่าที่เปลี่ยน (ก่อน -> หลัง)
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_record` (`module`, `record_id`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
