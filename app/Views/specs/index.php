<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php $clamp = 'display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;max-width:420px'; ?>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-b border-slate-100">
        <h3 class="font-medium text-slate-700">คุณลักษณะรายการจัดหาวัสดุอุปกรณ์</h3>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($can_edit): ?>
                <a href="<?= site_url('specs/trashed') ?>" class="inline-flex items-center gap-1.5 bg-slate-500 hover:bg-slate-600 text-white text-sm rounded-lg px-3 py-1.5"><i class="fas fa-trash"></i> รายการที่ลบ</a>
                <a href="<?= site_url('specs/import') ?>" class="inline-flex items-center gap-1.5 text-white text-sm rounded-lg px-3 py-1.5" style="background:#16a34a"><i class="fas fa-file-excel"></i> นำเข้า Excel</a>
                <a href="<?= site_url('specs/create') ?>" class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-3 py-1.5"><i class="fas fa-plus"></i> เพิ่มรายการ</a>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-500 text-xs rounded-lg px-3 py-1.5"><i class="fas fa-eye"></i> ดูได้อย่างเดียว</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="p-5">
        <table class="datatable table-auto w-full text-sm" data-page-length="25" data-print-title="คุณลักษณะรายการจัดหาวัสดุอุปกรณ์">
            <thead>
                <tr class="text-left text-slate-500 border-b border-slate-200">
                    <th class="px-3 py-2 font-medium" style="width:50px">ลำดับ</th>
                    <th class="px-3 py-2 font-medium" style="width:70px">รูป</th>
                    <th class="px-3 py-2 font-medium" style="white-space:nowrap">หมายเลขพัสดุ</th>
                    <th class="px-3 py-2 font-medium">รายการ</th>
                    <th class="px-3 py-2 font-medium">หน่วยนับ</th>
                    <th class="px-3 py-2 font-medium" style="text-align:right">ราคา:หน่วย</th>
                    <th class="px-3 py-2 font-medium">รายละเอียด/คุณลักษณะ</th>
                    <th class="px-3 py-2 font-medium">หมายเหตุ</th>
                    <th class="px-3 py-2 font-medium" style="width:<?= $can_edit ? '170' : '60' ?>px">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $d): $fid = 'del-spec-' . $d->id; ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 align-top">
                        <td class="px-3 py-2"><?= esc($d->seq) ?></td>
                        <td class="px-3 py-2">
                            <?php if ($d->image): $src = site_url('uploads/' . $d->image); ?>
                                <img src="<?= $src ?>" alt="" loading="lazy" onclick="specImage('<?= $src ?>', <?= esc(json_encode(spec_plain($d->item_name), JSON_UNESCAPED_UNICODE), 'attr') ?>)"
                                     style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;cursor:zoom-in">
                            <?php else: ?><span class="text-slate-300">-</span><?php endif; ?>
                        </td>
                        <td class="px-3 py-2" style="white-space:nowrap"><?= esc($d->nsn ?: '-') ?></td>
                        <td class="px-3 py-2 font-medium text-navy-700"><?= spec_html($d->item_name) ?></td>
                        <td class="px-3 py-2"><?= esc($d->unit ?: '-') ?></td>
                        <td class="px-3 py-2" style="text-align:right;white-space:nowrap" data-order="<?= $d->unit_price ?? 0 ?>"><?= $d->unit_price !== null ? number_format((float) $d->unit_price, 2) : '-' ?></td>
                        <td class="px-3 py-2 text-slate-600"><div style="<?= $clamp ?>" title="<?= esc(spec_plain($d->spec), 'attr') ?>"><?= $d->spec ? spec_html($d->spec) : '-' ?></div></td>
                        <td class="px-3 py-2"><?= spec_html($d->remark) ?></td>
                        <td class="px-3 py-2">
                            <div class="inline-flex items-center gap-1">
                                <a href="<?= site_url('specs/view/' . $d->id) ?>" class="inline-flex items-center gap-1 bg-sky-500 hover:bg-sky-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-eye"></i> ดู</a>
                                <?php if ($can_edit): ?>
                                    <form id="<?= $fid ?>" method="post" action="<?= site_url('specs/delete/' . $d->id) ?>" class="hidden"><?= csrf_field() ?></form>
                                    <a href="<?= site_url('specs/edit/' . $d->id) ?>" class="inline-flex items-center gap-1 bg-amber-500 hover:bg-amber-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-edit"></i> แก้ไข</a>
                                    <button type="button" onclick="return confirmAction('<?= $fid ?>','ยืนยันการลบรายการนี้?')" class="inline-flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-trash"></i> ลบ</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    // คลิกรูปย่อ -> ดูรูปขนาดใหญ่
    function specImage(src, title) {
        Swal.fire({ imageUrl: src, imageAlt: title, title: title, width: 720, showCloseButton: true, showConfirmButton: false });
    }
</script>

<?= $this->endSection() ?>
