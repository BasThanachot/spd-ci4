<?php

namespace App\Controllers;

/**
 * เสิร์ฟไฟล์แนบใน public/uploads ผ่าน CI4 เอง
 * ใช้เป็น fallback เมื่อ Apache เสิร์ฟไฟล์สแตติกไม่ได้ (config baseURL/.htaccess บน server ไม่ตรง)
 * ป้องกัน path traversal และจำกัดเฉพาะไฟล์ชนิดที่อนุญาต
 */
class FileController extends BaseController
{
    public function serve(string $path = '')
    {
        $base = realpath(FCPATH . 'uploads');
        $full = realpath(FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $path);

        // ต้องอยู่ภายใน public/uploads เท่านั้น และต้องเป็นไฟล์จริง
        if ($base === false || $full === false
            || strncmp($full, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) !== 0
            || ! is_file($full)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ไม่พบไฟล์');
        }

        $ext   = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mimes = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
        ];
        if (! isset($mimes[$ext])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('ชนิดไฟล์ไม่อนุญาต');
        }

        return $this->response
            ->setHeader('Content-Type', $mimes[$ext])
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($full) . '"')
            ->setHeader('Content-Length', (string) filesize($full))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($full));
    }
}
