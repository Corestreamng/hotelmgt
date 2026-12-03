<?php

namespace App\Domain\Billing\Services;

use RuntimeException;
use ZipArchive;

/**
 * Generates minimal standards-compliant OOXML (.xlsx) multi-sheet Excel workbooks.
 */
class XlsxBuilder
{
    /**
     * @param  array<string, array<int, array<int, string|int|float|null>>>  $sheets
     */
    public function build(array $sheets): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate temp file for Excel export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to create Excel archive.');
        }

        $sheetNames = array_keys($sheets);
        $contentTypeOverrides = '';
        $workbookSheets = '';
        $workbookRels = '';

        foreach ($sheetNames as $index => $title) {
            $num = $index + 1;
            $safeTitle = htmlspecialchars(substr($title, 0, 31), ENT_XML1);
            $contentTypeOverrides .= "<Override PartName=\"/xl/worksheets/sheet{$num}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $workbookSheets .= "<sheet name=\"{$safeTitle}\" sheetId=\"{$num}\" r:id=\"rId{$num}\"/>";
            $workbookRels .= "<Relationship Id=\"rId{$num}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$num}.xml\"/>";

            $zip->addFromString("xl/worksheets/sheet{$num}.xml", $this->renderSheetXml($sheets[$title]));
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$contentTypeOverrides
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            ."<sheets>{$workbookSheets}</sheets>"
            .'</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$workbookRels
            .'</Relationships>');

        $zip->close();
        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    private function renderSheetXml(array $rows): string
    {
        $xmlRows = '';
        foreach ($rows as $rowIdx => $cells) {
            $r = $rowIdx + 1;
            $xmlCells = '';
            foreach (array_values($cells) as $colIdx => $value) {
                $colRef = $this->colLetter($colIdx).$r;
                if (is_int($value) || is_float($value)) {
                    $xmlCells .= "<c r=\"{$colRef}\"><v>{$value}</v></c>";
                } else {
                    $escaped = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xmlCells .= "<c r=\"{$colRef}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
                }
            }
            $xmlRows .= "<row r=\"{$r}\">{$xmlCells}</row>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            ."<sheetData>{$xmlRows}</sheetData>"
            .'</worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $i = $index + 1;
        while ($i > 0) {
            $mod = ($i - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $i = (int) (($i - $mod) / 26);
        }

        return $letter;
    }
}
