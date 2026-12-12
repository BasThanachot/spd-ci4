<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * คุณลักษณะรายการจัดหาวัสดุอุปกรณ์ (material_specs)
 * ทุกคนดูได้ / แก้ไขได้เฉพาะ admin + ผู้ที่ admin อนุญาต (users.can_edit_specs)
 */
class MaterialSpecModel extends Model
{
    protected $table          = 'material_specs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'object';
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'seq', 'nsn', 'item_name', 'unit', 'unit_price', 'spec', 'image', 'remark',
        'created_at', 'created_by', 'updated_at', 'updated_by', 'deleted_at', 'deleted_by',
    ];

    private function baseSelect()
    {
        return $this->db->table('material_specs ms')
            ->select('ms.*, creator.full_name AS creator_name, editor.full_name AS editor_name')
            ->join('users creator', 'creator.id = ms.created_by', 'left')
            ->join('users editor', 'editor.id = ms.updated_by', 'left');
    }

    public function findWithJoins($id)
    {
        return $this->baseSelect()->where('ms.id', $id)->where('ms.deleted_at', null)->get()->getRow();
    }

    /** รายการทั้งหมด เรียงตามลำดับ (หน้าเว็บค้นหาต่อด้วย DataTables) */
    public function getList(?string $q = null): array
    {
        $b = $this->baseSelect()->where('ms.deleted_at', null);
        if ($q) {
            $b->groupStart()
              ->like('ms.nsn', $q)
              ->orLike('ms.item_name', $q)
              ->orLike('ms.spec', $q)
              ->groupEnd();
        }

        return $b->orderBy('ms.seq', 'ASC')->orderBy('ms.id', 'ASC')->get()->getResult();
    }

    public function getDeleted(): array
    {
        return $this->baseSelect()
            ->where('ms.deleted_at IS NOT NULL', null, false)
            ->orderBy('ms.deleted_at', 'DESC')
            ->get()->getResult();
    }

    /** ลำดับถัดไป (ค่าเริ่มต้นตอนเพิ่มรายการ) */
    public function nextSeq(): int
    {
        $row = $this->db->table('material_specs')->selectMax('seq', 'm')->get()->getRow();

        return (int) ($row->m ?? 0) + 1;
    }
}
