<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $labels = \App\Libraries\SpecImporter::LABELS;
    $badge  = [
        'insert' => ['เพิ่มใหม่', '#dcfce7', '#15803d'],
        'update' => ['แก้ไข', '#fef3c7', '#b45309'],
        'same'   => ['เหมือนเดิม', '#f1f5f9', '#64748b'],
        'dup'    => ['ข้าม', '#fee2e2', '#b91c1c'],
    ];
    $n       = static fn($k) => (int) ($counts[$k] ?? 0);
    $chip    = 'display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:3px 12px;font-size:13px;';
    $isReplace = $job['mode'] === 'replace';
    $modeHead  = explode(' — ', $modes[$job['mode']])[0];
    $changing  = $n('insert') + $n('update');
?>

<div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200 p-5 mb-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="text-sm text-slate-600 space-y-1">
            <div><i class="fas fa-file-excel mr-1" style="color:#16a34a"></i> <b class="text-slate-700"><?= esc($job['orig']) ?></b>
                <span class="text-slate-400">· ชีต "<?= esc($parsed['sheet']) ?>" · หัวตารางแถวที่ <?= (int) $parsed['header_row'] ?></span></div>
            <div>วิธีนำเข้า: <b class="text-slate-700"><?= esc($modeHead) ?></b>
                <?php if ($job['mode'] === 'upsert'): ?><span class="text-slate-400">· <?= $job['replace_images'] ? 'แทนรูปเดิมด้วยรูปจาก Excel' : 'คงรูปเดิมของรายการที่มีรูปแล้ว' ?></span><?php endif; ?></div>
            <div>คอลัมน์ที่พบ:
                <?php foreach ($labels as $f => $lbl): $has = isset($parsed['columns'][$f]); ?>
                    <span style="<?= $chip ?>padding:1px 8px;font-size:12px;background:<?= $has ? '#eef2f8' : '#f8fafc' ?>;color:<?= $has ? '#2b4a75' : '#cbd5e1' ?>;<?= $has ? '' : 'text-decoration:line-through' ?>"><?= esc($lbl) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <span style="<?= $chip ?>background:#dcfce7;color:#15803d"><i class="fas fa-plus"></i> เพิ่มใหม่ <b><?= $n('insert') ?></b></span>
            <span style="<?= $chip ?>background:#fef3c7;color:#b45309"><i class="fas fa-pen"></i> แก้ไข <b><?= $n('update') ?></b></span>
            <span style="<?= $chip ?>background:#f1f5f9;color:#64748b"><i class="fas fa-equals"></i> เหมือนเดิม <b><?= $n('same') ?></b></span>
            <?php if ($n('dup')): ?><span style="<?= $chip ?>background:#fee2e2;color:#b91c1c"><i class="fas fa-ban"></i> ข้าม <b><?= $n('dup') ?></b></span><?php endif; ?>
            <span style="<?= $chip ?>background:#e0f2fe;color:#0369a1"><i class="fas fa-image"></i> รูป <b><?= (int) $images ?></b></span>
        </div>
    </div>

    <?php if ($isReplace && $active > 0): ?>
        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5">
            <i class="fas fa-exclamation-triangle mr-1"></i> รายการเดิม <b><?= number_format($active) ?></b> รายการจะถูกย้ายไป "รายการที่ลบ" แล้วนำเข้าใหม่ <?= number_format($n('insert')) ?> รายการ
        </div>
    <?php endif; ?>
    <?php if ($job['mode'] === 'upsert' && ! isset($parsed['columns']['seq'])): ?>
        <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-2.5">
            <i class="fas fa-exclamation-triangle mr-1"></i> ไฟล์ไม่มีคอลัมน์ "ลำดับ" จึงจับคู่กับรายการเดิมไม่ได้ — ทุกแถวจะถูกเพิ่มเป็นรายการใหม่
        </div>
    <?php endif; ?>

    <?php if ($parsed['warnings'] || $parsed['skipped']): ?>
        <details class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">
            <summary style="cursor:pointer"><i class="fas fa-exclamation-circle mr-1"></i> ข้อสังเกตจากไฟล์ <?= count($parsed['warnings']) + count($parsed['skipped']) ?> จุด (กดเพื่อดู)</summary>
            <ul class="list-disc list-inside mt-2">
                <?php foreach ($parsed['skipped'] as $s): ?><li>แถว <?= (int) $s['row'] ?> (ลำดับ <?= (int) $s['seq'] ?>): <?= esc($s['reason']) ?> — ข้าม</li><?php endforeach; ?>
                <?php foreach ($parsed['warnings'] as $w): ?><li><?= esc($w) ?></li><?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        <form id="xl-confirm" method="post" action="<?= site_url('specs/import/confirm') ?>" class="hidden"><?= csrf_field() ?></form>
        <form id="xl-cancel" method="post" action="<?= site_url('specs/import/cancel') ?>" class="hidden"><?= csrf_field() ?></form>
        <?php if ($changing > 0 || $isReplace): ?>
            <button type="button" onclick="return xlConfirm()" class="inline-flex items-center gap-1.5 text-white text-sm font-medium rounded-lg px-5 py-2" style="background:#16a34a">
                <i class="fas fa-file-import"></i> ยืนยันนำเข้า (<?= number_format($changing) ?> รายการ)
            </button>
        <?php else: ?>
            <span class="text-sm text-slate-500"><i class="fas fa-check-circle mr-1" style="color:#16a34a"></i> ข้อมูลในไฟล์ตรงกับในระบบทั้งหมด ไม่มีอะไรต้องนำเข้า</span>
        <?php endif; ?>
        <button type="button" onclick="document.getElementById('xl-cancel').submit()" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">ยกเลิก</button>
        <a href="<?= site_url('specs/import') ?>" class="px-4 py-2 text-sm text-navy-600 hover:bg-slate-100 rounded-lg"><i class="fas fa-redo mr-1"></i> เลือกไฟล์/วิธีใหม่</a>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="px-5 py-3 border-b border-slate-100"><h3 class="font-medium text-slate-700">รายการในไฟล์ (<?= number_format(count($parsed['items'])) ?> แถว)</h3></div>
    <div class="p-5">
        <table class="datatable table-auto w-full text-sm" data-page-length="25" data-order='[]'>
            <thead>
                <tr class="text-left text-slate-500 border-b border-slate-200">
                    <th class="px-3 py-2 font-medium" style="width:60px">แถว</th>
                    <th class="px-3 py-2 font-medium" style="width:60px">ลำดับ</th>
                    <th class="px-3 py-2 font-medium">ผลการนำเข้า</th>
                    <th class="px-3 py-2 font-medium" style="white-space:nowrap">หมายเลขพัสดุ</th>
                    <th class="px-3 py-2 font-medium">รายการ</th>
                    <th class="px-3 py-2 font-medium">หน่วยนับ</th>
                    <th class="px-3 py-2 font-medium" style="text-align:right">ราคา</th>
                    <th class="px-3 py-2 font-medium" style="text-align:center">รูป</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parsed['items'] as $it):
                    [$bl, $bbg, $bfg] = $badge[$it['action']];
                    $seq = $it['data']['seq'] ?? $it['seq']; ?>
                    <tr class="border-b border-slate-100 align-top">
                        <td class="px-3 py-2 text-slate-400"><?= (int) $it['row'] ?></td>
                        <td class="px-3 py-2"><?= esc($seq ?? '-') ?></td>
                        <td class="px-3 py-2">
                            <span style="display:inline-block;border-radius:6px;padding:1px 8px;font-size:12px;background:<?= $bbg ?>;color:<?= $bfg ?>"><?= $bl ?></span>
                            <?php if ($it['changes']): ?><div class="text-xs text-slate-500 mt-0.5"><?= esc(implode(', ', $it['changes'])) ?></div><?php endif; ?>
                        </td>
                        <td class="px-3 py-2" style="white-space:nowrap"><?= esc($it['nsn'] ?: '-') ?></td>
                        <td class="px-3 py-2"><?= spec_html($it['item_name']) ?></td>
                        <td class="px-3 py-2"><?= esc($it['unit'] ?: '-') ?></td>
                        <td class="px-3 py-2" style="text-align:right;white-space:nowrap" data-order="<?= $it['unit_price'] ?? 0 ?>"><?= $it['unit_price'] !== null ? number_format((float) $it['unit_price'], 2) : '-' ?></td>
                        <td class="px-3 py-2" style="text-align:center"><?= $it['image'] ? '<i class="fas fa-image" style="color:#0369a1" title="มีรูป"></i>' : '<span class="text-slate-300">-</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function xlConfirm() {
        Swal.fire({
            title: 'ยืนยันนำเข้า?',
            html: <?= json_encode(
                ($isReplace && $active > 0 ? 'ย้ายรายการเดิม <b>' . number_format($active) . '</b> รายการไปถังขยะ แล้ว' : '')
                . 'เพิ่ม <b>' . $n('insert') . '</b> · แก้ไข <b>' . $n('update') . '</b> รายการ',
                JSON_UNESCAPED_UNICODE) ?>,
            icon: <?= json_encode($isReplace ? 'warning' : 'question') ?>,
            showCancelButton: true, confirmButtonText: 'นำเข้า', cancelButtonText: 'ยกเลิก', confirmButtonColor: '#16a34a'
        }).then(function (r) {
            if (r.isConfirmed) {
                Swal.fire({ title: 'กำลังนำเข้า...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
                document.getElementById('xl-confirm').submit();
            }
        });
        return false;
    }
</script>

<?= $this->endSection() ?>
