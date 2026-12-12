<?php

namespace App\Controllers\Admin;

use Config\Database;

/**
 * ประวัติการใช้งาน (activity_logs) — เฉพาะผู้ดูแลระบบ
 */
class Logs extends AdminController
{
    public function index()
    {
        $f = [
            'module'    => $this->request->getGet('module') ?: '',
            'action'    => $this->request->getGet('action') ?: '',
            'user_id'   => $this->request->getGet('user_id') ?: '',
            'date_from' => $this->request->getGet('date_from') ?: date('Y-m-d', strtotime('-30 days')),
            'date_to'   => $this->request->getGet('date_to') ?: date('Y-m-d'),
            'q'         => trim((string) $this->request->getGet('q')),
        ];

        $logs = [];
        $users = [];
        $error = null;
        try {
            $db = Database::connect();
            $b  = $db->table('activity_logs')
                ->where('created_at >=', $f['date_from'] . ' 00:00:00')
                ->where('created_at <=', $f['date_to'] . ' 23:59:59');
            if ($f['module'])  $b->where('module', $f['module']);
            if ($f['action'])  $b->where('action', $f['action']);
            if ($f['user_id']) $b->where('user_id', (int) $f['user_id']);
            if ($f['q'] !== '') {
                $b->groupStart()->like('record_label', $f['q'])->orLike('detail', $f['q'])
                  ->orLike('username', $f['q'])->orLike('full_name', $f['q'])->groupEnd();
            }
            $logs  = $b->orderBy('id', 'DESC')->limit(1000)->get()->getResult();
            $users = $db->table('users')->select('id, username, full_name')->orderBy('username')->get()->getResult();
        } catch (\Throwable $e) {
            $error = 'ยังไม่มีตาราง activity_logs — กรุณารัน spd_activity_logs.sql';
        }

        return $this->render('admin/logs/index', [
            'title'   => 'ประวัติการใช้งาน',
            'logs'    => $logs,
            'users'   => $users,
            'f'       => $f,
            'error'   => $error,
            'modules' => ['requisition' => 'ใบเบิกพัสดุ', 'specs' => 'คุณลักษณะวัสดุอุปกรณ์'],
            'actions' => ['create', 'update', 'delete', 'restore', 'deliver', 'cancel_delivery', 'import'],
        ]);
    }
}
