<?php

namespace App\Support;

use ZipArchive;

/**
 * كاتب ملفات Excel (.xlsx) بسيط بدون مكتبات خارجية.
 * كل ورقة: صف عناوين عريض + صفوف بيانات، من اليمين لليسار، والأرقام تبقى أرقاماً قابلة للجمع.
 */
class XlsxWriter
{
    /** @var array<int, array{name: string, head: array, rows: array, widths: array}> */
    private array $sheets = [];

    /**
     * @param  array<int, string>  $head  عناوين الأعمدة
     * @param  array<int, array<int, mixed>>  $rows  الصفوف (الأرقام float/int تُكتب كأرقام)
     * @param  array<int, int>  $widths  عرض كل عمود (اختياري)
     */
    public function addSheet(string $name, array $head, array $rows, array $widths = []): self
    {
        $this->sheets[] = ['name' => mb_substr($name, 0, 31), 'head' => $head, 'rows' => $rows, 'widths' => $widths];

        return $this;
    }

    public function save(string $path): void
    {
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $n = count($this->sheets);

        $types = '';
        $wbSheets = '';
        $wbRels = '';
        foreach ($this->sheets as $i => $sheet) {
            $id = $i + 1;
            $types .= '<Override PartName="/xl/worksheets/sheet'.$id.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets .= '<sheet name="'.$this->esc($sheet['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
            $wbRels .= '<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$id.'.xml', $this->sheetXml($sheet));
        }

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$types.'</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$wbSheets.'</sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$wbRels
            .'<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');

        // 0 = عادي، 1 = عنوان عريض بخلفية، 2 = رقم بفاصلة ومنزلتين
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1F3A5F"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');

        $zip->close();
    }

    private function sheetXml(array $sheet): string
    {
        $cols = '';
        foreach ($sheet['head'] as $i => $_) {
            $w = $sheet['widths'][$i] ?? 16;
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        $xml = $this->row(1, $sheet['head'], true);
        foreach (array_values($sheet['rows']) as $r => $row) {
            $xml .= $this->row($r + 2, $row, false);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView rightToLeft="1" workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>'.$cols.'</cols>'
            .'<sheetData>'.$xml.'</sheetData></worksheet>';
    }

    private function row(int $r, array $cells, bool $head): string
    {
        $out = '<row r="'.$r.'">';
        foreach (array_values($cells) as $c => $v) {
            $ref = $this->col($c).$r;
            if ($head) {
                $out .= '<c r="'.$ref.'" t="inlineStr" s="1"><is><t>'.$this->esc((string) $v).'</t></is></c>';
            } elseif (is_int($v) || is_float($v)) {
                $out .= '<c r="'.$ref.'" s="2"><v>'.round((float) $v, 2).'</v></c>';
            } elseif ($v !== null && $v !== '') {
                $out .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$this->esc((string) $v).'</t></is></c>';
            }
        }

        return $out.'</row>';
    }

    private function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private function esc(string $s): string
    {
        // إزالة رموز التحكم غير المسموحة في XML
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
