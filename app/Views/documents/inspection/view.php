<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php $th = 'bg-slate-50 text-left align-top text-slate-500 font-medium px-3 py-2 border-r border-slate-200'; ?>

<div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200 max-w-4xl">
    <div class="px-5 py-3 border-b border-slate-100">
        <h3 class="font-medium text-slate-700">เลขควบคุม <?= esc($doc->control_no) ?></h3>
    </div>
    <div class="p-5">
        <table class="w-full text-sm border border-slate-200">
            <tbody class="divide-y divide-slate-200">
                <?php
                $rows = [
                    'คลัง'          => esc($doc->warehouse_name ?: '-'),
                    'วันที่'         => esc(thai_date($doc->inspect_date, true)),
                    'ปีงบประมาณ'    => esc($doc->fiscal_year ?: '-'),
                    'เลขควบคุม'     => esc($doc->control_no ?: '-'),
                    'เลขธุรการ'     => esc($doc->admin_no ?: '-'),
                    'คคซ.'          => esc($doc->kks_no ?: '-'),
                    'หน่วยเบิก'     => esc($doc->req_unit ?: '-'),
                    'เลขที่สัญญา'   => esc($doc->contract_no ?: '-'),
                    'จำนวน'         => esc($doc->amount ?: '-'),
                    'รายการ'        => $doc->items ? nl2br(esc($doc->items)) : '-',
                ];
                foreach ($rows as $k => $val): ?>
                    <tr>
                        <th class="<?= $th ?>" style="width:220px"><?= $k ?></th>
                        <td class="px-3 py-2"><?= $val ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th class="<?= $th ?>">ไฟล์รายงานผลการตรวจรับ</th>
                    <td class="px-3 py-2">
                        <?php if (! empty($doc->report_file)): ?>
                            <a href="<?= site_url('uploads/' . $doc->report_file) ?>" target="_blank" class="text-navy-600 underline"><i class="fas fa-paperclip"></i> เปิดไฟล์</a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <tr><th class="<?= $th ?>">บันทึกเมื่อ</th><td class="px-3 py-2"><?= $doc->created_at ? esc(thai_datetime($doc->created_at, true)) : '-' ?></td></tr>
                <tr><th class="<?= $th ?>">ผู้บันทึก</th><td class="px-3 py-2"><?= esc($doc->creator_name ?: '-') ?></td></tr>
                <tr><th class="<?= $th ?>">แก้ไขล่าสุด</th><td class="px-3 py-2"><?= $doc->updated_at ? esc(thai_datetime($doc->updated_at, true)) : '-' ?></td></tr>
                <tr><th class="<?= $th ?>">ผู้แก้ไข</th><td class="px-3 py-2"><?= esc($doc->editor_name ?: '-') ?></td></tr>
            </tbody>
        </table>

        <div class="mt-4">
            <a href="<?= site_url('documents/inspection') ?>" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">กลับ</a>
            <a href="<?= site_url('documents/inspection/edit/' . $doc->id) ?>" class="ml-1 inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-lg px-4 py-2"><i class="fas fa-edit"></i> แก้ไข</a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
