<?php

namespace App\Support;

class DashboardWorkbook
{
    public static function make(array $rows): string
    {
        $parts = [];
        $parts['[Content_Types].xml'] = <<<'XML'
            <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
            </Types>
            XML;
        $parts['_rels/.rels'] = <<<'XML'
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
            </Relationships>
            XML;
        $parts['xl/workbook.xml'] = <<<'XML'
            <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
                <sheets><sheet name="Tổng quan" sheetId="1" r:id="rId1"/></sheets>
            </workbook>
            XML;
        $parts['xl/_rels/workbook.xml.rels'] = <<<'XML'
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
            </Relationships>
            XML;
        $parts['xl/worksheets/sheet1.xml'] = self::worksheet($rows);

        return self::zip($parts);
    }

    private static function zip(array $parts): string
    {
        $files = '';
        $directory = '';
        $version = 20;
        $stored = 0;
        $dosDate = 33; // 1980-01-01, the earliest ZIP date.

        foreach ($parts as $name => $data) {
            $offset = strlen($files);
            $size = strlen($data);
            $crc = crc32($data);
            $nameLength = strlen($name);

            // Local file header followed by the filename and uncompressed XML.
            $files .= pack('VvvvvvVVVvv', 0x04034B50, $version, 0, $stored, 0, $dosDate,
                $crc, $size, $size, $nameLength, 0).$name.$data;

            // Central directory entry pointing to the local file header.
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, $version, $version, 0, $stored, 0, $dosDate,
                $crc, $size, $size, $nameLength, 0, 0, 0, 0, 0, $offset).$name;
        }

        $count = count($parts);

        return $files.$directory.pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($directory), strlen($files), 0);
    }

    private static function worksheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:B'.count($rows).'"/>'
            .'<cols><col min="1" max="1" width="32" customWidth="1"/><col min="2" max="2" width="18" customWidth="1"/></cols><sheetData>';

        foreach ($rows as $index => [$label, $value]) {
            $row = $index + 1;
            $cell = is_int($value) ? '<c r="B'.$row.'"><v>'.$value.'</v></c>' : self::textCell('B'.$row, $value);
            $xml .= '<row r="'.$row.'">'.self::textCell('A'.$row, $label).$cell.'</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function textCell(string $reference, string $value): string
    {
        return '<c r="'.$reference.'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8').'</t></is></c>';
    }
}
