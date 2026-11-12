-- ============================================================
-- spd_user_warehouses.sql — สิทธิ์เห็นใบเบิกพัสดุรายคลัง (รันซ้ำได้)
-- ปกติเห็นเฉพาะคลังของกำลังพลที่ผูกไว้ / แถวในตารางนี้ = คลังที่ admin เลือกเพิ่มให้ / admin เห็นทุกคลัง
-- ============================================================
CREATE TABLE IF NOT EXISTS `user_warehouses` (
  `user_id` INT UNSIGNED NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_id`, `department_id`),
  KEY `idx_uw_dept` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ดูผล: ใครเห็นคลังไหน
SELECT u.username, u.full_name, u.role,
       CASE WHEN u.role = 'admin' THEN 'ทุกคลัง (admin)'
            ELSE COALESCE(NULLIF(CONCAT_WS(' + ', pd.department_name,
                           GROUP_CONCAT(DISTINCT d.department_name ORDER BY d.department_code SEPARATOR ', ')), ''),
                          '(ไม่เห็นใบเบิก — ยังไม่ผูกกำลังพล)')
       END AS warehouses
FROM users u
LEFT JOIN personnel p        ON p.id = u.personnel_id
LEFT JOIN departments pd     ON pd.id = p.department_id
LEFT JOIN user_warehouses uw ON uw.user_id = u.id
LEFT JOIN departments d      ON d.id = uw.department_id AND (pd.id IS NULL OR d.id <> pd.id)
WHERE u.deleted_at IS NULL
GROUP BY u.id
ORDER BY warehouses, u.username;
