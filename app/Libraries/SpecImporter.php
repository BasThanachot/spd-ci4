<?php

namespace App\Libraries;

/**
 * นำเข้าคุณลักษณะวัสดุอุปกรณ์จาก Excel
 * - หาแถวหัวตารางเอง (ต้องมีคอลัมน์ "รายการ") แล้วจับคอลัมน์จากชื่อหัว (สลับลำดับคอลัมน์ได้)
 * - ใช้ได้ทั้งไฟล์ต้นฉบับ และไฟล์ที่กด Export Excel จากหน้าระบบ
 */
class SpecImporter
{
    public const MODES = [
        'upsert'  => 'อัปเดตตามลำดับ — ลำดับที่มีอยู่แล้ว = แก้ไข, ลำดับใหม่ = เพิ่ม',
        'append'  => 'เพิ่มเป็นรายการใหม่ทั้งหมด — ต่อท้ายรายการเดิม (รันลำดับใหม่)',
        'replace' => 'แทนที่ทั้งหมด — ย้ายรายการเดิมทั้งหมดไปถังขยะ แล้วนำเข้าใหม่',
    ];

    public const LABELS = [
        'seq' => 'ลำดับ', 'nsn' => 'หมายเลขพัสดุ', 'item_name' => 'รายการ', 'unit' => 'หน่วยนับ',
        'unit_price' => 'ราคา', 'spec' => 'รายละเอียด', 'remark' => 'หมายเหตุ', 'image' => 'รูป',
    ];

    public const NO_NAME = '(ยังไม่ระบุชื่อรายการ)';

    public XlsxReader $reader;

    public function __construct(string $file)
    {
        $this->reader = new XlsxReader($file);
    }

    /** จัดช่องว่าง: ตัด nbsp/ช่องว่างซ้ำ, ตัดบรรทัดว่างซ้ำ */
    public static function clean(?string $s): ?string
    {
        if ($s === null) {
            return null;
        }
        $s = str_replace(["\u{00A0}", "\r\n", "\r", "\t"], [' ', "\n", "\n", ' '], $s);
        $s = preg_replace('/ {2,}/u', ' ', $s);
        $s = implode("\n", array_map('trim', explode("\n", trim($s))));
        $s = preg_replace("/\n{2,}/", "\n", $s);
        $s = str_replace(['[red][/red]', '[red] [/red]'], ['', ' '], $s);
        $s = trim($s);

        return $s === '' ? null : $s;
    }

    /** ตัดความยาวไม่ให้เกินคอลัมน์ (ไม่ตัดกลางแท็ก [red]) */
    private static function limit(?string $s, int $max): ?string
    {
        if ($s === null || mb_strlen($s) <= $max) {
            return $s;
        }
        $s = mb_substr(str_replace(['[red]', '[/red]'], '', $s), 0, $max);

        return $s;
    }

    private static function norm(string $h): string
    {
        return preg_replace('/\s+/u', '', mb_strtolower($h));
    }

    /** จับคอลัมน์จากข้อความหัวตาราง */
    private static function mapHeader(array $cells): array
    {
        $map = [];
        foreach ($cells as $col => $cell) {
            $h = self::norm($cell['text']);
            if ($h === '') {
                continue;
            }
            $field = null;
            if ($h === 'รายการ' || $h === 'ชื่อรายการ') {
                $field = 'item_name';
            } elseif ($h === 'ลำดับ' || $h === '#' || $h === 'ลำดับที่') {
                $field = 'seq';
            } elseif (strpos($h, 'หมายเลขพัสดุ') !== false || $h === 'nsn') {
                $field = 'nsn';
            } elseif (strpos($h, 'หน่วยนับ') !== false || $h === 'หน่วย') {
                $field = 'unit';
            } elseif (strpos($h, 'ราคา') !== false) {
                $field = 'unit_price';
            } elseif (strpos($h, 'รายละเอียด') !== false || strpos($h, 'คุณลักษณะ') !== false) {
                $field = 'spec';
            } elseif (strpos($h, 'รูป') !== false) {
                $field = 'image';
            } elseif (strpos($h, 'หมายเหตุ') !== false) {
                $field = 'remark';
            }
            if ($field && ! isset($map[$field])) {
                $map[$field] = $col;
            }
        }

        return $map;
    }

    private static function price(?string $s): ?string
    {
        if ($s === null) {
            return null;
        }
        $s = preg_replace('/[\s,\x{00A0}]|บาท/u', '', $s);

        return is_numeric($s) ? number_format(round((float) $s, 2), 2, '.', '') : null;
    }

    /**
     * อ่านไฟล์ -> ['sheet', 'header_row', 'columns', 'items', 'skipped', 'warnings']
     */
    public function parse(): array
    {
        $rows = $this->reader->rows();

        // หาแถวหัวตาราง (ใน 20 แถวแรก) ที่มีคอลัมน์ "รายการ"
        $headerRow = null;
        $map       = [];
        foreach (array_slice($rows, 0, 20, true) as $rn => $cells) {
            $m = self::mapHeader($cells);
            if (isset($m['item_name']) && count($m) >= 2) {
                $headerRow = $rn;
                $map       = $m;
                break;
            }
        }
        if ($headerRow === null) {
            throw new \RuntimeException('ไม่พบแถวหัวตาราง — ต้องมีคอลัมน์ชื่อ "รายการ" และอย่างน้อยอีก 1 คอลัมน์ เช่น "ลำดับ", "หมายเลขพัสดุ", "รายละเอียด/คุณลักษณะ"');
        }

        // รูป: แถวละ 1 รูป (เลือกรูปที่อยู่ในคอลัมน์ "รูป" ก่อน)
        $imgByRow = [];
        foreach ($this->reader->images() as $img) {
            if ($img['row'] <= $headerRow) {
                continue;
            }
            $inCol = isset($map['image']) && $img['col'] === $map['image'];
            if (! isset($imgByRow[$img['row']]) || ($inCol && ! $imgByRow[$img['row']]['in_col'])) {
                $imgByRow[$img['row']] = $img + ['in_col' => $inCol];
            }
        }

        $items    = [];
        $skipped  = [];
        $warnings = [];
        $lastRow  = max(array_merge(array_keys($rows), array_keys($imgByRow), [$headerRow]));

        for ($rn = $headerRow + 1; $rn <= $lastRow; $rn++) {
            $cells = $rows[$rn] ?? [];
            $get   = static function (string $f, bool $markup = false) use ($cells, $map) {
                if (! isset($map[$f], $cells[$map[$f]])) {
                    return null;
                }

                return self::clean($cells[$map[$f]][$markup ? 'markup' : 'text']);
            };

            $seqRaw = $get('seq');
            $item   = [
                'row'        => $rn,
                'seq'        => ($seqRaw !== null && is_numeric($seqRaw)) ? (int) $seqRaw : null,
                'nsn'        => self::limit($get('nsn'), 50),
                'item_name'  => self::limit($get('item_name', true), 500),
                'unit'       => self::limit($get('unit'), 50),
                'unit_price' => self::price($get('unit_price')),
                'spec'       => $get('spec', true),
                'remark'     => self::limit($get('remark', true), 500),
                'image'      => $imgByRow[$rn] ?? null,
            ];

            $hasData = $item['nsn'] || $item['item_name'] || $item['unit'] || $item['unit_price'] !== null
                || $item['spec'] || $item['remark'] || $item['image'];
            if (! $hasData) {
                if ($item['seq'] !== null) {
                    $skipped[] = ['row' => $rn, 'seq' => $item['seq'], 'reason' => 'มีแต่เลขลำดับ ไม่มีข้อมูลอื่น'];
                }
                continue;
            }
            if ($item['item_name'] === null) {
                $item['item_name'] = self::NO_NAME;
                $warnings[]        = 'แถว ' . $rn . ': ไม่มีชื่อรายการ — ใส่เป็น "' . self::NO_NAME . '"';
            }
            if ($get('unit_price') !== null && $item['unit_price'] === null) {
                $warnings[] = 'แถว ' . $rn . ': ราคา "' . $get('unit_price') . '" ไม่ใช่ตัวเลข — เว้นว่างไว้';
            }
            if ($item['image'] && ! in_array($item['image']['ext'], ['jpg', 'jpeg', 'png', 'gif'], true)) {
                $warnings[]    = 'แถว ' . $rn . ': รูปชนิด .' . $item['image']['ext'] . ' แสดงบนเว็บไม่ได้ — ข้ามรูปนี้';
                $item['image'] = null;
            }
            $items[] = $item;
        }

        return [
            'sheet'      => $this->reader->sheetName,
            'header_row' => $headerRow,
            'columns'    => $map,
            'items'      => $items,
            'skipped'    => $skipped,
            'warnings'   => $warnings,
        ];
    }

    /** เทียบข้อความแบบไม่สนแท็กสี (ใช้เมื่อไฟล์ไม่มีสี เช่นไฟล์ Export จากระบบ — ข้อความเหมือนเดิมให้คงสีเดิมไว้) */
    private static function samePlain($a, $b): bool
    {
        $p = static fn($v) => trim(str_replace(['[red]', '[/red]'], '', (string) $v));

        return $p($a) === $p($b);
    }

    /**
     * วางแผนว่าแต่ละแถวจะ เพิ่ม/แก้ไข/เหมือนเดิม/ข้าม
     * $existing = [seq => object แถวเดิมในฐาน] (เฉพาะที่ยังไม่ถูกลบ)
     * $replaceImages = false: รายการเดิมที่มีรูปแล้ว จะคงรูปเดิม (ใช้รูปจาก Excel เฉพาะรายการที่ยังไม่มีรูป)
     * คืน items ที่เติม 'action' (insert|update|same|dup), 'id', 'data' (ช่องที่จะบันทึก), 'changes'
     */
    public static function plan(array $items, string $mode, array $existing, int $nextSeq, bool $replaceImages = false): array
    {
        $fields = ['nsn', 'item_name', 'unit', 'unit_price', 'spec', 'remark'];
        $seen   = [];

        if ($mode === 'replace') {
            $maxSeq  = max(array_merge([0], array_filter(array_column($items, 'seq'), 'is_int')));
            $nextSeq = $maxSeq + 1;
        }

        foreach ($items as &$it) {
            $data = array_intersect_key($it, array_flip($fields));

            if ($mode === 'append') {
                $it += ['action' => 'insert', 'id' => null, 'changes' => [], 'data' => ['seq' => $nextSeq++] + $data];
                continue;
            }

            $seq = $it['seq'];
            if ($seq !== null && isset($seen[$seq])) {
                $it += ['action' => 'dup', 'id' => null, 'changes' => ['ลำดับ ' . $seq . ' ซ้ำกับแถว ' . $seen[$seq]], 'data' => []];
                continue;
            }
            if ($seq !== null) {
                $seen[$seq] = $it['row'];
            }

            $old = ($mode === 'upsert' && $seq !== null) ? ($existing[$seq] ?? null) : null;
            if (! $old) {
                $it += ['action' => 'insert', 'id' => null, 'changes' => [], 'data' => ['seq' => $seq ?? $nextSeq++] + $data];
                continue;
            }

            // แก้ไข: บันทึกเฉพาะช่องที่เปลี่ยนจริง
            $upd     = [];
            $changes = [];
            foreach ($fields as $f) {
                $new = $data[$f];
                $cur = $old->$f ?? null;
                if ($f === 'unit_price') {
                    $same = ($new === null && $cur === null) || ($new !== null && $cur !== null && (float) $new === (float) $cur);
                } elseif ($new !== null && strpos($new, '[red]') !== false) {
                    $same = (string) $new === (string) $cur;   // ในไฟล์มีสีแดง -> เทียบรวมสีด้วย
                } else {
                    $same = self::samePlain($new, $cur);      // ไฟล์ไม่มีสี (เช่นไฟล์ Export) -> คงสีเดิมไว้
                }
                if (! $same) {
                    $upd[$f]   = $new;
                    $changes[] = self::LABELS[$f];
                }
            }
            if ($it['image'] && $old->image && ! $replaceImages) {
                $it['image'] = null;   // คงรูปเดิม
            }
            if ($it['image']) {
                $changes[] = $old->image ? 'รูป (แทนรูปเดิม)' : 'รูป (เพิ่มใหม่)';
            }
            $it += [
                'action'  => $changes ? 'update' : 'same',
                'id'      => (int) $old->id,
                'changes' => $changes,
                'data'    => $upd,
            ];
        }
        unset($it);

        return $items;
    }
}
