<?php

namespace App\Services;

use Generator;
use RuntimeException;
use SimpleXMLElement;
use XMLReader;

/**
 * Pure-PHP streaming OOXML (.xlsx / .xlsm) reader using zlib + XMLReader.
 * Tidak bergantung pada ekstensi php_zip maupun PhpSpreadsheet sehingga
 * tetap hemat memori pada file Excel puluhan ribu baris di PHP 8.x.
 */
class FastXlsxReader
{
    public function hasSheet(string $filePath, string $sheetName): bool
    {
        if (! is_file($filePath)) {
            return false;
        }
        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            return false;
        }
        try {
            $entries = $this->readZipCentralDirectory($fh);
            if (! isset($entries['xl/workbook.xml'])) {
                return false;
            }
            $wbXml = $this->readEntryContents($fh, $entries['xl/workbook.xml']);
            $wb = @new SimpleXMLElement($wbXml);
            if ($wb === false || ! isset($wb->sheets->sheet)) {
                return false;
            }
            $wanted = strtolower(trim($sheetName));
            foreach ($wb->sheets->sheet as $sheetNode) {
                if (strtolower(trim((string) ($sheetNode['name'] ?? ''))) === $wanted) {
                    return true;
                }
            }
            return false;
        } finally {
            fclose($fh);
        }
    }

    /**
     * @param  string  $filePath  Path file .xlsx
     * @param  string  $sheetName  Nama worksheet yang dicari (mis. 'Ticket Detail')
     * @param  array<int, string>  $allowedColumns  Kolom yang dibaca (mis. ['B','C','E',...])
     * @return Generator<int, array<string, string>> Yield [rowNumber => [colLetter => value]]
     */
    public function iterateSheetRows(string $filePath, string $sheetName, array $allowedColumns): Generator
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("File Excel tidak ditemukan: {$filePath}");
        }

        $fh = fopen($filePath, 'rb');
        if ($fh === false) {
            throw new RuntimeException("Gagal membuka file Excel: {$filePath}");
        }

        $tempFiles = [];

        try {
            $entries = $this->readZipCentralDirectory($fh);
            $targetEntryPath = $this->resolveWorksheetEntryPath($fh, $entries, $sheetName);

            $sharedStrings = [];
            if (isset($entries['xl/sharedstrings.xml'])) {
                $ssTemp = $this->extractEntryToTempFile($fh, $entries['xl/sharedstrings.xml']);
                $tempFiles[] = $ssTemp;
                $sharedStrings = $this->loadSharedStrings($ssTemp);
            }

            $sheetTemp = $this->extractEntryToTempFile($fh, $entries[$targetEntryPath]);
            $tempFiles[] = $sheetTemp;

            $allowedLookup = array_flip($allowedColumns);

            $reader = new XMLReader();
            if (! $reader->open($sheetTemp, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
                throw new RuntimeException('Gagal membaca XML worksheet dari file Excel.');
            }

            try {
                $currentRowNum = 0;
                $currentRowCells = [];
                $inRow = false;

                $inCell = false;
                $cellCol = '';
                $cellType = '';
                $captureCurrentCell = false;
                $inV = false;
                $inIs = false;
                $inT = false;
                $inRPh = false;
                $vBuf = '';
                $isBuf = '';

                while ($reader->read()) {
                    $nodeType = $reader->nodeType;
                    $name = $reader->localName;

                    if ($nodeType === XMLReader::ELEMENT) {
                        if ($name === 'row') {
                            $rAttr = $reader->getAttribute('r');
                            $currentRowNum = $rAttr !== null ? (int) $rAttr : ($currentRowNum + 1);
                            $currentRowCells = [];
                            $inRow = ! $reader->isEmptyElement;
                        } elseif ($inRow && $name === 'c') {
                            $ref = $reader->getAttribute('r') ?? '';
                            $cellCol = preg_replace('/\d+$/', '', strtoupper($ref)) ?: '';
                            $cellType = $reader->getAttribute('t') ?? '';
                            $captureCurrentCell = isset($allowedLookup[$cellCol]);
                            $inCell = ! $reader->isEmptyElement;
                            $inV = false;
                            $inIs = false;
                            $inT = false;
                            $inRPh = false;
                            $vBuf = '';
                            $isBuf = '';

                            if ($reader->isEmptyElement && $captureCurrentCell) {
                                $currentRowCells[$cellCol] = '';
                                $captureCurrentCell = false;
                            }
                        } elseif ($inCell && $captureCurrentCell) {
                            if ($name === 'v') {
                                $inV = ! $reader->isEmptyElement;
                            } elseif ($name === 'is') {
                                $inIs = ! $reader->isEmptyElement;
                            } elseif ($name === 'rPh') {
                                $inRPh = ! $reader->isEmptyElement;
                            } elseif ($name === 't' && $inIs && ! $inRPh) {
                                $inT = ! $reader->isEmptyElement;
                            }
                        }
                    } elseif ($nodeType === XMLReader::TEXT || $nodeType === XMLReader::CDATA || $nodeType === XMLReader::SIGNIFICANT_WHITESPACE) {
                        if ($inCell && $captureCurrentCell) {
                            if ($inV) {
                                $vBuf .= $reader->value;
                            } elseif ($inT && ! $inRPh) {
                                $isBuf .= $reader->value;
                            }
                        }
                    } elseif ($nodeType === XMLReader::END_ELEMENT) {
                        if ($name === 't') {
                            $inT = false;
                        } elseif ($name === 'rPh') {
                            $inRPh = false;
                        } elseif ($name === 'is') {
                            $inIs = false;
                        } elseif ($name === 'v') {
                            $inV = false;
                        } elseif ($name === 'c' && $inCell) {
                            if ($captureCurrentCell) {
                                if ($cellType === 'inlineStr') {
                                    $currentRowCells[$cellCol] = $isBuf;
                                } elseif ($cellType === 's') {
                                    $idx = (int) trim($vBuf);
                                    $currentRowCells[$cellCol] = $sharedStrings[$idx] ?? '';
                                } else {
                                    $currentRowCells[$cellCol] = $vBuf;
                                }
                            }
                            $inCell = false;
                            $captureCurrentCell = false;
                        } elseif ($name === 'row' && $inRow) {
                            $inRow = false;
                            yield $currentRowNum => $currentRowCells;
                        }
                    }
                }
            } finally {
                $reader->close();
            }
        } finally {
            fclose($fh);
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    /**
     * @param  resource  $fh
     * @return array<string, array{path:string, method:int, compSize:int, uncompSize:int, localOffset:int}>
     */
    private function readZipCentralDirectory($fh): array
    {
        if (fseek($fh, 0, SEEK_END) !== 0) {
            throw new RuntimeException('Gagal membaca ukuran file Excel.');
        }
        $fileSize = ftell($fh);
        if ($fileSize === false || $fileSize < 22) {
            throw new RuntimeException('File bukan arsip XLSX yang valid.');
        }

        $tailLen = min(65557, $fileSize);
        fseek($fh, $fileSize - $tailLen, SEEK_SET);
        $tail = fread($fh, $tailLen);
        if ($tail === false) {
            throw new RuntimeException('Gagal membaca akhir arsip XLSX.');
        }

        $eocdPos = strrpos($tail, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('Signature arsip ZIP/XLSX tidak ditemukan.');
        }

        $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($tail, $eocdPos + 4, 18));
        if (! is_array($eocd)) {
            throw new RuntimeException('Header arsip ZIP/XLSX rusak.');
        }

        fseek($fh, (int) $eocd['cdOffset'], SEEK_SET);
        $cdData = $this->readExact($fh, (int) $eocd['cdSize']);

        $entries = [];
        $pos = 0;
        $cdLen = strlen($cdData);

        while ($pos + 46 <= $cdLen) {
            if (substr($cdData, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack(
                'vverMade/vverNeed/vflags/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset',
                substr($cdData, $pos + 4, 42)
            );
            if (! is_array($hdr)) {
                break;
            }
            $name = substr($cdData, $pos + 46, $hdr['nameLen']);
            $normalizedKey = ltrim(str_replace('\\', '/', strtolower($name)), '/');

            $entries[$normalizedKey] = [
                'path' => $name,
                'method' => (int) $hdr['method'],
                'compSize' => (int) $hdr['compSize'],
                'uncompSize' => (int) $hdr['uncompSize'],
                'localOffset' => (int) $hdr['localOffset'],
            ];

            $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];
        }

        return $entries;
    }

    /**
     * @param  resource  $fh
     */
    private function resolveWorksheetEntryPath($fh, array $entries, string $sheetName): string
    {
        if (! isset($entries['xl/workbook.xml'])) {
            throw new RuntimeException('File XLSX tidak memiliki xl/workbook.xml.');
        }

        $wbXml = $this->readEntryContents($fh, $entries['xl/workbook.xml']);
        $wb = @new SimpleXMLElement($wbXml);
        if ($wb === false) {
            throw new RuntimeException('Gagal mem-parsing xl/workbook.xml.');
        }

        $rels = [];
        if (isset($entries['xl/_rels/workbook.xml.rels'])) {
            $relsXml = $this->readEntryContents($fh, $entries['xl/_rels/workbook.xml.rels']);
            $relsDoc = @new SimpleXMLElement($relsXml);
            if ($relsDoc !== false) {
                foreach ($relsDoc->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim(str_replace('\\', '/', (string) ($rel['Target'] ?? '')), '/');
                    if ($target !== '' && ! str_starts_with(strtolower($target), 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $rels[$id] = strtolower($target);
                }
            }
        }

        $rNamespace = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $firstRid = null;
        $matchedRid = null;
        $wantedLower = strtolower(trim($sheetName));

        if (isset($wb->sheets->sheet)) {
            foreach ($wb->sheets->sheet as $sheetNode) {
                $name = trim((string) ($sheetNode['name'] ?? ''));
                $rAttrs = $sheetNode->attributes($rNamespace);
                $rid = (string) ($rAttrs['id'] ?? $sheetNode['id'] ?? '');
                if ($firstRid === null && $rid !== '') {
                    $firstRid = $rid;
                }
                if (strtolower($name) === $wantedLower) {
                    $matchedRid = $rid;
                    break;
                }
            }
        }

        $chosenRid = $matchedRid ?? $firstRid;
        if ($chosenRid !== null && isset($rels[$chosenRid]) && isset($entries[$rels[$chosenRid]])) {
            return $rels[$chosenRid];
        }

        if (isset($entries['xl/worksheets/sheet1.xml'])) {
            return 'xl/worksheets/sheet1.xml';
        }

        foreach (array_keys($entries) as $key) {
            if (str_starts_with($key, 'xl/worksheets/sheet') && str_ends_with($key, '.xml')) {
                return $key;
            }
        }

        throw new RuntimeException("Worksheet '{$sheetName}' tidak ditemukan di dalam file XLSX.");
    }

    /**
     * @param  resource  $fh
     */
    private function readEntryContents($fh, array $entry): string
    {
        $this->seekToEntryData($fh, $entry['localOffset']);
        $raw = $entry['compSize'] > 0 ? $this->readExact($fh, $entry['compSize']) : '';

        if ($entry['method'] === 0) {
            return $raw;
        }
        if ($entry['method'] === 8) {
            $decoded = @gzinflate($raw);
            if ($decoded === false) {
                throw new RuntimeException("Gagal mendekompresi entry XLSX: {$entry['path']}");
            }

            return $decoded;
        }

        throw new RuntimeException("Metode kompresi ZIP tidak didukung ({$entry['method']}) pada {$entry['path']}.");
    }

    /**
     * @param  resource  $fh
     */
    private function extractEntryToTempFile($fh, array $entry): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat file temporer untuk membaca Excel.');
        }

        $out = fopen($tmpPath, 'wb');
        if ($out === false) {
            throw new RuntimeException('Gagal membuka file temporer untuk menulis XML.');
        }

        try {
            $this->seekToEntryData($fh, $entry['localOffset']);
            $remaining = $entry['compSize'];

            if ($entry['method'] === 0) {
                while ($remaining > 0) {
                    $chunk = fread($fh, min(65536, $remaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    fwrite($out, $chunk);
                    $remaining -= strlen($chunk);
                }
            } elseif ($entry['method'] === 8) {
                $ctx = inflate_init(ZLIB_ENCODING_RAW);
                if ($ctx === false) {
                    throw new RuntimeException('Gagal inisialisasi zlib inflate.');
                }
                while ($remaining > 0) {
                    $chunk = fread($fh, min(65536, $remaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    $remaining -= strlen($chunk);
                    $inflated = inflate_add($ctx, $chunk, $remaining <= 0 ? ZLIB_FINISH : ZLIB_NO_FLUSH);
                    if ($inflated === false) {
                        throw new RuntimeException("Gagal mengekstrak stream XML dari {$entry['path']}.");
                    }
                    if ($inflated !== '') {
                        fwrite($out, $inflated);
                    }
                }
            } else {
                throw new RuntimeException("Metode kompresi ZIP tidak didukung ({$entry['method']}) pada {$entry['path']}.");
            }
        } finally {
            fclose($out);
        }

        return $tmpPath;
    }

    /**
     * @return array<int, string>
     */
    private function loadSharedStrings(string $xmlPath): array
    {
        $strings = [];
        $reader = new XMLReader();
        if (! $reader->open($xmlPath, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            return $strings;
        }

        try {
            $inSi = false;
            $inT = false;
            $inRPh = false;
            $buf = '';

            while ($reader->read()) {
                $type = $reader->nodeType;
                $name = $reader->localName;

                if ($type === XMLReader::ELEMENT) {
                    if ($name === 'si') {
                        $inSi = ! $reader->isEmptyElement;
                        $buf = '';
                        if ($reader->isEmptyElement) {
                            $strings[] = '';
                        }
                    } elseif ($inSi && $name === 'rPh') {
                        $inRPh = ! $reader->isEmptyElement;
                    } elseif ($inSi && ! $inRPh && $name === 't') {
                        $inT = ! $reader->isEmptyElement;
                    }
                } elseif ($type === XMLReader::TEXT || $type === XMLReader::CDATA || $type === XMLReader::SIGNIFICANT_WHITESPACE) {
                    if ($inSi && $inT && ! $inRPh) {
                        $buf .= $reader->value;
                    }
                } elseif ($type === XMLReader::END_ELEMENT) {
                    if ($name === 't') {
                        $inT = false;
                    } elseif ($name === 'rPh') {
                        $inRPh = false;
                    } elseif ($name === 'si' && $inSi) {
                        $strings[] = $buf;
                        $inSi = false;
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return $strings;
    }

    /**
     * @param  resource  $fh
     */
    private function seekToEntryData($fh, int $localOffset): void
    {
        fseek($fh, $localOffset, SEEK_SET);
        $localHeader = $this->readExact($fh, 30);
        if (substr($localHeader, 0, 4) !== "\x50\x4b\x03\x04") {
            throw new RuntimeException('Local file header ZIP rusak.');
        }
        $meta = unpack('vnameLen/vextraLen', substr($localHeader, 26, 4));
        if (! is_array($meta)) {
            throw new RuntimeException('Metadata local header ZIP rusak.');
        }
        $skip = (int) $meta['nameLen'] + (int) $meta['extraLen'];
        if ($skip > 0) {
            fseek($fh, $skip, SEEK_CUR);
        }
    }

    /**
     * @param  resource  $fh
     */
    private function readExact($fh, int $length): string
    {
        $buf = '';
        $remaining = $length;
        while ($remaining > 0) {
            $chunk = fread($fh, $remaining);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $buf .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $buf;
    }
}
