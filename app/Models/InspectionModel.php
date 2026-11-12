<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * ทะเบียนผลการตรวจรับ (inspection_register) — ใช้ได้เฉพาะแผนกควบคุม
 */
class InspectionModel extends Model
{
    protected $table          = 'inspection_register';
    protected $primaryKey     = 'id';
    protected $returnType     = 'object';
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'warehouse_id', 'inspect_date', 'control_no', 'admin_no', 'kks_no',
        'req_unit', 'contract_no', 'amount', 'items', 'report_file', 'fiscal_year',
        'created_at', 'created_by', 'updated_at', 'updated_by', 'deleted_at', 'deleted_by',
    ];

    private function baseSelect()
    {
        return $this->db->table('inspection_register ir')
            ->select('ir.*, wh.department_name AS warehouse_name, 
                creator.full_name AS creator_name, editor.full_name AS editor_name')
            ->join('departments wh', 'wh.id = ir.warehouse_id', 'left')
            ->join('users creator', 'creator.id = ir.created_by', 'left')
            ->join('users editor', 'editor.id = ir.updated_by', 'left');
    }

    /** หนึ่งรายการพร้อม join (หน้าดูรายละเอียด) */
    public function findWithJoins($id)
    {
        return $this->baseSelect()->where('ir.id', $id)->where('ir.deleted_at', null)->get()->getRow();
    }

    /** รายการในปีงบ + ค้นหา (เลขควบคุม/เลขธุรการ/คคซ./สัญญา/รายการ) + กรองคลัง */
    public function getByYear(string $ys, string $ye, ?string $q = null, ?int $warehouseId = null): array
    {
        $b = $this->baseSelect()
            ->where('ir.deleted_at', null)
            ->where('ir.inspect_date >=', $ys)
            ->where('ir.inspect_date <=', $ye);

        if ($warehouseId) {
            $b->where('ir.warehouse_id', $warehouseId);
        }
        if ($q) {
            $b->groupStart()
              ->like('ir.control_no', $q)
              ->orLike('ir.admin_no', $q)
              ->orLike('ir.kks_no', $q)
              ->orLike('ir.contract_no', $q)
              ->orLike('ir.req_unit', $q)
              ->orLike('ir.items', $q)
              ->groupEnd();
        }

        return $b->orderBy('ir.inspect_date', 'DESC')->orderBy('ir.id', 'DESC')->get()->getResult();
    }

    public function getDeleted(): array
    {
        return $this->baseSelect()
            ->where('ir.deleted_at IS NOT NULL', null, false)
            ->orderBy('ir.inspect_date', 'DESC')
            ->get()->getResult();
    }
}
