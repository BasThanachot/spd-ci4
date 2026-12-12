<?php

namespace App\Libraries;

/**
 * ตัวอ่านไฟล์ .xlsx แบบเบา (ไม่ต้องติดตั้งไลบรารีเพิ่ม — ใช้ ZipArchive + DOM ของ PHP)
 * อ่านได้: ข้อความ/ตัวเลขในชีตแรก, ข้อความสีแดง (ทั้งช่องหรือบางส่วน -> [red]...[/red]), รูปที่วางในชีต
 */
class XlsxReader
{
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private \ZipArchive $zip;
    private string $sheetPath = '';
    public string $sheetName  = '';

    /** sharedStrings: [['text' => ข้อความล้วน, 'markup' => ข้อความที่มี [red]]] */
    private array $shared = [];
    /** cellXfs index => ตัวอักษรทั้งช่องเป็นสีแดงไหม */
    private array $xfRed = [];

    public static function available(): bool
    {
        return class_exists(\ZipArchive::class) && class_exists(\DOMDocument::class);
    }

    public function __construct(string $file)
    {
        $this->zip = new \ZipArchive();
        if ($this->zip->open($file) !== true || $this->zip->locateName('xl/workbook.xml') === false) {
            throw new \RuntimeException('เปิดไฟล์ไม่ได้ — ต้องเป็นไฟล์ Excel แบบ .xlsx');
        }
        $this->resolveFirstSheet();
        $this->loadSharedStrings();
        $this->loadStyles();
    }

    public function __destruct()
    {
        @$this->zip->close();
    }

    /* ---------------- helpers ---------------- */

    private function dom(string $path): ?\DOMDocument
    {
        $xml = $this->zip->getFromName($path);
        if ($xml === false) {
            return null;
        }
        $d = new \DOMDocument();
        $d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);

        return $d;
    }

    /** ลูกโดยตรงที่ชื่อ (local name) ตรงกัน */
    private static function kids(\DOMNode $node, string $local): array
    {
        $out = [];
        foreach ($node->childNodes as $c) {
            if ($c instanceof \DOMElement && $c->localName === $local) {
                $out[] = $c;
            }
        }

        return $out;
    }

    private static function kid(\DOMNode $node, string $local): ?\DOMElement
    {
        return self::kids($node, $local)[0] ?? null;
    }

    /** รวม path แบบ relative ของไฟล์ใน zip */
    private static function resolve(string $baseDir, string $target): string
    {
        if (strpos($target, '/') === 0) {
            return ltrim($target, '/');
        }
        $parts = explode('/', trim($baseDir, '/') . '/' . $target);
        $out   = [];
        foreach ($parts as $p) {
            if ($p === '..') {
                array_pop($out);
            } elseif ($p !== '.' && $p !== '') {
                $out[] = $p;
            }
        }

        return implode('/', $out);
    }

    /** อ่านไฟล์ .rels -> [Id => ['target' => path เต็ม, 'type' => ...]] */
    private function rels(string $forPath): array
    {
        $relsPath = dirname($forPath) . '/_rels/' . basename($forPath) . '.rels';
        $d        = $this->dom($relsPath);
        $out      = [];
        if (! $d) {
            return $out;
        }
        foreach ($d->getElementsByTagNameNS('*', 'Relationship') as $r) {
            if ($r->getAttribute('TargetMode') === 'External') {
                continue;
            }
            $out[$r->getAttribute('Id')] = [
                'target' => self::resolve(dirname($forPath), $r->getAttribute('Target')),
                'type'   => $r->getAttribute('Type'),
            ];
        }

        return $out;
    }

    /** สีแดงไหม (รับ ARGB เช่น FFFF0000 / FFC00000) */
    private static function isRed(?string $rgb): bool
    {
        if (! $rgb || strlen($rgb) < 6) {
            return false;
        }
        $hex = substr($rgb, -6);
        [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        return $r >= 0xC0 && $g <= 0x60 && $b <= 0x60;
    }

    private static function colorRgb(?\DOMElement $parent): ?string
    {
        $c = $parent ? self::kid($parent, 'color') : null;

        return $c ? $c->getAttribute('rgb') : null;
    }

    /** ห่อข้อความแดงด้วย [red] โดยเก็บช่องว่างหน้า/หลังไว้นอกแท็ก */
    private static function wrapRed(string $t): string
    {
        if (trim($t) === '') {
            return $t;
        }
        preg_match('/^(\s*)(.*?)(\s*)$/su', $t, $m);

        return $m[1] . '[red]' . $m[2] . '[/red]' . $m[3];
    }

    public static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n;
    }

    /* ---------------- load ---------------- */

    private function resolveFirstSheet(): void
    {
        $wb    = $this->dom('xl/workbook.xml');
        $sheet = $wb ? $wb->getElementsByTagNameNS('*', 'sheet')->item(0) : null;
        if (! $sheet) {
            throw new \RuntimeException('ไม่พบชีตในไฟล์');
        }
        $this->sheetName = $sheet->getAttribute('name');
        $rid             = $sheet->getAttributeNS(self::NS_REL, 'id');
        $rels            = $this->rels('xl/workbook.xml');
        $this->sheetPath = $rels[$rid]['target'] ?? 'xl/worksheets/sheet1.xml';
    }

    /** ข้อความของ <si>/<is> พร้อมสีแดงรายช่วง */
    private static function readRichNode(\DOMElement $si): array
    {
        $text = '';
        $mark = '';
        $t    = self::kid($si, 't');
        if ($t) {
            $text = $mark = $t->textContent;
        }
        foreach (self::kids($si, 'r') as $r) {
            $rt = '';
            foreach (self::kids($r, 't') as $tt) {
                $rt .= $tt->textContent;
            }
            $red = self::isRed(self::colorRgb(self::kid($r, 'rPr')));
            $text .= $rt;
            $mark .= $red ? self::wrapRed($rt) : $rt;
        }

        return ['text' => $text, 'markup' => $mark];
    }

    private function loadSharedStrings(): void
    {
        $d = $this->dom('xl/sharedStrings.xml');
        if (! $d) {
            return;
        }
        foreach (self::kids($d->documentElement, 'si') as $si) {
            $this->shared[] = self::readRichNode($si);
        }
    }

    private function loadStyles(): void
    {
        $d = $this->dom('xl/styles.xml');
        if (! $d) {
            return;
        }
        $fontRed = [];
        $fonts   = self::kid($d->documentElement, 'fonts');
        if ($fonts) {
            foreach (self::kids($fonts, 'font') as $i => $f) {
                $fontRed[$i] = self::isRed(self::colorRgb($f));
            }
        }
        $xfs = self::kid($d->documentElement, 'cellXfs');
        if ($xfs) {
            foreach (self::kids($xfs, 'xf') as $i => $xf) {
                $this->xfRed[$i] = $fontRed[(int) $xf->getAttribute('fontId')] ?? false;
            }
        }
    }

    /* ---------------- public ---------------- */

    /**
     * อ่านทุกแถวของชีตแรก
     * คืน [เลขแถว => [เลขคอลัมน์ => ['text' => ข้อความล้วน, 'markup' => ข้อความที่มี [red]]]]
     */
    public function rows(): array
    {
        $d = $this->dom($this->sheetPath);
        if (! $d) {
            throw new \RuntimeException('อ่านข้อมูลในชีตไม่ได้');
        }
        $out = [];
        foreach ($d->getElementsByTagNameNS('*', 'row') as $row) {
            $rn = (int) $row->getAttribute('r');
            $ci = 0;
            foreach (self::kids($row, 'c') as $c) {
                $ref = $c->getAttribute('r');
                $ci  = preg_match('/^([A-Z]+)/i', $ref, $m) ? self::colIndex($m[1]) : $ci + 1;
                $type = $c->getAttribute('t');
                $v    = self::kid($c, 'v');

                if ($type === 's') {
                    $cell = $this->shared[(int) ($v ? $v->textContent : -1)] ?? ['text' => '', 'markup' => ''];
                } elseif ($type === 'inlineStr') {
                    $is   = self::kid($c, 'is');
                    $cell = $is ? self::readRichNode($is) : ['text' => '', 'markup' => ''];
                } else {
                    $val  = $v ? $v->textContent : '';
                    if ($type === 'b') {
                        $val = $val === '1' ? 'TRUE' : 'FALSE';
                    }
                    $cell = ['text' => $val, 'markup' => $val];
                }

                // ทั้งช่องเป็นสีแดง (สีจากรูปแบบเซลล์) และยังไม่มีสีรายช่วง
                if (($this->xfRed[(int) $c->getAttribute('s')] ?? false) && strpos($cell['markup'], '[red]') === false) {
                    $cell['markup'] = self::wrapRed($cell['text']);
                }
                if ($cell['text'] !== '') {
                    $out[$rn][$ci] = $cell;
                }
            }
        }
        ksort($out);

        return $out;
    }

    /**
     * รูปที่วางในชีต: [['row' => แถว, 'col' => คอลัมน์ (มุมซ้ายบนของรูป), 'path' => path ใน zip, 'ext' => นามสกุล]]
     */
    public function images(): array
    {
        $out = [];
        foreach ($this->rels($this->sheetPath) as $rel) {
            if (substr($rel['type'], -8) !== '/drawing') {
                continue;
            }
            $drawingPath = $rel['target'];
            $d           = $this->dom($drawingPath);
            if (! $d) {
                continue;
            }
            $media = $this->rels($drawingPath);
            foreach ($d->documentElement->childNodes as $anchor) {
                if (! $anchor instanceof \DOMElement || ! in_array($anchor->localName, ['twoCellAnchor', 'oneCellAnchor'], true)) {
                    continue;
                }
                $from = self::kid($anchor, 'from');
                $blip = $anchor->getElementsByTagNameNS('*', 'blip')->item(0);
                if (! $from || ! $blip) {
                    continue;
                }
                $rid = $blip->getAttributeNS(self::NS_REL, 'embed');
                if (! isset($media[$rid])) {
                    continue;
                }
                $rowEl = self::kid($from, 'row');
                $colEl = self::kid($from, 'col');
                $out[] = [
                    'row'  => (int) ($rowEl ? $rowEl->textContent : 0) + 1,
                    'col'  => (int) ($colEl ? $colEl->textContent : 0) + 1,
                    'path' => $media[$rid]['target'],
                    'ext'  => strtolower(pathinfo($media[$rid]['target'], PATHINFO_EXTENSION)),
                ];
            }
        }

        return $out;
    }

    /** ข้อมูลไบนารีของรูป */
    public function imageData(string $path): ?string
    {
        $data = $this->zip->getFromName($path);

        return $data === false ? null : $data;
    }
}
