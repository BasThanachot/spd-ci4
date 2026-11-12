<?php

namespace App\Controllers\Documents;

use App\Controllers\BaseController;
use App\Models\DocumentRequisitionModel;
use App\Models\DepartmentModel;
use App\Models\AgencyModel;
use Config\Database;

/**
 * ใบเบิกพัสดุ — พอร์ตจาก CI3 documents/Requisition
 * workflow: ลงรับ (staff/admin) -> สั่งจ่าย (warehouse/admin) -> ยกเลิก (admin)
 * การเห็นข้อมูลรายคลัง: allowed_warehouse_ids() (admin ตั้งได้ที่ จัดการผู้ใช้ -> คลังที่เห็นได้)
 */
class Requisition extends BaseController
{
    private DocumentRequisitionModel $docs;
    /** คลังที่เห็นได้ (null = ทุกคลัง) */
    private ?array $allowed = null;
    private string $role = '';

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->docs = new DocumentRequisitionModel();
        $this->role = (string) current_role();

        $this->allowed = allowed_warehouse_ids();
    }

    /** กันเข้าถึงใบเบิกของคลังที่ไม่มีสิทธิ์เห็น */
    private function denyUnlessCanSee($doc): void
    {
        if (! can_see_warehouse((int) $doc->department_id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ไม่มีสิทธิ์เข้าถึงรายการของคลังนี้');
        }
    }

    /** ลงรับ/แก้ไข/ลบ/สั่งจ่าย: ใครเห็นคลังไหน จัดการคลังนั้นได้ (ไม่ผูกกับ role แล้ว) */
    private function denyUnlessStaff()
    {
        if (! can_manage_requisition()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ยังไม่มีคลังที่จัดการได้ (ติดต่อผู้ดูแลระบบ)');
        }
    }

    private function denyUnlessWarehouseOrAdmin()
    {
        $this->denyUnlessStaff();
    }

    /** ชื่อช่องสำหรับ log การแก้ไข */
    private function logLabels(): array
    {
        return [
            'department_id' => 'คลัง', 'delivery_unit_no' => 'เลขที่หน่วยจ่าย', 'req_no' => 'เลขที่ใบเบิก',
            'order_no' => 'ใบสั่งรับ', 'contract_no' => 'เลขที่สัญญา', 'receive_date' => 'วันที่รับ',
            'warehouse_date' => 'วันที่ลงคลัง', 'req_department' => 'หน่วยเบิก', 'qty' => 'จำนวนรายการ',
            'remark' => 'หมายเหตุ', 'req_file' => 'ไฟล์ใบเบิก',
        ];
    }

    private function logDisplay(): array
    {
        $deptNames = array_column((new DepartmentModel())->withDeleted()->findAll(), 'department_name', 'id');
        $agNames   = array_column((new AgencyModel())->withDeleted()->findAll(), 'agency_name', 'id');
        $dash      = static fn($v) => ($v === null || $v === '') ? '-' : (string) $v;

        return [
            'department_id'  => static fn($v) => $deptNames[$v] ?? $dash($v),
            'req_department' => static fn($v) => $agNames[$v] ?? $dash($v),
            'req_file'       => static fn($v) => $v ? 'มีไฟล์' : '-',
        ];
    }

    private function dropdowns(array &$data): void
    {
        $departments = (new DepartmentModel())->getActive('department_name');
        if ($this->allowed !== null) {   // dropdown คลัง เฉพาะคลังที่เห็นได้
            $departments = array_values(array_filter($departments, fn($d) => in_array((int) $d->id, $this->allowed, true)));
        }
        $data['departments'] = $departments;
        $data['agencies']    = (new AgencyModel())->getActive('agency_name');
    }

    private function createRules(): array
    {
        return [
            'department_id'  => 'required|is_natural_no_zero',
            'receive_date'   => 'required|valid_date[Y-m-d]',
            'req_no'         => 'required|max_length[100]',
            'order_no'       => 'permit_empty|max_length[100]',
            'contract_no'    => 'permit_empty|max_length[100]',
            'qty'            => 'required|is_natural',
            'req_department' => 'required|is_natural_no_zero',
        ];
    }

    public function index()
    {
        // ปีงบประมาณ (เริ่ม 1 ต.ค.) — default ปีงบปัจจุบันเสมอ
        $currentBe  = to_fiscal_year_be();
        $selectedBe = (int) ($this->request->getGet('year') ?: $currentBe);
        $selectedBe = max(min($selectedBe, $currentBe), $currentBe - 4);
        $q          = $this->request->getGet('q') ?: null;
        $ys         = ($selectedBe - 543 - 1) . '-10-01';
        $ye         = ($selectedBe - 543) . '-09-30';

        $documents = $this->docs->getByYear($ys, $ye, $q, $this->allowed);

        return $this->render('documents/requisition/index', [
            'title'           => 'รับใบเบิกพัสดุ',
            'role'            => $this->role,
            'selected_year'   => $selectedBe,
            'available_years' => range($currentBe, $currentBe - 4),
            'documents'       => $documents,
        ]);
    }

    public function search()
    {
        $filters = [
            'keyword'        => $this->request->getGet('keyword'),
            'date_from'      => $this->request->getGet('date_from'),
            'date_to'        => $this->request->getGet('date_to'),
            'department_id'  => $this->request->getGet('department_id'),
            'req_department' => $this->request->getGet('req_department'),
            'status'         => $this->request->getGet('status'),
        ];
        if ($filters['department_id'] && ! can_see_warehouse((int) $filters['department_id'])) {
            $filters['department_id'] = null;
        }

        $hasFilter = (bool) ($filters['keyword'] || $filters['date_from'] || $filters['date_to']
            || $filters['department_id'] || $filters['req_department'] || $filters['status']
            || $this->allowed !== null);
        $filters['department_ids'] = $this->allowed;

        $data = $filters;
        $data['title']      = 'ค้นหาใบเบิกพัสดุ';
        $data['role']       = $this->role;
        $data['results']    = $hasFilter ? $this->docs->searchDocs($filters) : [];
        $data['has_filter'] = $hasFilter;
        $this->dropdowns($data);

        return $this->render('documents/requisition/search', $data);
    }

    public function view($id)
    {
        $doc = $this->docs->findWithJoins($id);
        if (! $doc || $doc->deleted_at) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->denyUnlessCanSee($doc);

        return $this->render('documents/requisition/view', [
            'title' => 'รายละเอียดใบเบิกพัสดุ', 'role' => $this->role, 'doc' => $doc,
            'logs'  => $this->recordLogs((int) $id),
        ]);
    }

    public function create()
    {
        $this->denyUnlessStaff();
        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->createRules())) {
            $deptId   = (int) $this->request->getPost('department_id');
            if (! can_see_warehouse($deptId)) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ไม่มีสิทธิ์ลงรับให้คลังนี้');
            }
            $dept     = (new DepartmentModel())->find($deptId);
            $deptCode = ($dept && $dept->department_code) ? $dept->department_code : 'XX';
            $recvDate = $this->request->getPost('receive_date');

            // อัปโหลดไฟล์ก่อน แล้วค่อยออกเลข — ถ้าอัปโหลดไม่ผ่าน เลขหน่วยจ่ายจะไม่ถูกใช้ไปเปล่าๆ
            $upload = upload_attachment('req_file', 'requisition');
            if (! $upload['success']) {
                $uploadError = $upload['error'];
            } else {
                // ออกเลข + บันทึกใน transaction เดียว ถ้าบันทึกไม่สำเร็จ ตัวนับจะย้อนกลับ
                $db = Database::connect();
                $db->transStart();

                $deliveryUnitNo = generate_delivery_unit_no($deptId, $deptCode, $recvDate);
                $warehouseDate  = $this->request->getPost('warehouse_date');
                $this->docs->insert([
                    'department_id'    => $deptId,
                    'delivery_unit_no' => $deliveryUnitNo,
                    'req_no'           => $this->request->getPost('req_no'),
                    'order_no'         => $this->request->getPost('order_no'),
                    'contract_no'      => $this->request->getPost('contract_no'),
                    'receive_date'     => $recvDate,
                    'warehouse_date'   => $warehouseDate ?: null,
                    'req_department'   => $this->request->getPost('req_department') ?: null,
                    'qty'              => $this->request->getPost('qty') ?: null,
                    'req_file'         => $upload['path'],
                    'remark'           => $this->request->getPost('remark'),
                    'status'           => 'received',
                    'created_at'       => date('Y-m-d H:i:s'),
                    'created_by'       => current_user_id(),
                ]);

                $db->transComplete();

                if ($db->transStatus() === false || $deliveryUnitNo === false) {
                    $uploadError = 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
                } else {
                    log_activity('requisition', 'create', (int) $this->docs->getInsertID(), $deliveryUnitNo,
                        'คลัง: ' . ($dept->department_name ?? '-') . ' / เลขที่ใบเบิก: ' . $this->request->getPost('req_no'));

                    return redirect()->to('documents/requisition')
                        ->with('success', 'ลงรับใบเบิกพัสดุเรียบร้อยแล้ว เลขที่หน่วยจ่าย ' . $deliveryUnitNo);
                }
            }
        }

        $data = ['title' => 'ลงรับใบเบิกพัสดุ', 'doc' => null, 'upload_error' => $uploadError];
        $this->dropdowns($data);

        return $this->render('documents/requisition/form', $data);
    }

    public function edit($id)
    {
        $this->denyUnlessStaff();

        $doc = $this->docs->find($id);
        if (! $doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->denyUnlessCanSee($doc);
        if ($doc->status === 'delivered') {
            return redirect()->to('documents/requisition')->with('error', 'ไม่สามารถแก้ไขรายการที่รับพัสดุแล้ว');
        }

        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->createRules())) {
            $upload = upload_attachment('req_file', 'requisition');
            if (! $upload['success']) {
                $uploadError = $upload['error'];
            } else {
                $warehouseDate = $this->request->getPost('warehouse_date');
                $update = [
                    'department_id'  => (int) $this->request->getPost('department_id'),
                    'req_no'         => $this->request->getPost('req_no'),
                    'order_no'       => $this->request->getPost('order_no'),
                    'contract_no'    => $this->request->getPost('contract_no'),
                    'receive_date'   => $this->request->getPost('receive_date'),
                    'warehouse_date' => $warehouseDate ?: null,
                    'req_department' => $this->request->getPost('req_department') ?: null,
                    'qty'            => $this->request->getPost('qty') ?: null,
                    'remark'         => $this->request->getPost('remark'),
                    'updated_at'     => date('Y-m-d H:i:s'),
                    'updated_by'     => current_user_id(),
                ];
                if ($upload['path']) {
                    $update['req_file'] = $upload['path'];
                }

                $db = Database::connect();
                $db->transStart();

                // เปลี่ยนคลัง -> ออกเลขที่หน่วยจ่ายใหม่จากตัวนับของคลังปลายทาง
                $newDeptId = $update['department_id'];
                if (! can_see_warehouse($newDeptId)) {
                    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ไม่มีสิทธิ์ย้ายไปคลังนี้');
                }
                $newNo     = null;
                if ($newDeptId !== (int) $doc->department_id) {
                    $newDept = (new DepartmentModel())->find($newDeptId);
                    $newCode = ($newDept && $newDept->department_code) ? $newDept->department_code : 'XX';
                    $newNo   = generate_delivery_unit_no($newDeptId, $newCode, $update['receive_date']);
                    $update['delivery_unit_no'] = $newNo;

                    // คืนเลขเดิมให้คลังเก่า ถ้าเป็นเลขล่าสุดของตัวนับ (กันเลขโดดตอนแก้คลังผิด)
                    $oldNum = explode('/', (string) $doc->delivery_unit_no)[0];   // 010022/70 -> 010022
                    if ($oldNum !== '' && ctype_digit($oldNum)) {
                        $db->query(
                            'UPDATE requisition_counters SET last_number = last_number - 1
                             WHERE department_id = ? AND fiscal_year_be = ? AND last_number = ?',
                            [(int) $doc->department_id, to_fiscal_year_be($doc->receive_date), (int) substr($oldNum, -4)]
                        );
                    }
                }

                $this->docs->update($id, $update);
                $db->transComplete();

                if ($db->transStatus() === false || $newNo === false) {
                    $uploadError = 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
                } else {
                    $msg = 'แก้ไขใบเบิกพัสดุเรียบร้อยแล้ว' . ($newNo ? ' เลขที่หน่วยจ่ายใหม่ ' . $newNo : '');
                    $changes = diff_fields($doc, $update, $this->logLabels(), $this->logDisplay());
                    if ($changes) {
                        log_activity('requisition', 'update', (int) $id, $newNo ?: $doc->delivery_unit_no, $changes);
                    }

                    return redirect()->to('documents/requisition')->with('success', $msg);
                }
            }
        }

        $data = ['title' => 'แก้ไขใบเบิกพัสดุ', 'doc' => $doc, 'upload_error' => $uploadError];
        $this->dropdowns($data);

        return $this->render('documents/requisition/form', $data);
    }

    /** ประวัติของใบเบิก 1 ใบ (หน้า view) */
    private function recordLogs(int $id): array
    {
        try {
            return Database::connect()->table('activity_logs')
                ->where('module', 'requisition')->where('record_id', $id)
                ->orderBy('id', 'DESC')->get()->getResult();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function deliver($id)
    {
        $this->denyUnlessWarehouseOrAdmin();

        $doc = $this->docs->find($id);
        if (! $doc || $doc->deleted_at) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->denyUnlessCanSee($doc);
        if ($doc->status === 'delivered') {
            return redirect()->to('documents/requisition/view/' . $id)->with('error', 'รายการนี้รับพัสดุแล้ว');
        }

        $rules = [
            'delivery_no'   => 'required|max_length[100]',
            'delivery_date' => 'required|valid_date[Y-m-d]',
            'delivery_name' => 'permit_empty|max_length[150]',
            'receive_name'  => 'permit_empty|max_length[150]',
        ];

        if ($this->request->getMethod() === 'post' && $this->validate($rules)) {
            $upload = upload_attachment('delivery_file', 'requisition');
            if (! $upload['success']) {
                return redirect()->to('documents/requisition/view/' . $id)->with('error', $upload['error']);
            }

            $update = [
                'status'        => 'delivered',
                'delivery_no'   => $this->request->getPost('delivery_no'),
                'delivery_date' => $this->request->getPost('delivery_date'),
                'delivery_name' => $this->request->getPost('delivery_name'),
                'receive_name'  => $this->request->getPost('receive_name'),
            ];
            if ($upload['path']) {
                $update['delivery_file'] = $upload['path'];
            }
            $this->docs->update($id, $update);
            log_activity('requisition', 'deliver', (int) $id, $doc->delivery_unit_no,
                'เลขที่สั่งจ่าย: ' . $update['delivery_no'] . ' / วันที่สั่งจ่าย: ' . $update['delivery_date']);

            return redirect()->to('documents/requisition/view/' . $id)->with('success', 'สั่งจ่ายพัสดุเรียบร้อยแล้ว');
        }

        // validation ล้มเหลว -> กลับไปหน้า view พร้อม error
        return redirect()->to('documents/requisition/view/' . $id)->withInput();
    }

    public function cancelDelivery($id)
    {
        if ($this->role !== 'admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('สำหรับผู้ดูแลระบบเท่านั้น');
        }

        $doc = $this->docs->find($id);
        if (! $doc || $doc->deleted_at) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if ($doc->status !== 'delivered') {
            return redirect()->to('documents/requisition/view/' . $id)->with('error', 'รายการนี้ยังไม่ได้สั่งจ่าย');
        }

        $this->docs->update($id, [
            'status'        => 'received',
            'delivery_no'   => null,
            'delivery_date' => null,
            'delivery_name' => null,
            'receive_name'  => null,
            'delivery_file' => null,
        ]);

        log_activity('requisition', 'cancel_delivery', (int) $id, $doc->delivery_unit_no,
            'เลขที่สั่งจ่ายเดิม: ' . ($doc->delivery_no ?: '-'));

        return redirect()->to('documents/requisition/view/' . $id)->with('success', 'ยกเลิกการสั่งจ่ายเรียบร้อยแล้ว');
    }

    public function delete($id)
    {
        $this->denyUnlessStaff();
        $doc = $this->docs->find($id);
        if (! $doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->denyUnlessCanSee($doc);
        $this->docs->update($id, ['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => current_user_id()]);
        log_activity('requisition', 'delete', (int) $id, $doc->delivery_unit_no, 'เลขที่ใบเบิก: ' . ($doc->req_no ?: '-'));

        return redirect()->to('documents/requisition')->with('success', 'ลบรายการเรียบร้อยแล้ว');
    }

    public function trashed()
    {
        $this->denyUnlessStaff();

        return $this->render('documents/requisition/trashed', [
            'title'     => 'รายการใบเบิกพัสดุที่ถูกลบ',
            'documents' => $this->docs->getDeleted($this->allowed),
        ]);
    }

    public function restore($id)
    {
        $this->denyUnlessStaff();
        $doc = $this->docs->withDeleted()->find($id);
        if (! $doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->denyUnlessCanSee($doc);
        $this->docs->update($id, ['deleted_at' => null, 'deleted_by' => null]);
        log_activity('requisition', 'restore', (int) $id, $doc->delivery_unit_no, 'เลขที่ใบเบิก: ' . ($doc->req_no ?: '-'));

        return redirect()->to('documents/requisition/trashed')->with('success', 'กู้คืนรายการเรียบร้อยแล้ว');
    }
}
