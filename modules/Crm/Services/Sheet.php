<?php

namespace Modules\Crm\Services;

use RuntimeException;
use ZipArchive;

/** Чтение и запись xlsx без библиотек: файл это zip с xml внутри. */
class Sheet
{
    /** Строки первого листа. Даты остаются числами Excel, их переводит date(). */
    public static function read(string $file): array
    {
        $zip = new ZipArchive();
        if ($zip->open($file) !== true || ($xml = $zip->getFromName('xl/worksheets/sheet1.xml')) === false) {
            throw new RuntimeException('Это не таблица xlsx');
        }
        $shared = [];
        if ($s = $zip->getFromName('xl/sharedStrings.xml')) {
            foreach (simplexml_load_string($s)->si as $si) {
                $shared[] = isset($si->t) ? (string) $si->t : implode('', array_map(fn ($r) => (string) $r->t, iterator_to_array($si->r, false)));
            }
        }
        $zip->close();
        $rows = [];
        foreach (simplexml_load_string($xml)->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $c) {
                $col  = self::index(preg_replace('/\d/', '', (string) $c['r']));
                $line[$col] = match ((string) $c['t']) { 's' => $shared[(int) $c->v] ?? '', 'inlineStr' => (string) $c->is->t, default => (string) $c->v };
            }
            if (array_filter($line, fn ($v) => trim($v) !== '')) {
                $rows[] = $line;
            }
        }

        return $rows;
    }

    private static function index(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $l) {
            $n = $n * 26 + ord($l) - 64;
        }

        return $n - 1;
    }

    /** 46197 или 24.06.2026 -> 2026-06-24 */
    public static function date(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }

        return is_numeric($v) ? gmdate('Y-m-d', (int) round(((float) $v - 25569) * 86400)) : (($t = strtotime(str_replace('/', '.', $v))) ? date('Y-m-d', $t) : null);
    }

    /** Готовый xlsx строкой: первая строка - заголовки, числа числами, даты Y-m-d датами */
    public static function make(array $rows, string $name = 'Сделки'): string
    {
        $e    = fn ($v) => htmlspecialchars((string) $v, ENT_XML1);
        $body = '';
        $wide = [];
        foreach ($rows as $i => $row) {
            $body .= '<row r="' . ($i + 1) . '">';
            foreach (array_values($row) as $j => $v) {
                $wide[$j] = min(46, max($wide[$j] ?? 10, mb_strlen((string) $v) + 3));
                $ref = chr(65 + $j) . ($i + 1);
                $body .= match (true) {
                    $v === null || $v === '' => '', is_int($v) => "<c r=\"$ref\"><v>$v</v></c>",
                    (bool) preg_match('/^\d{4}-\d\d-\d\d$/', (string) $v) => "<c r=\"$ref\" s=\"2\"><v>" . (strtotime($v . ' UTC') / 86400 + 25569) . '</v></c>',
                    default => "<c r=\"$ref\" t=\"inlineStr\"" . ($i ? '' : ' s="1"') . '><is><t>' . $e($v) . '</t></is></c>',
                };
            }
            $body .= '</row>';
        }
        $cols = implode('', array_map(fn ($j, $w) => '<col min="' . ($j + 1) . '" max="' . ($j + 1) . "\" width=\"$w\" customWidth=\"1\"/>", array_keys($wide), $wide));
        $ns   = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $rel  = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $tmp  = tempnam(WRITEPATH . 'cache', 'xls');
        $zip  = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $head . "<workbook $ns xmlns:r=\"$rel\"><sheets><sheet name=\"" . $e($name) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/styles.xml', $head . "<styleSheet $ns><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"1\"><fill><patternFill patternType=\"none\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"3\"><xf/><xf fontId=\"1\" applyFont=\"1\"/><xf numFmtId=\"14\" applyNumberFormat=\"1\"/></cellXfs></styleSheet>");
        $zip->addFromString('xl/worksheets/sheet1.xml', $head . "<worksheet $ns><cols>$cols</cols><sheetData>$body</sheetData></worksheet>");
        $zip->close();
        $out = file_get_contents($tmp);
        unlink($tmp);

        return $out;
    }
}
