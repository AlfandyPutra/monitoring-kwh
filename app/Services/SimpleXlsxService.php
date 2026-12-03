<?php

namespace App\Services;

class SimpleXlsxService
{
    /**
     * Buat file .xlsx asli (OOXML + PKZIP via gzdeflate) tanpa membutuhkan ZipArchive.
     *
     * @param  array<int, array<int, array{value: string|int|float, type?: 'string'|'number'|'formula', style?: int}>>  $rows
     * @param  array<int, float>  $colWidths
     */
    public function build(string $sheetName, array $rows, array $colWidths = [], int $freezeRow = 4, array $merges = []): string
    {
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $safeSheetName = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $safeSheetName . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $styles = $this->buildStylesXml();
        $sheet1 = $this->buildSheetXml($rows, $colWidths, $freezeRow, $merges);

        return $this->packZip([
            '[Content_Types].xml'        => $contentTypes,
            '_rels/.rels'                => $rels,
            'xl/_rels/workbook.xml.rels' => $workbookRels,
            'xl/workbook.xml'            => $workbook,
            'xl/styles.xml'              => $styles,
            'xl/worksheets/sheet1.xml'   => $sheet1,
        ]);
    }

    /**
     * Style index mapping:
     * 0 = Default text
     * 1 = Title bold 14pt
     * 2 = Subtitle italic/gray 10pt
     * 3 = Table Header (Dark #18181B fill, Yellow #FACC15 bold text, centered/bordered)
     * 4 = Data Text Left (bordered)
     * 5 = Data Number 2 decimals (#,##0.00, bordered)
     * 6 = Data Number 1 decimal (#,##0.0, bordered)
     * 7 = Data Integer (#,##0, bordered)
     * 8 = Data Currency ("Rp "#,##0, bordered)
     * 9 = Total Row Text (Yellow #FEF08A fill, bold, bordered)
     * 10 = Total Row Number 2 decimals (Yellow #FEF08A fill, bold, #,##0.00, bordered)
     * 11 = Total Row Currency (Yellow #FEF08A fill, bold, "Rp "#,##0, bordered)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="4">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.0"/>'
            . '<numFmt numFmtId="166" formatCode="#,##0"/>'
            . '<numFmt numFmtId="167" formatCode="&quot;Rp &quot;#,##0"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF18181B"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/><color rgb="FF18181B"/></font>'
            . '<font><sz val="10"/><name val="Calibri"/><color rgb="FF52525B"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFACC15"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF18181B"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF18181B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF08A"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD4D4D8"/></left>'
            . '<right style="thin"><color rgb="FFD4D4D8"/></right>'
            . '<top style="thin"><color rgb="FFD4D4D8"/></top>'
            . '<bottom style="thin"><color rgb="FFD4D4D8"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="167" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="167" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildSheetXml(array $rows, array $colWidths, int $freezeRow, array $merges): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($freezeRow > 0) {
            $topLeft = 'A' . ($freezeRow + 1);
            $xml .= '<sheetViews><sheetView workbookViewId="0">'
                . '<pane ySplit="' . $freezeRow . '" topLeftCell="' . $topLeft . '" activePane="bottomLeft" state="frozen"/>'
                . '</sheetView></sheetViews>';
        }

        if (count($colWidths) > 0) {
            $xml .= '<cols>';
            foreach ($colWidths as $idx => $width) {
                $colNum = $idx + 1;
                $xml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($rows as $rIdx => $cells) {
            $rowNum = $rIdx + 1;
            $heightAttr = $rowNum === 4 ? ' ht="28" customHeight="1"' : ($rowNum === 1 ? ' ht="24" customHeight="1"' : ' ht="20" customHeight="1"');
            $xml .= '<row r="' . $rowNum . '"' . $heightAttr . '>';
            foreach ($cells as $cIdx => $cell) {
                $ref = self::colLetter($cIdx) . $rowNum;
                $style = (int) ($cell['style'] ?? 0);
                $type = $cell['type'] ?? 'string';
                $val = $cell['value'] ?? '';

                if ($type === 'formula') {
                    $xml .= '<c r="' . $ref . '" s="' . $style . '"><f>' . htmlspecialchars((string) $val, ENT_XML1, 'UTF-8') . '</f></c>';
                } elseif ($type === 'number' && $val !== '' && $val !== null) {
                    $xml .= '<c r="' . $ref . '" s="' . $style . '"><v>' . (float) $val . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';

        if (count($merges) > 0) {
            $xml .= '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $xml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        $xml .= '</worksheet>';

        return $xml;
    }

    public static function colLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    /**
     * Kemas file-file XML menjadi arsip ZIP standar (PKZIP) menggunakan gzdeflate().
     *
     * @param  array<string, string>  $files
     */
    private function packZip(array $files): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $uncompressedLen = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            $compressedLen = strlen($compressed);

            // Local file header
            $localHeader = "\x50\x4b\x03\x04"
                . pack('v', 20)
                . pack('v', 0)
                . pack('v', 8) // deflate
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', $crc)
                . pack('V', $compressedLen)
                . pack('V', $uncompressedLen)
                . pack('v', $nameLen)
                . pack('v', 0)
                . $name;

            $data .= $localHeader . $compressed;

            // Central directory header
            $centralDir .= "\x50\x4b\x01\x02"
                . pack('v', 20)
                . pack('v', 20)
                . pack('v', 0)
                . pack('v', 8)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', $crc)
                . pack('V', $compressedLen)
                . pack('V', $uncompressedLen)
                . pack('v', $nameLen)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', 0)
                . pack('V', $offset)
                . $name;

            $offset += strlen($localHeader) + $compressedLen;
            $count++;
        }

        $eocd = "\x50\x4b\x05\x06"
            . pack('v', 0)
            . pack('v', 0)
            . pack('v', $count)
            . pack('v', $count)
            . pack('V', strlen($centralDir))
            . pack('V', $offset)
            . pack('v', 0);

        return $data . $centralDir . $eocd;
    }
}
