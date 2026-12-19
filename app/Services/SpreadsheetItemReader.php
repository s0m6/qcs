<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;

class SpreadsheetItemReader
{
    /**
     * Parse an uploaded .xlsx or .csv file starting from the first row.
     * Column A = item name, Column B = optional unit.
     *
     * @return array{
     *     valid_items: array<int, array{row: int, name: string, unit: ?string}>,
     *     valid_count: int,
     *     skipped_count: int
     * }
     */
    public function parse(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);

        $rawRows = match ($ext) {
            'xlsx' => $this->readXlsxRows($filePath),
            'csv', 'txt' => $this->readCsvRows($filePath),
            default => throw new RuntimeException('صيغة الملف غير مدعومة. يرجى رفع ملف Excel (.xlsx) أو CSV.'),
        };

        $validItems = [];
        $skippedCount = 0;

        foreach ($rawRows as $index => $cols) {
            $name = trim((string) ($cols[0] ?? ''));
            $unit = trim((string) ($cols[1] ?? ''));

            if ($name === '') {
                $skippedCount++;

                continue;
            }

            $validItems[] = [
                'row' => $index + 1,
                'name' => mb_substr($name, 0, 255),
                'unit' => $unit !== '' ? mb_substr($unit, 0, 50) : null,
            ];
        }

        return [
            'valid_items' => $validItems,
            'valid_count' => count($validItems),
            'skipped_count' => $skippedCount,
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function readCsvRows(string $filePath): array
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException('تعذر قراءة الملف المرفق.');
        }

        // Strip UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $delimiter = $this->detectCsvDelimiter($lines);
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parsed = str_getcsv($line, $delimiter);
            $rows[] = [
                (string) ($parsed[0] ?? ''),
                (string) ($parsed[1] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function detectCsvDelimiter(array $lines): string
    {
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $counts = [
                ',' => substr_count($line, ','),
                ';' => substr_count($line, ';'),
                "\t" => substr_count($line, "\t"),
            ];
            arsort($counts);
            $top = array_key_first($counts);

            return ($top !== null && $counts[$top] > 0) ? $top : ',';
        }

        return ',';
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    private function readXlsxRows(string $filePath): array
    {
        $binary = @file_get_contents($filePath);
        if ($binary === false || strlen($binary) < 22) {
            throw new RuntimeException('تعذر قراءة ملف الإكسل.');
        }

        $entries = $this->extractZipEntries($binary);
        if (empty($entries)) {
            throw new RuntimeException('ملف الإكسل غير صالح أو تالف.');
        }

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $sharedStrings = $this->parseSharedStrings($entries['xl/sharedStrings.xml']);
        }

        $sheetPath = $this->resolveFirstWorksheetPath($entries);
        if ($sheetPath === null || ! isset($entries[$sheetPath])) {
            throw new RuntimeException('لم يتم العثور على ورقة عمل داخل ملف الإكسل.');
        }

        return $this->parseWorksheetXml($entries[$sheetPath], $sharedStrings);
    }

    /**
     * Extract files from a ZIP archive using the Central Directory without requiring ext-zip.
     *
     * @return array<string, string>
     */
    private function extractZipEntries(string $binary): array
    {
        $eocdPos = strrpos($binary, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            return [];
        }

        $eocd = unpack('vtotalEntries/VcdSize/VcdOffset', substr($binary, $eocdPos + 10, 10));
        if (! is_array($eocd)) {
            return [];
        }

        $offset = $eocd['cdOffset'];
        $totalEntries = $eocd['totalEntries'];
        $entries = [];

        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($binary, $offset, 4) !== "\x50\x4b\x01\x02") {
                break;
            }

            $header = unpack(
                'vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
                substr($binary, $offset + 10, 36)
            );
            if (! is_array($header)) {
                break;
            }

            $name = substr($binary, $offset + 46, $header['nameLen']);
            $offset += 46 + $header['nameLen'] + $header['extraLen'] + $header['commentLen'];

            if (! $this->shouldExtractEntry($name)) {
                continue;
            }

            $localOffset = $header['localOffset'];
            if (substr($binary, $localOffset, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }

            $local = unpack('vnameLen/vextraLen', substr($binary, $localOffset + 26, 4));
            if (! is_array($local)) {
                continue;
            }

            $dataStart = $localOffset + 30 + $local['nameLen'] + $local['extraLen'];
            $compressed = substr($binary, $dataStart, $header['compSize']);

            if ($header['method'] === 0) {
                $entries[$name] = $compressed;
            } elseif ($header['method'] === 8) {
                $inflated = @gzinflate($compressed);
                if ($inflated !== false) {
                    $entries[$name] = $inflated;
                }
            }
        }

        return $entries;
    }

    private function shouldExtractEntry(string $name): bool
    {
        return $name === 'xl/sharedStrings.xml'
            || $name === 'xl/workbook.xml'
            || $name === 'xl/_rels/workbook.xml.rels'
            || str_starts_with($name, 'xl/worksheets/sheet');
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function resolveFirstWorksheetPath(array $entries): ?string
    {
        if (isset($entries['xl/workbook.xml'], $entries['xl/_rels/workbook.xml.rels'])) {
            $wb = @simplexml_load_string($entries['xl/workbook.xml']);
            $rels = @simplexml_load_string($entries['xl/_rels/workbook.xml.rels']);

            if ($wb instanceof SimpleXMLElement && $rels instanceof SimpleXMLElement) {
                $wb->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $sheets = $wb->xpath('//main:sheets/main:sheet');
                if (is_array($sheets) && isset($sheets[0])) {
                    $rAttrs = $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';

                    if ($rid !== '') {
                        foreach ($rels->Relationship as $rel) {
                            if ((string) $rel['Id'] === $rid) {
                                $target = ltrim((string) $rel['Target'], '/');
                                if (! str_starts_with($target, 'xl/')) {
                                    $target = 'xl/'.$target;
                                }

                                return $target;
                            }
                        }
                    }
                }
            }
        }

        if (isset($entries['xl/worksheets/sheet1.xml'])) {
            return 'xl/worksheets/sheet1.xml';
        }

        foreach (array_keys($entries) as $name) {
            if (str_starts_with($name, 'xl/worksheets/sheet')) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function parseSharedStrings(string $xmlString): array
    {
        $xml = @simplexml_load_string($xmlString);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                $strings[] = $text;
            }
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @return array<int, array{0: string, 1: string}>
     */
    private function parseWorksheetXml(string $xmlString, array $sharedStrings): array
    {
        $xml = @simplexml_load_string($xmlString);
        if (! $xml instanceof SimpleXMLElement || ! isset($xml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $colA = '';
            $colB = '';
            $fallbackIndex = 0;

            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/[0-9]+/', '', $ref) ?? '';
                $colIdx = $colLetters !== '' ? $this->columnLettersToIndex($colLetters) : $fallbackIndex;
                $fallbackIndex++;

                if ($colIdx > 1) {
                    continue;
                }

                $value = $this->extractCellValue($cell, $sharedStrings);
                if ($colIdx === 0) {
                    $colA = $value;
                } elseif ($colIdx === 1) {
                    $colB = $value;
                }
            }

            $rows[] = [$colA, $colB];
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ($cell->v ?? -1);

            return $sharedStrings[$idx] ?? '';
        }

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return (string) $cell->is->t;
            }
            $text = '';
            if (isset($cell->is->r)) {
                foreach ($cell->is->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
            }

            return $text;
        }

        return (string) ($cell->v ?? '');
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}
