<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 border-b border-slate-100">
        <h3 class="font-medium text-slate-700">รายงานผลการตรวจรับ ปีงบประมาณ <?= esc($selected_year) ?></h3>
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= site_url('documents/inspection/trashed') ?>" class="inline-flex items-center gap-1.5 bg-slate-500 hover:bg-slate-600 text-white text-sm rounded-lg px-3 py-1.5"><i class="fas fa-trash"></i> รายการที่ลบ</a>
            <a href="<?= site_url('documents/inspection/create') ?>" class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-3 py-1.5"><i class="fas fa-plus"></i> เพิ่มรายการ</a>
        </div>
    </div>

    <!-- ค้นหา -->
    <form method="get" class="flex flex-wrap items-end gap-3 px-5 pt-4">
        <div>
            <label class="block text-xs text-slate-500 mb-1">ปีงบประมาณ</label>
            <select name="year" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm outline-none focus:border-navy-500">
                <?php foreach ($available_years as $y): ?><option value="<?= $y ?>" <?= $y == $selected_year ? 'selected' : '' ?>>ปีงบ <?= $y ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">คลัง</label>
            <select name="warehouse_id" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm outline-none focus:border-navy-500">
                <option value="">- ทั้งหมด -</option>
                <?php foreach ($departments as $dp): ?><option value="<?= $dp->id ?>" <?= (int) $warehouse_id === (int) $dp->id ? 'selected' : '' ?>><?= esc($dp->department_name) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs text-slate-500 mb-1">คำค้น (เลขควบคุม / เลขธุรการ / คคซ. / หน่วยเบิก / สัญญา / รายการ)</label>
            <input type="text" name="q" value="<?= esc($q ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-navy-500">
        </div>
        <button class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-4 py-1.5"><i class="fas fa-search"></i> ค้นหา</button>
    </form>

    <div class="p-5">
        <table class="datatable table-auto w-full text-sm" data-print-title="รายงานผลการตรวจรับ" data-print-org="รายงานผลการตรวจรับ" data-print-sub="<?php
            $whName = ''; foreach ($departments as $dp) { if ((int) $dp->id === (int) $warehouse_id) { $whName = $dp->department_name; } }
            echo esc('ปีงบประมาณ ' . $selected_year . ($whName ? ' · ' . $whName : ''));
        ?>">
            <thead>
                <tr class="text-left text-slate-500 border-b border-slate-200">
                    <th class="px-3 py-2 font-medium" style="width:50px">#</th>
                    <th class="px-3 py-2 font-medium">วันที่</th>
                    <th class="px-3 py-2 font-medium">คลัง</th>
                    <th class="px-3 py-2 font-medium">เลขควบคุม</th>
                    <th class="px-3 py-2 font-medium">เลขธุรการ</th>
                    <th class="px-3 py-2 font-medium">คคซ.</th>
                    <th class="px-3 py-2 font-medium">หน่วยเบิก</th>
                    <th class="px-3 py-2 font-medium">สัญญา</th>
                    <th class="px-3 py-2 font-medium">จำนวน</th>
                    <th class="px-3 py-2 font-medium">ไฟล์</th>
                    <th class="px-3 py-2 font-medium" style="width:180px">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($documents as $d): $fid = 'del-insp-' . $d->id; ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 align-top">
                        <td class="px-3 py-2"><?= $no++ ?></td>
                        <td class="px-3 py-2 whitespace-nowrap"><?= esc(thai_date($d->inspect_date, true)) ?></td>
                        <td class="px-3 py-2"><?= esc($d->warehouse_name) ?></td>
                        <td class="px-3 py-2 font-medium text-navy-700"><?= esc($d->control_no) ?></td>
                        <td class="px-3 py-2"><?= esc($d->admin_no) ?></td>
                        <td class="px-3 py-2"><?= esc($d->kks_no) ?></td>
                        <td class="px-3 py-2"><?= esc($d->req_unit) ?></td>
                        <td class="px-3 py-2"><?= esc($d->contract_no) ?></td>
                        <td class="px-3 py-2"><?= esc($d->amount) ?></td>
                        <td class="px-3 py-2">
                            <?php if ($d->report_file): ?><a href="<?= site_url('uploads/' . $d->report_file) ?>" target="_blank" class="text-navy-600" title="ไฟล์รายงานผลการตรวจรับ"><i class="fas fa-paperclip"></i></a><?php else: ?>-<?php endif; ?>
                        </td>
                        <td class="px-3 py-2">
                            <form id="<?= $fid ?>" method="post" action="<?= site_url('documents/inspection/delete/' . $d->id) ?>" class="hidden"><?= csrf_field() ?></form>
                            <div class="inline-flex items-center gap-1">
                                <a href="<?= site_url('documents/inspection/view/' . $d->id) ?>" class="inline-flex items-center gap-1 bg-sky-500 hover:bg-sky-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-eye"></i> ดู</a>
                                <a href="<?= site_url('documents/inspection/edit/' . $d->id) ?>" class="inline-flex items-center gap-1 bg-amber-500 hover:bg-amber-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-edit"></i> แก้ไข</a>
                                <button type="button" onclick="return confirmAction('<?= $fid ?>','ยืนยันการลบรายการนี้?')" class="inline-flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white rounded px-2 py-1 text-xs"><i class="fas fa-trash"></i> ลบ</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
