<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $isEdit = ! empty($doc);
    $v   = static fn($f, $d = '') => esc(old($f, $isEdit ? ($doc->$f ?? '') : $d));
    $sel = static fn($f, $optId) => (string) old($f, $isEdit ? ($doc->$f ?? '') : '') === (string) $optId ? 'selected' : '';
    $inp = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-navy-500 focus:ring-2 focus:ring-navy-500/20';
    $lbl = 'block text-sm font-medium text-slate-600 mb-1';
?>

<div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200 p-5 sm:p-6 max-w-4xl">

    <?php if (validation_errors()): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5">
            <ul class="list-disc list-inside"><?php foreach ((array) validation_errors() as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    <?php if (! empty($upload_error)): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5"><?= esc($upload_error) ?></div>
    <?php endif; ?>

    <?php $action = $isEdit ? site_url('documents/inspection/edit/' . $doc->id) : site_url('documents/inspection/create'); ?>
    <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?>

        <!-- แถว 1: คลัง / วันที่ -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="<?= $lbl ?>">คลัง <span class="text-red-500">*</span></label>
                <select name="warehouse_id" class="select2 w-full">
                    <option value="">- เลือกคลัง -</option>
                    <?php foreach ($departments as $dp): ?><option value="<?= $dp->id ?>" <?= $sel('warehouse_id', $dp->id) ?>><?= esc($dp->department_name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="<?= $lbl ?>">วันที่ <span class="text-red-500">*</span></label>
                <input type="date" name="inspect_date" value="<?= $v('inspect_date', date('Y-m-d')) ?>" class="<?= $inp ?>">
            </div>
        </div>

        <!-- แถว 2: เลขควบคุม / เลขธุรการ / คคซ. -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="<?= $lbl ?>">เลขควบคุม <span class="text-red-500">*</span></label>
                <input type="text" name="control_no" value="<?= $v('control_no') ?>" maxlength="100" class="<?= $inp ?>">
            </div>
            <div>
                <label class="<?= $lbl ?>">เลขธุรการ</label>
                <input type="text" name="admin_no" value="<?= $v('admin_no') ?>" maxlength="100" class="<?= $inp ?>">
            </div>
            <div>
                <label class="<?= $lbl ?>">คคซ.</label>
                <input type="text" name="kks_no" value="<?= $v('kks_no') ?>" maxlength="100" class="<?= $inp ?>">
            </div>
        </div>

        <!-- แถว 3: หน่วยเบิก / สัญญา / จำนวน -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="<?= $lbl ?>">หน่วยเบิก <span class="text-red-500">*</span></label>
                <input type="text" name="req_unit" value="<?= $v('req_unit') ?>" maxlength="255" placeholder="กรอกหน่วยเบิก (หลายหน่วยคั่นด้วย ,)" class="<?= $inp ?>">
            </div>
            <div>
                <label class="<?= $lbl ?>">เลขที่สัญญา</label>
                <input type="text" name="contract_no" value="<?= $v('contract_no') ?>" maxlength="100" class="<?= $inp ?>">
            </div>
            <div>
                <label class="<?= $lbl ?>">จำนวน</label>
                <input type="text" name="amount" value="<?= $v('amount') ?>" maxlength="100" class="<?= $inp ?>">
            </div>
        </div>

        <!-- ไฟล์รายงานผลการตรวจรับ -->
        <div>
            <label class="<?= $lbl ?>">ไฟล์รายงานผลการตรวจรับ (PDF/JPG/PNG ไม่เกิน 5MB)</label>
            <input type="file" name="report_file" accept=".pdf,.jpg,.jpeg,.png"
                   class="w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-4 file:py-2 file:text-navy-700 file:text-sm hover:file:bg-navy-100">
            <?php if ($isEdit && ! empty($doc->report_file)): ?>
                <p class="mt-1 text-sm"><a href="<?= site_url('uploads/' . $doc->report_file) ?>" target="_blank" class="text-navy-600 underline">ไฟล์ปัจจุบัน <i class="fas fa-paperclip"></i></a> <span class="text-slate-400">(เลือกไฟล์ใหม่เพื่อแทนที่)</span></p>
            <?php endif; ?>
        </div>

        <!-- รายการ -->
        <div>
            <label class="<?= $lbl ?>">รายการ</label>
            <textarea name="items" rows="4" class="<?= $inp ?>"><?= $v('items') ?></textarea>
        </div>

        <div class="pt-2">
            <button class="bg-navy-600 hover:bg-navy-700 text-white text-sm font-medium rounded-lg px-5 py-2"><i class="fas fa-save mr-1"></i> บันทึก</button>
            <a href="<?= site_url('documents/inspection') ?>" class="ml-1 px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">ยกเลิก</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
