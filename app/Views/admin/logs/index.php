<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $inp = 'w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-navy-500'; ?>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="px-5 py-3 border-b border-slate-100"><h3 class="font-medium text-slate-700">ประวัติการใช้งาน (ใครทำอะไร เมื่อไร)</h3></div>

    <form method="get" class="grid grid-cols-1 md:grid-cols-6 gap-3 px-5 pt-4 items-end">
        <div><label class="block text-xs text-slate-500 mb-1">ตั้งแต่</label><input type="date" name="date_from" value="<?= esc($f['date_from']) ?>" class="<?= $inp ?>"></div>
        <div><label class="block text-xs text-slate-500 mb-1">ถึง</label><input type="date" name="date_to" value="<?= esc($f['date_to']) ?>" class="<?= $inp ?>"></div>
        <div><label class="block text-xs text-slate-500 mb-1">โมดูล</label>
            <select name="module" class="<?= $inp ?>"><option value="">ทั้งหมด</option>
                <?php foreach ($modules as $k => $lbl): ?><option value="<?= $k ?>" <?= $f['module'] === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?>
            </select></div>
        <div><label class="block text-xs text-slate-500 mb-1">การกระทำ</label>
            <select name="action" class="<?= $inp ?>"><option value="">ทั้งหมด</option>
                <?php foreach ($actions as $a): ?><option value="<?= $a ?>" <?= $f['action'] === $a ? 'selected' : '' ?>><?= esc(action_label($a)) ?></option><?php endforeach; ?>
            </select></div>
        <div><label class="block text-xs text-slate-500 mb-1">ผู้ใช้</label>
            <select name="user_id" class="<?= $inp ?>"><option value="">ทั้งหมด</option>
                <?php foreach ($users as $u): ?><option value="<?= $u->id ?>" <?= (string) $f['user_id'] === (string) $u->id ? 'selected' : '' ?>><?= esc($u->username . ' - ' . $u->full_name) ?></option><?php endforeach; ?>
            </select></div>
        <div class="flex gap-2">
            <input type="text" name="q" value="<?= esc($f['q']) ?>" placeholder="คำค้น เช่น เลขที่หน่วยจ่าย" class="<?= $inp ?>">
            <button class="shrink-0 bg-navy-600 hover:bg-navy-700 text-white text-sm rounded-lg px-3 py-1.5"><i class="fas fa-search"></i></button>
        </div>
    </form>

    <div class="p-5">
        <?php if ($error): ?>
            <div class="rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-2.5"><?= esc($error) ?></div>
        <?php else: ?>
        <table class="datatable table-auto w-full text-sm">
            <thead><tr class="text-left text-slate-500 border-b border-slate-200">
                <th class="px-3 py-2 font-medium">วันเวลา</th>
                <th class="px-3 py-2 font-medium">ผู้ใช้</th>
                <th class="px-3 py-2 font-medium">โมดูล</th>
                <th class="px-3 py-2 font-medium">การกระทำ</th>
                <th class="px-3 py-2 font-medium">รายการ</th>
                <th class="px-3 py-2 font-medium">รายละเอียด</th>
                <th class="px-3 py-2 font-medium">IP</th>
            </tr></thead>
            <tbody>
            <?php foreach ($logs as $lg): ?>
                <tr class="border-b border-slate-100 hover:bg-slate-50 align-top">
                    <td class="px-3 py-2 whitespace-nowrap" data-order="<?= esc($lg->created_at) ?>"><?= esc(thai_datetime($lg->created_at, true)) ?></td>
                    <td class="px-3 py-2"><?= esc($lg->full_name ?: $lg->username) ?><div class="text-xs text-slate-400"><?= esc($lg->username) ?></div></td>
                    <td class="px-3 py-2"><?= esc($modules[$lg->module] ?? $lg->module) ?></td>
                    <td class="px-3 py-2"><?= esc(action_label($lg->action)) ?></td>
                    <td class="px-3 py-2">
                        <?php if ($lg->module === 'requisition' && $lg->record_id && $lg->action !== 'delete'): ?>
                            <a href="<?= site_url('documents/requisition/view/' . $lg->record_id) ?>" class="text-navy-600 underline"><?= esc($lg->record_label ?: '#' . $lg->record_id) ?></a>
                        <?php else: ?><?= esc($lg->record_label ?: ($lg->record_id ? '#' . $lg->record_id : '-')) ?><?php endif; ?>
                    </td>
                    <td class="px-3 py-2 text-slate-600"><?= nl2br(esc($lg->detail ?? '')) ?></td>
                    <td class="px-3 py-2 text-xs text-slate-400"><?= esc($lg->ip_address) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="mt-2 text-xs text-slate-400">แสดงล่าสุดไม่เกิน 1,000 รายการตามเงื่อนไข</p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
