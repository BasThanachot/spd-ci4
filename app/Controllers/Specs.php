<?php

namespace App\Controllers;

use App\Libraries\SpecImporter;
use App\Libraries\XlsxReader;
use App\Models\MaterialSpecModel;

/**
 * คุณลักษณะรายการจัดหาวัสดุอุปกรณ์
 * ดู: ผู้ใช้ทุกคนที่ล็อกอิน
 * เพิ่ม/แก้ไข/ลบ/กู้คืน: admin + ผู้ที่ admin อนุญาต (ติ๊ก "แก้ไขคุณลักษณะวัสดุ" ในหน้าจัดการผู้ใช้)
 */
class Specs extends BaseController
{
    private MaterialSpecModel $specs;

    private array $labels = [
        'seq' => 'ลำดับ', 'nsn' => 'หมายเลขพัสดุ', 'item_name' => 'รายการ', 'unit' => 'หน่วยนับ',
        'unit_price' => 'ราคา:หน่วย', 'spec' => 'รายละเอียด/คุณลักษณะ', 'remark' => 'หมายเหตุ',
    ];

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->specs = new MaterialSpecModel();
    }

    /** กันคนที่ไม่มีสิทธิ์แก้ไข */
    private function guardEdit()
    {
        if (! can_edit_specs()) {
            return redirect()->to('specs')->with('error', 'คุณมีสิทธิ์ดูอย่างเดียว (แก้ไขได้เฉพาะผู้ดูแลระบบหรือผู้ที่ได้รับอนุญาต)');
        }

        return null;
    }

    private function rules(): array
    {
        return [
            'seq'        => 'permit_empty|integer',
            'nsn'        => 'permit_empty|max_length[50]',
            'item_name'  => 'required|max_length[500]',
            'unit'       => 'permit_empty|max_length[50]',
            'unit_price' => 'permit_empty|decimal',
            'spec'       => 'permit_empty',
            'remark'     => 'permit_empty|max_length[500]',
        ];
    }

    private function messages(): array
    {
        return [
            'item_name'  => ['required' => 'กรุณากรอกรายการ'],
            'unit_price' => ['decimal' => 'ราคาต้องเป็นตัวเลข'],
            'seq'        => ['integer' => 'ลำดับต้องเป็นตัวเลข'],
        ];
    }

    private function postData(): array
    {
        $p     = fn($f) => trim((string) $this->request->getPost($f));
        $price = str_replace(',', '', $p('unit_price'));

        return [
            'seq'        => $p('seq') === '' ? null : (int) $p('seq'),
            'nsn'        => $p('nsn') ?: null,
            'item_name'  => $p('item_name'),
            'unit'       => $p('unit') ?: null,
            'unit_price' => $price === '' ? null : $price,
            'spec'       => $p('spec') ?: null,
            'remark'     => $p('remark') ?: null,
        ];
    }

    /** อัปโหลดรูปอ้างอิง (jpg/png ไม่เกิน 5MB) — คืน [success, path, error] */
    private function uploadImage(): array
    {
        $file = $this->request->getFile('image');
        if ($file === null || $file->getName() === '' || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => null, 'error' => null];
        }
        if (! $file->isValid()) {
            return ['success' => false, 'path' => null, 'error' => $file->getErrorString()];
        }
        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png'], true) || strpos((string) $file->getMimeType(), 'image/') !== 0) {
            return ['success' => false, 'path' => null, 'error' => 'รูปอ้างอิงต้องเป็นไฟล์ jpg หรือ png'];
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return ['success' => false, 'path' => null, 'error' => 'รูปต้องไม่เกิน 5 MB'];
        }
        $dir = FCPATH . 'uploads/specs';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($dir, $name);

        return ['success' => true, 'path' => 'specs/' . $name, 'error' => null];
    }

    public function index()
    {
        return $this->render('specs/index', [
            'title'    => 'คุณลักษณะวัสดุอุปกรณ์',
            'items'    => $this->specs->getList(),
            'can_edit' => can_edit_specs(),
        ]);
    }

    public function view($id)
    {
        $item = $this->specs->findWithJoins($id);
        if (! $item) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('specs/view', [
            'title'    => 'รายละเอียดคุณลักษณะ',
            'item'     => $item,
            'can_edit' => can_edit_specs(),
        ]);
    }

    public function create()
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->rules(), $this->messages())) {
            $up = $this->uploadImage();
            if (! $up['success']) {
                $uploadError = $up['error'];
            } else {
                $data = $this->postData();
                // ลำดับรันอัตโนมัติ (ไม่ใช้ค่าจากฟอร์ม) — คำนวณตอนบันทึกจริง
                $data['seq'] = $this->specs->nextSeq();
                $this->specs->insert($data + [
                    'image'      => $up['path'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => current_user_id(),
                ]);
                log_activity('specs', 'create', (int) $this->specs->getInsertID(), $data['nsn'] ?: spec_plain($data['item_name']), spec_plain($data['item_name']));

                return redirect()->to('specs')->with('success', 'เพิ่มรายการเรียบร้อยแล้ว');
            }
        }

        return $this->render('specs/form', [
            'title'        => 'เพิ่มคุณลักษณะวัสดุอุปกรณ์',
            'item'         => null,
            'next_seq'     => $this->specs->nextSeq(),
            'upload_error' => $uploadError,
        ]);
    }

    public function edit($id)
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $item = $this->specs->find($id);
        if (! $item) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->rules(), $this->messages())) {
            $up = $this->uploadImage();
            if (! $up['success']) {
                $uploadError = $up['error'];
            } else {
                $data    = $this->postData();
                $changes = diff_fields($item, $data, $this->labels);
                $update  = $data + ['updated_at' => date('Y-m-d H:i:s'), 'updated_by' => current_user_id()];
                if ($up['path']) {
                    $update['image'] = $up['path'];
                    $changes[]       = 'เปลี่ยนรูปอ้างอิง';
                }
                $this->specs->update($id, $update);
                if ($changes) {
                    log_activity('specs', 'update', (int) $id, $data['nsn'] ?: spec_plain($data['item_name']), $changes);
                }

                return redirect()->to('specs')->with('success', 'แก้ไขรายการเรียบร้อยแล้ว');
            }
        }

        return $this->render('specs/form', [
            'title'        => 'แก้ไขคุณลักษณะวัสดุอุปกรณ์',
            'item'         => $item,
            'next_seq'     => null,
            'upload_error' => $uploadError,
        ]);
    }

    public function delete($id)
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $item = $this->specs->find($id);
        if ($item) {
            $this->specs->update($id, ['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => current_user_id()]);
            log_activity('specs', 'delete', (int) $id, $item->nsn ?: spec_plain($item->item_name), spec_plain($item->item_name));
        }

        return redirect()->to('specs')->with('success', 'ลบรายการเรียบร้อยแล้ว');
    }

    /** ลบรูปอ้างอิง (ปุ่มถังขยะบนรูปในหน้าแก้ไข) */
    public function deleteImage($id)
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $item = $this->specs->find($id);
        if (! $item) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if ($item->image) {
            $this->specs->update($id, ['image' => null, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => current_user_id()]);
            log_activity('specs', 'update', (int) $id, $item->nsn ?: spec_plain($item->item_name), 'ลบรูปอ้างอิง');
        }

        return redirect()->to('specs/edit/' . $id)->with('success', 'ลบรูปอ้างอิงเรียบร้อยแล้ว');
    }

    /* ================= นำเข้าจาก Excel ================= */

    private function importDir(): string
    {
        $dir = WRITEPATH . 'uploads/specs_import/';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** ลบไฟล์นำเข้าที่ค้างเกิน 1 วัน */
    private function cleanupImports(): void
    {
        foreach (glob($this->importDir() . '*.xlsx') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
    }

    /** ขนาดอัปโหลดสูงสุดที่เซิร์ฟเวอร์รับได้ (ข้อความ) */
    private function maxUpload(): string
    {
        $toBytes = static function ($v) {
            $v = trim((string) $v);
            $n = (float) $v;
            switch (strtolower(substr($v, -1))) {
                case 'g': $n *= 1024;
                // no break
                case 'm': $n *= 1024;
                // no break
                case 'k': $n *= 1024;
            }

            return $n;
        };
        $bytes = min($toBytes(ini_get('upload_max_filesize')), $toBytes(ini_get('post_max_size')));

        return $bytes > 0 ? round($bytes / 1048576) . ' MB' : '-';
    }

    /** รายการเดิมในฐาน [seq => แถว] (เฉพาะที่ยังไม่ถูกลบ) */
    private function existingBySeq(): array
    {
        $map = [];
        foreach ($this->specs->orderBy('id')->findAll() as $r) {
            if ($r->seq !== null && ! isset($map[(int) $r->seq])) {
                $map[(int) $r->seq] = $r;
            }
        }

        return $map;
    }

    /** อ่านไฟล์ + วางแผนนำเข้า */
    private function buildImportPlan(array $job): array
    {
        $imp    = new SpecImporter($this->importDir() . $job['file']);
        $parsed = $imp->parse();
        $parsed['items'] = SpecImporter::plan(
            $parsed['items'],
            $job['mode'],
            $job['mode'] === 'upsert' ? $this->existingBySeq() : [],
            $this->specs->nextSeq(),
            (bool) $job['replace_images']
        );

        return [$imp, $parsed];
    }

    /** งานนำเข้าที่ค้างอยู่ใน session (null = ไม่มี/ไฟล์หาย) */
    private function importJob(): ?array
    {
        $job = session()->get('specs_import');
        if (! $job || ! is_file($this->importDir() . ($job['file'] ?? ''))) {
            session()->remove('specs_import');

            return null;
        }

        return $job;
    }

    /** หน้าอัปโหลดไฟล์ Excel */
    public function import()
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $error = null;

        if ($this->request->getMethod() === 'post') {
            $file    = $this->request->getFile('excel');
            $mode    = (string) $this->request->getPost('mode');
            $mode    = isset(SpecImporter::MODES[$mode]) ? $mode : 'upsert';
            $replace = (bool) $this->request->getPost('replace_images');

            if (! XlsxReader::available()) {
                $error = 'เซิร์ฟเวอร์ยังไม่ได้เปิด PHP extension "zip" — เปิด extension=zip ใน php.ini แล้วรีสตาร์ต Apache';
            } elseif ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
                $error = 'กรุณาเลือกไฟล์ Excel';
            } elseif (! $file->isValid()) {
                $error = 'อัปโหลดไม่สำเร็จ: ' . $file->getErrorString() . ' (ขนาดสูงสุด ' . $this->maxUpload() . ')';
            } elseif (strtolower($file->getClientExtension()) !== 'xlsx') {
                $error = 'รองรับเฉพาะไฟล์ .xlsx — ถ้าเป็น .xls ให้เปิดใน Excel แล้ว "บันทึกเป็น" .xlsx ก่อน';
            } else {
                $this->cleanupImports();
                $old = session()->get('specs_import');
                if ($old) {
                    @unlink($this->importDir() . $old['file']);
                }

                $name = bin2hex(random_bytes(8)) . '.xlsx';
                $orig = $file->getClientName();
                $file->move($this->importDir(), $name);
                $job = ['file' => $name, 'orig' => $orig, 'mode' => $mode, 'replace_images' => $replace];

                try {
                    [, $parsed] = $this->buildImportPlan($job);
                    if (! $parsed['items']) {
                        throw new \RuntimeException('ไม่พบข้อมูลใต้แถวหัวตาราง');
                    }
                    session()->set('specs_import', $job);

                    return redirect()->to('specs/import/preview');
                } catch (\RuntimeException $e) {
                    @unlink($this->importDir() . $name);
                    $error = $e->getMessage();
                } catch (\Throwable $e) {
                    @unlink($this->importDir() . $name);
                    log_message('error', 'specs import: ' . $e->getMessage());
                    $error = 'อ่านไฟล์ไม่ได้ — ไฟล์อาจเสียหายหรือไม่ใช่รูปแบบ .xlsx';
                }
            }
        }

        return $this->render('specs/import', [
            'title'      => 'นำเข้าคุณลักษณะวัสดุจาก Excel',
            'error'      => $error,
            'modes'      => SpecImporter::MODES,
            'max_upload' => $this->maxUpload(),
            'zip_ok'     => XlsxReader::available(),
        ]);
    }

    /** ตรวจสอบก่อนนำเข้า */
    public function importPreview()
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $job = $this->importJob();
        if (! $job) {
            return redirect()->to('specs/import')->with('error', 'ไม่พบไฟล์ที่อัปโหลด กรุณาอัปโหลดใหม่');
        }
        [, $parsed] = $this->buildImportPlan($job);

        return $this->render('specs/import_preview', [
            'title'  => 'ตรวจสอบข้อมูลก่อนนำเข้า',
            'job'    => $job,
            'parsed' => $parsed,
            'counts' => array_count_values(array_column($parsed['items'], 'action')),
            'images' => count(array_filter(array_column($parsed['items'], 'image'))),
            'active' => $this->specs->countAllResults(),
            'modes'  => SpecImporter::MODES,
        ]);
    }

    /** บันทึกรูปจาก Excel ลง public/uploads/specs (ย่อเหลือไม่เกิน 1000px ถ้ามี GD) */
    private function saveImportImage(XlsxReader $reader, array $img): ?string
    {
        $data = $reader->imageData($img['path']);
        if ($data === null) {
            return null;
        }
        $ext = $img['ext'] === 'jpeg' ? 'jpg' : $img['ext'];
        $dir = FCPATH . 'uploads/specs/';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(10)) . '.' . $ext;

        if (function_exists('imagecreatefromstring') && in_array($ext, ['jpg', 'png'], true)) {
            $src = @imagecreatefromstring($data);
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                if (max($w, $h) > 1000) {
                    $k   = 1000 / max($w, $h);
                    $dst = imagecreatetruecolor((int) round($w * $k), (int) round($h * $k));
                    if ($ext === 'png') {
                        imagealphablending($dst, false);
                        imagesavealpha($dst, true);
                    }
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
                    $ok = $ext === 'png' ? imagepng($dst, $dir . $name, 6) : imagejpeg($dst, $dir . $name, 85);
                    imagedestroy($dst);
                    imagedestroy($src);
                    if ($ok) {
                        return 'specs/' . $name;
                    }
                } else {
                    imagedestroy($src);
                }
            }
        }

        return file_put_contents($dir . $name, $data) !== false ? 'specs/' . $name : null;
    }

    /** ยืนยันนำเข้า */
    public function importConfirm()
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $job = $this->importJob();
        if (! $job) {
            return redirect()->to('specs/import')->with('error', 'ไม่พบไฟล์ที่อัปโหลด กรุณาอัปโหลดใหม่');
        }
        @set_time_limit(300);

        [$imp, $parsed] = $this->buildImportPlan($job);
        $db     = \Config\Database::connect();
        $now    = date('Y-m-d H:i:s');
        $uid    = current_user_id();
        $counts = ['insert' => 0, 'update' => 0, 'same' => 0, 'dup' => 0, 'image' => 0, 'deleted' => 0];

        $db->transStart();
        if ($job['mode'] === 'replace') {
            $db->table('material_specs')->where('deleted_at', null)
               ->update(['deleted_at' => $now, 'deleted_by' => $uid]);
            $counts['deleted'] = $db->affectedRows();
        }
        foreach ($parsed['items'] as $it) {
            $counts[$it['action']]++;
            if ($it['action'] !== 'insert' && $it['action'] !== 'update') {
                continue;
            }
            $row = $it['data'];
            if ($it['image'] && ($path = $this->saveImportImage($imp->reader, $it['image']))) {
                $row['image'] = $path;
                $counts['image']++;
            }
            if ($it['action'] === 'insert') {
                $db->table('material_specs')->insert($row + ['created_at' => $now, 'created_by' => $uid]);
            } else {
                $db->table('material_specs')->where('id', $it['id'])->update($row + ['updated_at' => $now, 'updated_by' => $uid]);
            }
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('specs/import/preview')->with('error', 'นำเข้าไม่สำเร็จ — ไม่มีการเปลี่ยนแปลงข้อมูล');
        }

        @unlink($this->importDir() . $job['file']);
        session()->remove('specs_import');

        $summary = array_filter([
            'โหมด: ' . explode(' — ', SpecImporter::MODES[$job['mode']])[0],
            $counts['deleted'] ? 'ย้ายรายการเดิมไปถังขยะ ' . $counts['deleted'] . ' รายการ' : null,
            'เพิ่ม ' . $counts['insert'] . ' · แก้ไข ' . $counts['update'] . ' · เหมือนเดิม ' . $counts['same']
                . ($counts['dup'] ? ' · ข้าม (ลำดับซ้ำ) ' . $counts['dup'] : ''),
            'รูป ' . $counts['image'] . ' รูป',
        ]);
        log_activity('specs', 'import', null, $job['orig'], $summary);

        return redirect()->to('specs')->with('success',
            'นำเข้าเรียบร้อย: เพิ่ม ' . $counts['insert'] . ' รายการ, แก้ไข ' . $counts['update'] . ' รายการ, รูป ' . $counts['image'] . ' รูป');
    }

    /** ยกเลิกการนำเข้า */
    public function importCancel()
    {
        $job = session()->get('specs_import');
        if ($job) {
            @unlink($this->importDir() . $job['file']);
            session()->remove('specs_import');
        }

        return redirect()->to('specs')->with('success', 'ยกเลิกการนำเข้าแล้ว');
    }

    public function trashed()
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }

        return $this->render('specs/trashed', [
            'title' => 'คุณลักษณะวัสดุอุปกรณ์ที่ถูกลบ',
            'items' => $this->specs->getDeleted(),
        ]);
    }

    public function restore($id)
    {
        if ($r = $this->guardEdit()) {
            return $r;
        }
        $this->specs->update($id, ['deleted_at' => null, 'deleted_by' => null]);
        $item = $this->specs->find($id);
        log_activity('specs', 'restore', (int) $id, $item ? ($item->nsn ?: spec_plain($item->item_name)) : null);

        return redirect()->to('specs/trashed')->with('success', 'กู้คืนรายการเรียบร้อยแล้ว');
    }
}
