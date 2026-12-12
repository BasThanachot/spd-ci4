<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php $th = 'bg-slate-50 text-left align-top text-slate-500 font-medium px-3 py-2 border-r border-slate-200'; ?>

<!-- ซ้าย: การ์ดรูป / ขวา: การ์ดข้อมูล (จอเล็กจะเรียงลงล่าง) -->
<div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;max-width:1200px">

    <?php if ($item->image): ?>
        <div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200" style="flex:0 1 400px;max-width:100%">
            <div class="px-5 py-3 border-b border-slate-100">
                <h3 class="font-medium text-slate-700">รูปอ้างอิง</h3>
            </div>
            <div class="p-4" style="text-align:center">
                <img src="<?= site_url('uploads/' . $item->image) ?>" alt="รูปอ้างอิง" style="display:block;width:100%;height:auto;object-fit:contain;border-radius:6px;border:1px solid #e2e8f0">
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200" style="flex:1 1 480px;min-width:0;max-width:100%">
        <div class="px-5 py-3 border-b border-slate-100">
            <h3 class="font-medium text-slate-700"><?= spec_html($item->item_name) ?></h3>
        </div>
        <div class="p-5">
            <table class="w-full text-sm border border-slate-200">
                <tbody class="divide-y divide-slate-200">
                    <?php
                    $rows = [
                        'ลำดับ'                => esc($item->seq ?? '-'),
                        'หมายเลขพัสดุ'          => esc($item->nsn ?: '-'),
                        'รายการ'               => spec_html($item->item_name),
                        'หน่วยนับ'              => esc($item->unit ?: '-'),
                        'ราคา:หน่วย'           => $item->unit_price !== null ? number_format((float) $item->unit_price, 2) . ' บาท' : '-',
                        'รายละเอียด/คุณลักษณะ' => $item->spec ? spec_html($item->spec, true) : '-',
                        'หมายเหตุ'             => $item->remark ? spec_html($item->remark) : '-',
                        'บันทึกเมื่อ'            => $item->created_at ? esc(thai_datetime($item->created_at, true)) : '-',
                        'ผู้บันทึก'              => esc($item->creator_name ?: '-'),
                        'แก้ไขล่าสุด'           => $item->updated_at ? esc(thai_datetime($item->updated_at, true)) : '-',
                        'ผู้แก้ไข'               => esc($item->editor_name ?: '-'),
                    ];
                    foreach ($rows as $k => $val): ?>
                        <tr>
                            <th class="<?= $th ?>" style="width:170px"><?= $k ?></th>
                            <td class="px-3 py-2"><?= $val ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="mt-4">
                <a href="<?= site_url('specs') ?>" class="px-4 py-2 text-sm text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">กลับ</a>
                <?php if ($can_edit): ?>
                    <a href="<?= site_url('specs/edit/' . $item->id) ?>" class="ml-1 inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-medium rounded-lg px-4 py-2"><i class="fas fa-edit"></i> แก้ไข</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
