<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $isEdit = ! empty($item);
    $v   = static fn($f, $d = '') => esc(old($f, $isEdit ? ($item->$f ?? '') : $d));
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

    <form method="post" action="<?= $isEdit ? site_url('specs/edit/' . $item->id) : site_url('specs/create') ?>" enctype="multipart/form-data" class="space-y-4">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="<?= $lbl ?>">ลำดับ</label>
                <?php if ($isEdit): ?>
                    <input type="number" name="seq" value="<?= $v('seq') ?>" class="<?= $inp ?>">
                <?php else: ?>
                    <div class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500" title="ระบบรันเลขให้อัตโนมัติ"><?= esc($next_seq) ?> <span class="text-xs">(อัตโนมัติ)</span></div>
                <?php endif; ?>
            </div>
            <div class="md:col-span-3">
                <label class="<?= $lbl ?>">หมายเลขพัสดุ</label>
                <input type="text" name="nsn" value="<?= $v('nsn') ?>" maxlength="50" placeholder="เช่น 9520-35-416-2246" class="<?= $inp ?>">
            </div>
        </div>

        <div>
            <label class="<?= $lbl ?>">รายการ <span class="text-red-500">*</span> <span style="float:right"><button type="button" onmousedown="event.preventDefault()" onclick="specColor('item_name', true)" title="เลือกข้อความแล้วกด เพื่อทำเป็นตัวแดง" style="border:1px solid #fecaca;background:#fef2f2;color:#dc2626;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวแดง</button><button type="button" onmousedown="event.preventDefault()" onclick="specColor('item_name', false)" title="เลือกข้อความแล้วกด เพื่อกลับเป็นสีปกติ" style="border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวปกติ</button></span></label>
            <input type="hidden" id="item_name" name="item_name" value="<?= $v('item_name') ?>">
            <div id="item_name_ed" class="spec-ed <?= $inp ?>" contenteditable="true" data-field="item_name" data-multi="0" style="min-height:38px;white-space:nowrap;overflow-x:auto;line-height:1.6;background:#fff"></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="<?= $lbl ?>">หน่วยนับ</label>
                <input type="text" name="unit" value="<?= $v('unit') ?>" maxlength="50" class="<?= $inp ?>">
            </div>
            <div>
                <label class="<?= $lbl ?>">ราคา:หน่วย (บาท)</label>
                <input type="text" name="unit_price" value="<?= $v('unit_price') ?>" inputmode="decimal" class="<?= $inp ?>">
            </div>
        </div>

        <div>
            <label class="<?= $lbl ?>">รายละเอียด/คุณลักษณะ <span style="float:right"><button type="button" onmousedown="event.preventDefault()" onclick="specColor('spec', true)" title="เลือกข้อความแล้วกด เพื่อทำเป็นตัวแดง" style="border:1px solid #fecaca;background:#fef2f2;color:#dc2626;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวแดง</button><button type="button" onmousedown="event.preventDefault()" onclick="specColor('spec', false)" title="เลือกข้อความแล้วกด เพื่อกลับเป็นสีปกติ" style="border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวปกติ</button></span></label>
            <input type="hidden" id="spec" name="spec" value="<?= $v('spec') ?>">
            <div id="spec_ed" class="spec-ed <?= $inp ?>" contenteditable="true" data-field="spec" data-multi="1" style="min-height:140px;line-height:1.6;background:#fff"></div>
            <p class="mt-1 text-xs text-slate-500">เลือกข้อความแล้วกด <span style="color:#dc2626">ตัวแดง</span> หรือ ตัวปกติ เพื่อเปลี่ยนสี</p>
        </div>

        <div>
            <label class="<?= $lbl ?>">หมายเหตุ <span style="float:right"><button type="button" onmousedown="event.preventDefault()" onclick="specColor('remark', true)" title="เลือกข้อความแล้วกด เพื่อทำเป็นตัวแดง" style="border:1px solid #fecaca;background:#fef2f2;color:#dc2626;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวแดง</button><button type="button" onmousedown="event.preventDefault()" onclick="specColor('remark', false)" title="เลือกข้อความแล้วกด เพื่อกลับเป็นสีปกติ" style="border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:6px;padding:0 8px;font-size:12px;line-height:22px;cursor:pointer;margin-left:4px"><i class="fas fa-font"></i> ตัวปกติ</button></span></label>
            <input type="hidden" id="remark" name="remark" value="<?= $v('remark') ?>">
            <div id="remark_ed" class="spec-ed <?= $inp ?>" contenteditable="true" data-field="remark" data-multi="0" style="min-height:38px;white-space:nowrap;overflow-x:auto;line-height:1.6;background:#fff"></div>
        </div>

        <div>
            <label class="<?= $lbl ?>">รูปอ้างอิง <span class="text-slate-400 text-xs">(jpg, png ไม่เกิน 5 MB<?= $isEdit ? ' · เลือกไฟล์ใหม่ = แทนรูปเดิม' : '' ?>)</span></label>
            <?php if ($isEdit && $item->image): ?>
                <div class="mb-2" style="position:relative;display:inline-block">
                    <img src="<?= site_url('uploads/' . $item->image) ?>" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;display:block">
                    <button type="button" title="ลบรูปนี้" onclick="return confirmAction('del-spec-img','ลบรูปอ้างอิงนี้ใช่ไหม?')"
                            style="position:absolute;top:-8px;right:-8px;width:28px;height:28px;border-radius:999px;border:2px solid #fff;background:#ef4444;color:#fff;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,.25);font-size:12px;line-height:1">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            <?php endif; ?>
            <!-- ปุ่มแนบรูป: คลิกหรือลากไฟล์มาวาง + แสดงตัวอย่าง -->
            <label id="spec-drop" for="spec-image"
                   style="display:flex;align-items:center;gap:14px;padding:14px 16px;border:2px dashed #cbd5e1;border-radius:10px;background:#f8fafc;cursor:pointer;transition:all .15s">
                <span id="spec-thumb" style="flex:0 0 56px;width:56px;height:56px;border-radius:8px;background:#e2e8f0;display:flex;align-items:center;justify-content:center;overflow:hidden;color:#64748b">
                    <i class="fas fa-cloud-upload-alt fa-lg"></i>
                </span>
                <span style="flex:1;min-width:0">
                    <span id="spec-name" class="block text-sm font-medium text-slate-700" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">คลิกเพื่อเลือกรูป หรือลากไฟล์มาวางที่นี่</span>
                    <span id="spec-hint" class="block text-xs text-slate-400" data-default="รองรับ jpg, png ขนาดไม่เกิน 5 MB" data-error="<?= esc($upload_error ?? '', 'attr') ?>">รองรับ jpg, png ขนาดไม่เกิน 5 MB</span>
                </span>
                <span class="inline-flex items-center gap-1.5 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-3 py-1.5" style="white-space:nowrap"><i class="fas fa-paperclip"></i> เลือกไฟล์</span>
                <button type="button" id="spec-clear" title="ยกเลิกไฟล์ที่เลือก"
                        style="display:none;border:0;background:transparent;color:#ef4444;padding:4px 6px;cursor:pointer"><i class="fas fa-times"></i></button>
            </label>
            <input type="file" id="spec-image" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png" style="display:none">
        </div>

        <div class="pt-2">
            <button class="bg-navy-600 hover:bg-navy-700 text-white text-sm font-medium rounded-lg px-5 py-2">บันทึก</button>
            <a href="<?= site_url('specs') ?>" class="ml-1 px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">ยกเลิก</a>
        </div>
    </form>
    <?php if ($isEdit && $item->image): ?>
        <form id="del-spec-img" method="post" action="<?= site_url('specs/delete-image/' . $item->id) ?>" class="hidden"><?= csrf_field() ?></form>
    <?php endif; ?>
</div>

<script>
// ---------- ช่องข้อความแบบเห็นสีจริง (เก็บลงฐานเป็น [red]...[/red]) ----------
var SPEC_RED = '#dc2626';
function specEsc(t) { return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
function specToHtml(t) {
    return specEsc(t || '').replace(/\[red\]([\s\S]*?)\[\/red\]/g, '<span style="color:' + SPEC_RED + '">$1</span>').replace(/\n/g, '<br>');
}
function specIsRed(el) {
    var c = (el.style && el.style.color) || el.getAttribute('color') || '';
    c = c.replace(/\s/g, '').toLowerCase();
    return c === 'red' || c === SPEC_RED || c === 'rgb(220,38,38)' || c === '#f00' || c === '#ff0000' || c === 'rgb(255,0,0)';
}
function specToMarkup(root) {
    var out = '';
    (function walk(node, red) {
        node.childNodes.forEach(function (n) {
            if (n.nodeType === 3) { out += red ? '\u0001' + n.nodeValue + '\u0002' : n.nodeValue; return; }
            if (n.nodeType !== 1) return;
            var tag = n.tagName;
            if (tag === 'BR') { out += '\n'; return; }
            var block = (tag === 'DIV' || tag === 'P');
            if (block && out !== '' && !/\n$/.test(out)) out += '\n';
            walk(n, red || specIsRed(n));
        });
    })(root, false);
    out = out.replace(/ /g, ' ')
             .replace(/\u0002\u0001/g, '')                       // ต่อช่วงแดงที่ติดกัน
             .replace(/\u0001([\s\S]*?)\u0002/g, function (m, t) {  // ช่วงแดง (ข้ามบรรทัดได้ แยกแท็กทีละบรรทัด)
                 return t.split('\n').map(function (x) { return x.trim() ? '[red]' + x + '[/red]' : x; }).join('\n');
             });
    return out.replace(/\n+$/, '');
}
function specSync(ed) { document.getElementById(ed.dataset.field).value = specToMarkup(ed); }
function specColor(field, red) {
    var ed = document.getElementById(field + '_ed');
    ed.focus();
    document.execCommand('styleWithCSS', false, true);
    document.execCommand('foreColor', false, red ? SPEC_RED : '#1e293b');
    specSync(ed);
}

document.querySelectorAll('.spec-ed').forEach(function (ed) {
    ed.innerHTML = specToHtml(document.getElementById(ed.dataset.field).value);
    ed.addEventListener('input', function () { specSync(ed); });
    ed.addEventListener('keydown', function (e) {   // ช่องบรรทัดเดียว: กด Enter ไม่ขึ้นบรรทัดใหม่
        if (e.key === 'Enter' && ed.dataset.multi !== '1') e.preventDefault();
    });
    ed.addEventListener('paste', function (e) {     // วางเป็นข้อความล้วน (ไม่เอาฟอร์แมตจากที่อื่น)
        e.preventDefault();
        var t = (e.clipboardData || window.clipboardData).getData('text') || '';
        if (ed.dataset.multi !== '1') t = t.replace(/\s*\n\s*/g, ' ');
        document.execCommand('insertText', false, t);
    });
});
document.getElementById('spec_ed').closest('form').addEventListener('submit', function () {
    document.querySelectorAll('.spec-ed').forEach(specSync);
});

(function () {
    var input = document.getElementById('spec-image'), drop = document.getElementById('spec-drop'),
        thumb = document.getElementById('spec-thumb'), name = document.getElementById('spec-name'),
        hint = document.getElementById('spec-hint'), clear = document.getElementById('spec-clear');
    var emptyThumb = thumb.innerHTML, emptyName = name.textContent, emptyHint = hint.getAttribute('data-default');
    var errorMsg = hint.getAttribute('data-error') || '';   // ค้างแดงไว้จนกว่าจะเลือกไฟล์ที่ถูกต้อง

    function setStyle(active) {
        if (errorMsg) {   // สถานะผิดพลาด: กรอบแดง พื้นแดงอ่อน
            drop.style.borderColor = '#ef4444'; drop.style.background = '#fef2f2'; return;
        }
        drop.style.borderColor = active ? '#2b4a75' : '#cbd5e1';
        drop.style.background  = active ? '#eef2f8' : '#f8fafc';
    }
    function paintHint() {
        if (errorMsg) {
            hint.textContent = ' ' + errorMsg;
            hint.insertAdjacentHTML('afterbegin', '<i class="fas fa-exclamation-circle"></i>');
            hint.style.color = '#ef4444'; hint.style.fontWeight = '600';
        } else {
            hint.textContent = emptyHint; hint.style.color = ''; hint.style.fontWeight = '';
        }
    }
    function reset() {
        input.value = ''; thumb.innerHTML = emptyThumb; name.textContent = emptyName;
        clear.style.display = 'none'; paintHint(); setStyle(false);
    }
    function show() {
        var f = input.files && input.files[0];
        if (!f) { reset(); return; }
        var okType = /^image\/(jpeg|png)$/.test(f.type), okSize = f.size <= 5 * 1024 * 1024;
        if (!okType || !okSize) {
            errorMsg = !okType ? 'รองรับเฉพาะไฟล์ jpg หรือ png' : 'ไฟล์ใหญ่เกิน 5 MB (' + (f.size / 1024 / 1024).toFixed(2) + ' MB)';
            reset(); return;
        }
        errorMsg = '';   // ไฟล์ถูกต้อง -> ล้างสถานะแดง
        hint.style.fontWeight = '';
        name.textContent = f.name;
        hint.textContent = (f.size / 1024 / 1024).toFixed(2) + ' MB · พร้อมอัปโหลดเมื่อกดบันทึก';
        hint.style.color = '#059669';
        var url = URL.createObjectURL(f);
        thumb.innerHTML = '<img src="' + url + '" alt="" style="width:100%;height:100%;object-fit:cover">';
        clear.style.display = ''; setStyle(true);
    }

    reset();   // ถ้ามี error จาก server (โหลดหน้าใหม่) จะแสดงแดงค้างไว้ทันที
    input.addEventListener('change', show);
    clear.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); reset(); });
    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); setStyle(true); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); if (!(input.files && input.files[0])) setStyle(false); });
    });
    drop.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); }
    });
})();
</script>

<?= $this->endSection() ?>
