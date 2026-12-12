<?php

/**
 * app_helper — ฟังก์ชันช่วยเหลือเฉพาะระบบสารบรรณ อร. (พอร์ตจาก CI3)
 * โหลดอัตโนมัติผ่าน BaseController ($helpers)
 */

use Config\Database;

if (! function_exists('to_buddhist_year')) {
    /** คืนปี พ.ศ. ของวันที่ที่ระบุ (หรือวันนี้) */
    function to_buddhist_year(?string $date = null): int
    {
        $year = $date ? (int) date('Y', strtotime($date)) : (int) date('Y');

        return $year + 543;
    }
}

if (! function_exists('thai_month_names')) {
    function thai_month_names(bool $short = false): array
    {
        return $short
            ? [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.']
            : [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    }
}

if (! function_exists('thai_date')) {
    /** จัดรูปแบบวันที่เป็นข้อความไทย เช่น '2 กรกฎาคม 2569' */
    function thai_date($date = null, bool $short = false): string
    {
        $ts = is_int($date) ? $date : ($date ? strtotime($date) : time());
        if ($ts === false) {
            return '';
        }
        $day    = (int) date('j', $ts);
        $month  = (int) date('n', $ts);
        $months = thai_month_names($short);
        $be     = (int) date('Y', $ts) + 543;

        return $short
            ? $day . ' ' . $months[$month] . ' ' . substr((string) $be, -2)
            : $day . ' ' . $months[$month] . ' ' . $be;
    }
}

if (! function_exists('thai_datetime')) {
    function thai_datetime($date = null, bool $short = false): string
    {
        $ts = is_int($date) ? $date : ($date ? strtotime($date) : time());
        if ($ts === false) {
            return '';
        }

        return thai_date($ts, $short) . ' ' . date('H:i', $ts) . ' น.';
    }
}

if (! function_exists('to_fiscal_year_be')) {
    /**
     * คืนปีงบประมาณ (พ.ศ.) ของวันที่ — ปีงบเริ่ม ต.ค.
     * เดือน >= 10 นับเป็นปีงบถัดไป
     */
    function to_fiscal_year_be(?string $date = null): int
    {
        $ts    = $date ? strtotime($date) : time();
        $year  = (int) date('Y', $ts);
        $month = (int) date('n', $ts);
        if ($month >= 10) {
            $year++;
        }

        return $year + 543;
    }
}

if (! function_exists('generate_doc_no')) {
    /**
     * สร้างเลขหนังสือรันนิ่งรูปแบบ yyNNNNN (2 หลักท้ายของ พ.ศ. + ลำดับ 5 หลัก)
     * รีเซ็ตทุกปีงบประมาณ ใช้ ON DUPLICATE KEY UPDATE ปลอดภัยเมื่อเรียกพร้อมกัน
     *
     * @param string $type 'received' หรือ 'sent'
     * @return string|false
     */
    function generate_doc_no(string $type)
    {
        $db = Database::connect();

        $be = to_buddhist_year();
        $yy = substr((string) $be, -2);

        $ok = $db->query(
            'INSERT INTO doc_counters (counter_type, fiscal_year_be, last_number)
             VALUES (?, ?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$type, $be]
        );
        if (! $ok) {
            return false;
        }

        $row  = $db->query('SELECT LAST_INSERT_ID() AS next_number')->getRow();
        $next = (int) $row->next_number;

        return $yy . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('generate_delivery_unit_no')) {
    /**
     * สร้างเลขที่หน่วยจ่ายรูปแบบ ccNNNN/yy (2 หลักท้ายของรหัสคลัง + ลำดับ 4 หลัก + /ปีงบ)
     * รีเซ็ตตามปีงบประมาณและคลัง (requisition_counters)
     *
     * @return string|false
     */
    function generate_delivery_unit_no(int $departmentId, ?string $departmentCode, ?string $date = null)
    {
        $db = \Config\Database::connect();

        // ใช้ 2 หลักท้ายของรหัสคลัง: 701 -> 01, 702 -> 02, 703 -> 03
        $digits = preg_replace('/\D/', '', (string) $departmentCode);
        $cc     = $digits !== ''
            ? substr(str_pad($digits, 2, '0', STR_PAD_LEFT), -2)
            : strtoupper(substr(str_pad((string) $departmentCode, 2, '0'), 0, 2));
        $be = to_fiscal_year_be($date);

        $ok = $db->query(
            'INSERT INTO requisition_counters (department_id, fiscal_year_be, last_number)
             VALUES (?, ?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$departmentId, $be]
        );
        if (! $ok) {
            return false;
        }

        $row  = $db->query('SELECT LAST_INSERT_ID() AS next_number')->getRow();
        $next = (int) $row->next_number;

        // ต่อท้ายด้วย /ปีงบ 2 หลัก เช่น 030001/70
        return $cc . str_pad((string) $next, 4, '0', STR_PAD_LEFT) . '/' . substr((string) $be, -2);
    }
}

if (! function_exists('upload_attachment')) {
    /**
     * จัดการอัปโหลดไฟล์แนบ (ไม่บังคับ) — คืน array(success, path, error)
     * บันทึกไฟล์ที่ public/uploads/<subdir>/
     */
    function upload_attachment(string $field, string $subdir): array
    {
        $request = service('request');
        $file    = $request->getFile($field);

        if ($file === null || $file->getName() === '' || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => null, 'error' => null];
        }

        if (! $file->isValid()) {
            return ['success' => false, 'path' => null, 'error' => $file->getErrorString()];
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return ['success' => false, 'path' => null, 'error' => 'อนุญาตเฉพาะไฟล์ pdf, jpg, png'];
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return ['success' => false, 'path' => null, 'error' => 'ไฟล์ต้องไม่เกิน 5 MB'];
        }

        $targetDir = FCPATH . 'uploads/' . $subdir;
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return ['success' => true, 'path' => $subdir . '/' . $newName, 'error' => null];
    }
}

/* ---------- การตั้งค่าระบบ (system_settings) ---------- */

if (! function_exists('site_settings')) {
    /** อ่านแถวตั้งค่าระบบ (แคชไว้ต่อ 1 request) */
    function site_settings()
    {
        static $s = null;
        if ($s === null) {
            try {
                $s = (new \App\Models\SettingModel())->get() ?: false;
            } catch (\Throwable $e) {
                $s = false;
            }
        }

        return $s;
    }
}

if (! function_exists('site_setting')) {
    /** อ่านค่าตั้งค่ารายตัว พร้อมค่า default */
    function site_setting(string $key, string $default = ''): string
    {
        $s = site_settings();

        return ($s && ! empty($s->$key)) ? (string) $s->$key : $default;
    }
}

/* ---------- role / auth helpers ---------- */

if (! function_exists('current_user_id')) {
    function current_user_id()
    {
        return session()->get('user_id');
    }
}

if (! function_exists('current_role')) {
    function current_role()
    {
        return session()->get('role');
    }
}

if (! function_exists('is_admin')) {
    function is_admin(): bool
    {
        return current_role() === 'admin';
    }
}

if (! function_exists('can_edit_documents')) {
    /** แก้ไขหนังสือรับ/ส่งได้เฉพาะ admin และ staff */
    function can_edit_documents(): bool
    {
        return in_array(current_role(), ['admin', 'staff'], true);
    }
}

/* ---------- ทะเบียนผลการตรวจรับ (แผนกควบคุม) ---------- */

// สวิตช์: true = ตอนนี้เปิดให้เฉพาะผู้ดูแลระบบ / false = เปิดให้แผนกควบคุมด้วย
if (! defined('INSPECTION_ADMIN_ONLY')) {
    define('INSPECTION_ADMIN_ONLY', false);
}

if (! function_exists('current_department_id')) {
    /** แผนกของผู้ใช้ที่ล็อกอิน (users.personnel_id -> personnel.department_id) แคชต่อ request */
    function current_department_id(): int
    {
        static $dept = null;
        if ($dept === null) {
            $row = \Config\Database::connect()->table('users u')
                ->select('p.department_id')
                ->join('personnel p', 'p.id = u.personnel_id', 'left')
                ->where('u.id', current_user_id())
                ->get()->getRow();
            $dept = ($row && $row->department_id) ? (int) $row->department_id : 0;
        }

        return $dept;
    }
}

if (! function_exists('control_department_id')) {
    /** id ของแผนกควบคุม — หาจากชื่อแผนกที่มีคำว่า "ควบคุม" (แคชต่อ request) */
    function control_department_id(): int
    {
        static $id = null;
        if ($id === null) {
            $row = \Config\Database::connect()->table('departments')
                ->select('id')
                ->like('department_name', 'ควบคุม')
                ->where('deleted_at', null)
                ->orderBy('id')
                ->get()->getRow();
            $id = $row ? (int) $row->id : 0;
        }

        return $id;
    }
}

if (! function_exists('can_use_inspection')) {
    /** ใช้ทะเบียนผลการตรวจรับได้ไหม: admin เสมอ + แผนกควบคุม (เมื่อปิดสวิตช์ admin-only) */
    function can_use_inspection(): bool
    {
        if (is_admin()) {
            return true;
        }
        if (INSPECTION_ADMIN_ONLY) {
            return false;
        }
        $controlDept = control_department_id();

        return $controlDept > 0 && current_department_id() === $controlDept;
    }
}

/* ---------- คุณลักษณะวัสดุอุปกรณ์: สิทธิ์แก้ไข ---------- */

if (! function_exists('specs_permission_ready')) {
    /** มีคอลัมน์ users.can_edit_specs แล้วหรือยัง (รัน spd_material_specs.sql แล้ว) */
    function specs_permission_ready(): bool
    {
        static $ok = null;
        if ($ok === null) {
            try {
                $ok = Database::connect()->fieldExists('can_edit_specs', 'users');
            } catch (\Throwable $e) {
                $ok = false;
            }
        }

        return $ok;
    }
}

if (! function_exists('can_edit_specs')) {
    /** เพิ่ม/แก้ไข/ลบคุณลักษณะวัสดุได้ไหม: admin เสมอ + ผู้ที่ admin ติ๊กอนุญาต (users.can_edit_specs) */
    function can_edit_specs(): bool
    {
        static $can = null;
        if ($can !== null) {
            return $can;
        }
        if (is_admin()) {
            return $can = true;
        }
        if (! specs_permission_ready()) {
            return $can = false;
        }
        $row = Database::connect()->table('users')->select('can_edit_specs')
            ->where('id', current_user_id())->get()->getRow();

        return $can = ($row && (int) $row->can_edit_specs === 1);
    }
}

if (! function_exists('spec_html')) {
    /**
     * แสดงข้อความคุณลักษณะ: escape ก่อน แล้วแปลง [red]...[/red] เป็นตัวแดง
     * $nl2br = true ขึ้นบรรทัดใหม่ตามข้อความ
     */
    function spec_html(?string $text, bool $nl2br = false): string
    {
        $html = esc((string) $text);
        $html = preg_replace('/\[red\](.*?)\[\/red\]/su', '<span style="color:#dc2626">$1</span>', $html);

        return $nl2br ? nl2br($html) : $html;
    }
}

if (! function_exists('spec_plain')) {
    /** ตัดแท็ก [red] ออก (ใช้กับ title, ชื่อในป๊อปอัป, log) */
    function spec_plain(?string $text): string
    {
        return str_replace(['[red]', '[/red]'], '', (string) $text);
    }
}

/* ---------- ใบเบิกพัสดุ: คลังที่ผู้ใช้เห็นได้ ---------- */

if (! function_exists('allowed_warehouse_ids')) {
    /**
     * คลัง (departments.id) ที่ผู้ใช้ปัจจุบันเห็นในใบเบิกพัสดุ — null = ทุกคลัง
     * admin = ทุกคลัง
     * คนอื่น = คลังของกำลังพลที่ผูกไว้ + คลังที่ admin เลือกเพิ่มให้ (user_warehouses)
     * ไม่ได้ผูกกำลังพลและไม่มีคลังที่เลือกไว้ = ไม่เห็นใบเบิกเลย
     */
    function allowed_warehouse_ids(): ?array
    {
        static $ids = false;
        if ($ids !== false) {
            return $ids;
        }
        if (is_admin()) {
            return $ids = null;
        }

        try {
            $rows = Database::connect()->table('user_warehouses')
                ->select('department_id')->where('user_id', current_user_id())
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            $rows = [];   // ยังไม่ได้รัน spd_user_warehouses.sql
        }
        $ids = array_map('intval', array_column($rows, 'department_id'));
        if (current_department_id() > 0) {
            $ids[] = current_department_id();
        }

        return $ids = array_values(array_unique($ids));
    }
}

if (! function_exists('can_see_warehouse')) {
    function can_see_warehouse(int $departmentId): bool
    {
        $allowed = allowed_warehouse_ids();

        return $allowed === null || in_array($departmentId, $allowed, true);
    }
}

if (! function_exists('user_warehouse_ids')) {
    /** คลังที่ตั้งไว้ให้ผู้ใช้คนหนึ่ง (ใช้ในหน้าจัดการผู้ใช้) */
    function user_warehouse_ids(int $userId): array
    {
        try {
            $rows = Database::connect()->table('user_warehouses')
                ->select('department_id')->where('user_id', $userId)->get()->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }

        return array_map('intval', array_column($rows, 'department_id'));
    }
}

if (! function_exists('save_user_warehouses')) {
    /** บันทึกคลังที่ผู้ใช้เห็นได้ (ลบของเดิมแล้วใส่ใหม่) */
    function save_user_warehouses(int $userId, array $departmentIds): void
    {
        $db = Database::connect();
        $db->table('user_warehouses')->where('user_id', $userId)->delete();
        $ids = array_unique(array_filter(array_map('intval', $departmentIds)));
        foreach ($ids as $deptId) {
            $db->table('user_warehouses')->insert(['user_id' => $userId, 'department_id' => $deptId]);
        }
    }
}

if (! function_exists('can_manage_requisition')) {
    /** ลงรับ/แก้ไข/ลบ/สั่งจ่ายใบเบิกได้ไหม = มีคลังที่เห็นได้อย่างน้อย 1 คลัง (admin ได้เสมอ) */
    function can_manage_requisition(): bool
    {
        $allowed = allowed_warehouse_ids();

        return $allowed === null || $allowed !== [];
    }
}

/* ---------- ประวัติการใช้งาน (activity_logs) ---------- */

if (! function_exists('log_activity')) {
    /**
     * บันทึกว่าใครทำอะไร — ไม่ให้ error ของ log ทำให้งานหลักล้ม
     * $detail: string หรือ array (จะเก็บเป็นข้อความบรรทัดละรายการ)
     */
    function log_activity(string $module, string $action, ?int $recordId = null, ?string $label = null, $detail = null): void
    {
        try {
            if (is_array($detail)) {
                $detail = $detail ? implode("\n", $detail) : null;
            }
            $session = session();
            Database::connect()->table('activity_logs')->insert([
                'user_id'      => $session->get('user_id'),
                'username'     => $session->get('username'),
                'full_name'    => $session->get('full_name'),
                'module'       => $module,
                'action'       => $action,
                'record_id'    => $recordId,
                'record_label' => $label,
                'detail'       => $detail,
                'ip_address'   => service('request')->getIPAddress(),
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'log_activity failed: ' . $e->getMessage());
        }
    }
}

if (! function_exists('diff_fields')) {
    /**
     * เทียบค่าเก่า/ใหม่ คืนรายการ "ชื่อช่อง: เก่า → ใหม่" เฉพาะช่องที่เปลี่ยน
     * $labels = [field => ชื่อภาษาไทย], $display = [field => callable(value) => ข้อความ]
     */
    function diff_fields($old, array $new, array $labels, array $display = []): array
    {
        $out = [];
        foreach ($labels as $f => $label) {
            if (! array_key_exists($f, $new)) {
                continue;
            }
            $a = is_object($old) ? ($old->$f ?? null) : ($old[$f] ?? null);
            $b = $new[$f];
            if ((string) $a === (string) $b) {
                continue;
            }
            $fmt = $display[$f] ?? static fn($v) => ($v === null || $v === '') ? '-' : (string) $v;
            $out[] = $label . ': ' . $fmt($a) . ' → ' . $fmt($b);
        }

        return $out;
    }
}

if (! function_exists('action_label')) {
    function action_label(string $action): string
    {
        return [
            'create' => 'เพิ่ม/ลงรับ', 'update' => 'แก้ไข', 'delete' => 'ลบ', 'restore' => 'กู้คืน',
            'deliver' => 'สั่งจ่าย', 'cancel_delivery' => 'ยกเลิกสั่งจ่าย', 'import' => 'นำเข้า Excel',
        ][$action] ?? $action;
    }
}

