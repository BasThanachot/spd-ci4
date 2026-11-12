-- ============================================================
-- spd_check_inspection.sql — ใครใช้ทะเบียนผลการตรวจรับได้บ้าง (อ่านอย่างเดียว)
-- แผนกควบคุม = แผนกแรกที่ชื่อมีคำว่า "ควบคุม"
-- ============================================================
SELECT u.username, u.full_name, u.role, u.personnel_id,
       d.department_name AS personnel_dept,
       CASE
         WHEN u.role = 'admin'                         THEN 'OK (admin)'
         WHEN u.personnel_id IS NULL                   THEN 'ยังไม่ได้ผูกกำลังพล'
         WHEN p.id IS NULL OR p.deleted_at IS NOT NULL THEN 'กำลังพลไม่มีอยู่/ถูกลบ'
         WHEN p.department_id IS NULL                  THEN 'กำลังพลยังไม่มีแผนก'
         WHEN p.department_id <> (SELECT id FROM departments
                                  WHERE department_name LIKE '%ควบคุม%' AND deleted_at IS NULL
                                  ORDER BY id LIMIT 1) THEN 'ไม่ได้อยู่แผนกควบคุม'
         ELSE 'OK (แผนกควบคุม)'
       END AS status
FROM users u
LEFT JOIN personnel p   ON p.id = u.personnel_id
LEFT JOIN departments d ON d.id = p.department_id
WHERE u.deleted_at IS NULL
ORDER BY status, u.username;
