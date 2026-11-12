-- ============================================================
-- spd_requisition_add_fy_suffix.sql — เติม /ปีงบ ให้เลขที่หน่วยจ่ายที่ออกไปแล้วในปีงบ 70
-- 010001 -> 010001/70  (เฉพาะใบที่วันที่รับอยู่ในปีงบ 70 และยังไม่มี /)
-- เลขเก่าปีงบ 69 (91xxxx/93xxxx) ไม่แตะ — รันซ้ำได้
-- ============================================================
UPDATE documents_requisition
SET delivery_unit_no = CONCAT(delivery_unit_no, '/70')
WHERE receive_date BETWEEN '2026-10-01' AND '2027-09-30'
  AND delivery_unit_no IS NOT NULL
  AND delivery_unit_no <> ''
  AND delivery_unit_no NOT LIKE '%/%';

SELECT id, department_id, delivery_unit_no, receive_date, deleted_at
FROM documents_requisition
WHERE receive_date >= '2026-10-01'
ORDER BY department_id, delivery_unit_no;
