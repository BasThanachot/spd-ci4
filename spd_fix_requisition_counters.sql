-- ============================================================
-- spd_fix_requisition_counters.sql — ตั้งตัวนับเลขที่หน่วยจ่าย ปีงบ 2570 ให้ตรงกับเลขที่ใช้จริง
-- สร้างแถวให้ทุกแผนก/คลัง (มีอยู่แล้ว = อัปเดต) — รันซ้ำได้
-- ============================================================

INSERT INTO requisition_counters (department_id, fiscal_year_be, last_number)
SELECT d.id, 2570,
       COALESCE((
         SELECT MAX(CAST(RIGHT(SUBSTRING_INDEX(r.delivery_unit_no, '/', 1), 4) AS UNSIGNED))
         FROM documents_requisition r
         WHERE r.department_id = d.id
           AND r.deleted_at IS NULL
           AND LEFT(r.delivery_unit_no, 2) = RIGHT(CONCAT('00', d.department_code), 2)
           AND r.receive_date BETWEEN '2026-10-01' AND '2027-09-30'
       ), 0)
FROM departments d
WHERE d.deleted_at IS NULL
ON DUPLICATE KEY UPDATE last_number = VALUES(last_number);

-- ดูผล: ใบถัดไปของแต่ละคลังจะได้เลขในคอลัมน์ next_no
SELECT d.department_code, d.department_name, c.fiscal_year_be, c.last_number,
       CONCAT(RIGHT(CONCAT('00', d.department_code), 2), LPAD(c.last_number + 1, 4, '0'), '/', RIGHT(c.fiscal_year_be, 2)) AS next_no
FROM requisition_counters c
JOIN departments d ON d.id = c.department_id
WHERE c.fiscal_year_be = 2570
ORDER BY d.department_code;
