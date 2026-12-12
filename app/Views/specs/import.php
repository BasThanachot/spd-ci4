<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="bg-white rounded-xl border-t-4 border-navy-600 border border-slate-200 p-5 sm:p-6 max-w-4xl">

    <?php if (! empty($error)): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5"><i class="fas fa-exclamation-circle mr-1"></i><?= esc($error) ?></div>
    <?php endif; ?>
    <?php if (! $zip_ok): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5">เซิร์ฟเวอร์นี้ยังไม่ได้เปิด PHP extension <b>zip</b> จึงอ่านไฟล์ Excel ไม่ได้ — เปิด <code>extension=zip</code> ใน php.ini แล้วรีสตาร์ต Apache</div>
    <?php endif; ?>

    <!-- คำอธิบายรูปแบบไฟล์ -->
    <div class="mb-5 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
        <div class="font-medium text-slate-700 mb-1"><i class="fas fa-info-circle text-navy-600 mr-1"></i> รูปแบบไฟล์ที่รองรับ</div>
        <ul class="list-disc list-inside">
            <li>ไฟล์ <b>.xlsx</b> ขนาดไม่เกิน <b><?= esc($max_upload) ?></b> — อ่านเฉพาะ<b>ชีตแรก</b></li>
            <li>ต้องมีแถวหัวตารางที่มีคอลัมน์ <b>รายการ</b> และคอลัมน์อื่นตามนี้ (ไม่ต้องครบ สลับลำดับได้):
                <span class="text-slate-500">ลำดับ · หมายเลขพัสดุ · รายการ · หน่วยนับ · ราคา:หน่วย · รายละเอียด/คุณลักษณะ · รูปอ้างอิง · หมายเหตุ</span></li>
            <li><span style="color:#dc2626">ข้อความสีแดง</span> ในไฟล์จะยังเป็นสีแดง และรูปที่วางไว้ในแถวจะถูกนำเข้าเป็นรูปอ้างอิง</li>
            <li>ใช้ไฟล์ที่กดปุ่ม <b>Excel</b> จากหน้ารายการ มาแก้แล้วนำเข้ากลับได้ (ข้อความที่ไม่ได้แก้จะคงสีแดงเดิมไว้)</li>
        </ul>
    </div>

    <form method="post" action="<?= site_url('specs/import') ?>" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?>

        <!-- เลือกไฟล์ -->
        <div>
            <label class="block text-sm font-medium text-slate-600 mb-1">ไฟล์ Excel <span class="text-red-500">*</span></label>
            <label id="xl-drop" for="xl-file"
                   style="display:flex;align-items:center;gap:14px;padding:16px;border:2px dashed #cbd5e1;border-radius:10px;background:#f8fafc;cursor:pointer;transition:all .15s">
                <span style="flex:0 0 52px;width:52px;height:52px;border-radius:8px;background:#dcfce7;color:#16a34a;display:flex;align-items:center;justify-content:center">
                    <i class="fas fa-file-excel fa-lg"></i>
                </span>
                <span style="flex:1;min-width:0">
                    <span id="xl-name" class="block text-sm font-medium text-slate-700" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">คลิกเพื่อเลือกไฟล์ หรือลากไฟล์ .xlsx มาวางที่นี่</span>
                    <span id="xl-hint" class="block text-xs text-slate-400">ขนาดไม่เกิน <?= esc($max_upload) ?></span>
                </span>
                <span class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-3 py-1.5" style="white-space:nowrap"><i class="fas fa-paperclip"></i> เลือกไฟล์</span>
            </label>
            <input type="file" id="xl-file" name="excel" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" style="display:none">
        </div>

        <!-- โหมด -->
        <div>
            <label class="block text-sm font-medium text-slate-600 mb-1">วิธีนำเข้า</label>
            <div class="space-y-2">
                <?php $icons = ['upsert' => 'fa-sync-alt', 'append' => 'fa-plus-circle', 'replace' => 'fa-exchange-alt'];
                foreach ($modes as $k => $label): [$head, $desc] = explode(' — ', $label); ?>
                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 px-4 py-3 cursor-pointer hover:bg-slate-50 xl-mode">
                        <input type="radio" name="mode" value="<?= $k ?>" <?= old('mode', 'upsert') === $k ? 'checked' : '' ?> style="margin-top:4px">
                        <span>
                            <span class="block text-sm font-medium text-slate-700"><i class="fas <?= $icons[$k] ?> text-navy-600 mr-1"></i><?= esc($head) ?></span>
                            <span class="block text-xs text-slate-500"><?= esc($desc) ?></span>
                            <?php if ($k === 'replace'): ?><span class="block text-xs" style="color:#dc2626">รายการเดิมกู้คืนได้จาก "รายการที่ลบ"</span><?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <label id="xl-replace-img" class="mt-2 inline-flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="replace_images" value="1" <?= old('replace_images') ? 'checked' : '' ?> class="rounded border-slate-300">
                แทนรูปเดิมด้วยรูปจาก Excel <span class="text-xs text-slate-400">(ไม่ติ๊ก = รายการที่มีรูปอยู่แล้วคงรูปเดิม)</span>
            </label>
        </div>

        <div class="pt-1">
            <button class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm font-medium rounded-lg px-5 py-2" <?= $zip_ok ? '' : 'disabled' ?>>
                <i class="fas fa-search"></i> ตรวจสอบข้อมูลก่อนนำเข้า
            </button>
            <a href="<?= site_url('specs') ?>" class="ml-1 px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">ยกเลิก</a>
            <p class="mt-2 text-xs text-slate-500">ขั้นนี้ยังไม่บันทึกอะไร — ระบบจะแสดงรายการให้ตรวจก่อน แล้วค่อยกดยืนยัน</p>
        </div>
    </form>
</div>

<script>
(function () {
    var input = document.getElementById('xl-file'), drop = document.getElementById('xl-drop'),
        name = document.getElementById('xl-name'), hint = document.getElementById('xl-hint'),
        emptyName = name.textContent, emptyHint = hint.textContent;

    function paint(state) {   // '', 'ok', 'err'
        drop.style.borderColor = state === 'ok' ? '#16a34a' : state === 'err' ? '#ef4444' : '#cbd5e1';
        drop.style.background  = state === 'ok' ? '#f0fdf4' : state === 'err' ? '#fef2f2' : '#f8fafc';
    }
    function show() {
        var f = input.files && input.files[0];
        if (!f) { name.textContent = emptyName; hint.textContent = emptyHint; hint.style.color = ''; paint(''); return; }
        name.textContent = f.name;
        if (!/\.xlsx$/i.test(f.name)) {
            hint.textContent = 'รองรับเฉพาะไฟล์ .xlsx'; hint.style.color = '#ef4444'; paint('err'); return;
        }
        hint.textContent = (f.size / 1024 / 1024).toFixed(2) + ' MB'; hint.style.color = '#16a34a'; paint('ok');
    }
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.style.borderColor = '#2b4a75'; }); });
    drop.addEventListener('dragleave', function (e) { e.preventDefault(); show(); });
    drop.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; }
        show();
    });

    // ช่อง "แทนรูปเดิม" ใช้กับโหมดอัปเดตเท่านั้น
    var box = document.getElementById('xl-replace-img');
    function toggle() {
        var m = document.querySelector('input[name=mode]:checked');
        box.style.display = (m && m.value === 'upsert') ? '' : 'none';
    }
    document.querySelectorAll('input[name=mode]').forEach(function (r) { r.addEventListener('change', toggle); });
    toggle();
})();
</script>

<?= $this->endSection() ?>
