<?php

namespace App\Controllers\Documents;

use App\Controllers\BaseController;
use App\Models\InspectionModel;
use App\Models\DepartmentModel;

/**
 * ทะเบียนผลการตรวจรับ
 * สิทธิ์: เฉพาะผู้ใช้ที่อยู่แผนกควบคุม (ตั้งค่าที่ ตั้งค่าระบบ) + admin
 * แผนกของผู้ใช้ดูจาก users.personnel_id -> personnel.department_id
 */
class Inspection extends BaseController
{
    private InspectionModel $docs;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);

        if (! can_use_inspection()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('สำหรับแผนกควบคุมเท่านั้น');
        }

        $this->docs = new InspectionModel();
    }

    private function dropdowns(array &$data): void
    {
        $data['departments'] = (new DepartmentModel())->getActive('department_name');
    }

    private function rules(): array
    {
        return [
            'warehouse_id'      => 'required|is_natural_no_zero',
            'inspect_date'      => 'required|valid_date[Y-m-d]',
            'control_no'        => 'required|max_length[100]',
            'admin_no'          => 'permit_empty|max_length[100]',
            'kks_no'            => 'permit_empty|max_length[100]',
            'req_unit'          => 'required|max_length[255]',
            'contract_no'       => 'permit_empty|max_length[100]',
            'amount'            => 'permit_empty|max_length[100]',
            'items'             => 'permit_empty',
        ];
    }

    private function postData(): array
    {
        $date = $this->request->getPost('inspect_date');

        return [
            'warehouse_id'      => $this->request->getPost('warehouse_id'),
            'inspect_date'      => $date,
            'control_no'        => trim((string) $this->request->getPost('control_no')),
            'admin_no'          => trim((string) $this->request->getPost('admin_no')),
            'kks_no'            => trim((string) $this->request->getPost('kks_no')),
            'req_unit'          => trim((string) $this->request->getPost('req_unit')),
            'contract_no'       => trim((string) $this->request->getPost('contract_no')),
            'amount'            => trim((string) $this->request->getPost('amount')),
            'items'             => $this->request->getPost('items'),
            'fiscal_year'       => to_fiscal_year_be($date),
        ];
    }

    public function index()
    {
        $currentBe  = to_fiscal_year_be();
        $selectedBe = (int) ($this->request->getGet('year') ?: $currentBe);
        $selectedBe = max(min($selectedBe, $currentBe), $currentBe - 4);
        $ys         = ($selectedBe - 543 - 1) . '-10-01';
        $ye         = ($selectedBe - 543) . '-09-30';
        $q          = $this->request->getGet('q') ?: null;
        $wh         = (int) ($this->request->getGet('warehouse_id') ?: 0);

        $data = [
            'title'           => 'รายงานผลการตรวจรับ',
            'q'               => $q,
            'warehouse_id'    => $wh,
            'selected_year'   => $selectedBe,
            'available_years' => range($currentBe, $currentBe - 4),
            'documents'       => $this->docs->getByYear($ys, $ye, $q, $wh ?: null),
        ];
        $this->dropdowns($data);

        return $this->render('documents/inspection/index', $data);
    }

    public function view($id)
    {
        $doc = $this->docs->findWithJoins($id);
        if (! $doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('documents/inspection/view', ['title' => 'รายละเอียดผลการตรวจรับ', 'doc' => $doc]);
    }

    public function create()
    {
        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->rules())) {
            $upload = upload_attachment('report_file', 'inspection');

            if (! $upload['success']) {
                $uploadError = $upload['error'];
            } else {
                $this->docs->insert($this->postData() + [
                    'report_file' => $upload['path'],
                    'created_at'  => date('Y-m-d H:i:s'),
                    'created_by'  => current_user_id(),
                ]);

                return redirect()->to('documents/inspection')->with('success', 'บันทึกรายงานผลการตรวจรับเรียบร้อยแล้ว');
            }
        }

        $data = ['title' => 'เพิ่มรายงานผลการตรวจรับ', 'doc' => null, 'upload_error' => $uploadError];
        $this->dropdowns($data);

        return $this->render('documents/inspection/form', $data);
    }

    public function edit($id)
    {
        $doc = $this->docs->find($id);
        if (! $doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $uploadError = null;

        if ($this->request->getMethod() === 'post' && $this->validate($this->rules())) {
            $upload = upload_attachment('report_file', 'inspection');

            if (! $upload['success']) {
                $uploadError = $upload['error'];
            } else {
                $update = $this->postData() + [
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => current_user_id(),
                ];
                if ($upload['path']) {
                    $update['report_file'] = $upload['path'];
                }
                $this->docs->update($id, $update);

                return redirect()->to('documents/inspection')->with('success', 'แก้ไขรายงานผลการตรวจรับเรียบร้อยแล้ว');
            }
        }

        $data = ['title' => 'แก้ไขรายงานผลการตรวจรับ', 'doc' => $doc, 'upload_error' => $uploadError];
        $this->dropdowns($data);

        return $this->render('documents/inspection/form', $data);
    }

    public function delete($id)
    {
        $this->docs->update($id, ['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => current_user_id()]);

        return redirect()->to('documents/inspection')->with('success', 'ลบรายการเรียบร้อยแล้ว');
    }

    public function trashed()
    {
        return $this->render('documents/inspection/trashed', [
            'title'     => 'รายงานผลการตรวจรับที่ถูกลบ',
            'documents' => $this->docs->getDeleted(),
        ]);
    }

    public function restore($id)
    {
        $this->docs->update($id, ['deleted_at' => null, 'deleted_by' => null]);

        return redirect()->to('documents/inspection/trashed')->with('success', 'กู้คืนรายการเรียบร้อยแล้ว');
    }
}
