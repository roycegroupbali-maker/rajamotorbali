<?php

namespace App\Support;

use ZipArchive;

class Export
{
    // format=xlsx mengunduh Excel; selain itu membuka halaman cetak (Simpan sebagai PDF).
    public static function send(string $title, array $header, array $rows)
    {
        if (request()->query('format') !== 'xlsx') {
            return view('admin.report', compact('title', 'header', 'rows'));
        }

        $xml = '';
        foreach ([$header, ...$rows] as $row) {
            $xml .= '<row>';
            foreach ($row as $value) {
                $xml .= is_int($value) ? "<c><v>$value</v></c>"
                    : '<c t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
            }
            $xml .= '</row>';
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $ns = 'http://schemas.openxmlformats.org';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $zip->addFromString('[Content_Types].xml', "<Types xmlns=\"$ns/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"$type.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$type.worksheet+xml\"/></Types>");
        $zip->addFromString('_rels/.rels', "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"$ns/spreadsheetml/2006/main\" xmlns:r=\"$ns/officeDocument/2006/relationships\"><sheets><sheet name=\"Laporan\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>");
        $zip->addFromString('xl/worksheets/sheet1.xml', "<worksheet xmlns=\"$ns/spreadsheetml/2006/main\"><cols><col min=\"1\" max=\"8\" width=\"22\" customWidth=\"1\"/></cols><sheetData>$xml</sheetData></worksheet>");
        $zip->close();

        return response()->download($path, str($title)->slug().'.xlsx')->deleteFileAfterSend();
    }
}
