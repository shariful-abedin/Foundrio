<?php

namespace App\Support\Export;

use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * A small writer for Excel workbooks (Office Open XML, .xlsx) built on PHP's
 * zip extension, so exports need no third-party package.
 *
 * Text is always written as an inline string, never as a formula, so a value
 * such as "=HYPERLINK(...)" typed into the application can never execute
 * when the file is opened (no spreadsheet formula injection).
 */
class XlsxWriter
{
    public const STYLE_DEFAULT = 0;

    public const STYLE_HEADER = 1;

    public const STYLE_MONEY = 2;

    public const STYLE_INTEGER = 3;

    public const STYLE_PERCENT = 4;

    public const STYLE_TITLE = 5;

    public const STYLE_MUTED = 6;

    /**
     * @var list<array{name: string, rows: list<list<array{value: string|int|float|null, style: int}>>, widths: list<float>, freeze: int}>
     */
    private array $sheets = [];

    public function __construct(private string $title = 'Report', private string $author = 'Foundrio') {}

    /**
     * Add a worksheet. Each cell is a value (string, number or null) or an
     * array with `value` and a STYLE_* `style`.
     *
     * @param  list<list<string|int|float|null|array{value: string|int|float|null, style?: int}>>  $rows
     * @param  list<float>  $widths  column widths in characters
     * @param  int  $freezeRows  rows to keep visible while scrolling
     */
    public function addSheet(string $name, array $rows, array $widths = [], int $freezeRows = 0): static
    {
        $name = $this->sheetName($name);

        $this->sheets[] = [
            'name' => $name,
            'rows' => array_map(fn (array $row): array => array_map(fn (mixed $cell): array => is_array($cell)
                ? ['value' => $cell['value'] ?? null, 'style' => $cell['style'] ?? self::STYLE_DEFAULT]
                : ['value' => $cell, 'style' => self::STYLE_DEFAULT], array_values($row)), array_values($rows)),
            'widths' => $widths,
            'freeze' => $freezeRows,
        ];

        return $this;
    }

    /**
     * The workbook as a binary string.
     */
    public function toString(): string
    {
        if ($this->sheets === []) {
            throw new InvalidArgumentException('A workbook needs at least one sheet.');
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        if ($path === false) {
            throw new RuntimeException('Could not create a temporary file for the workbook.');
        }

        try {
            $zip = new ZipArchive;

            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create the workbook archive.');
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypes());
            $zip->addFromString('_rels/.rels', $this->rootRelationships());
            $zip->addFromString('docProps/core.xml', $this->coreProperties());
            $zip->addFromString('docProps/app.xml', $this->appProperties());
            $zip->addFromString('xl/workbook.xml', $this->workbook());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
            $zip->addFromString('xl/styles.xml', $this->styles());

            foreach ($this->sheets as $index => $sheet) {
                $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $this->worksheet($sheet));
            }

            $zip->close();

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /**
     * Column letters for a zero-based index: 0 → A, 26 → AA.
     */
    public static function column(int $index): string
    {
        $letters = '';

        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letters = chr(65 + (($index - 1) % 26)).$letters;
        }

        return $letters;
    }

    /**
     * @param  array{name: string, rows: list<list<array{value: string|int|float|null, style: int}>>, widths: list<float>, freeze: int}  $sheet
     */
    private function worksheet(array $sheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';

        if ($sheet['freeze'] > 0) {
            $top = 'A'.($sheet['freeze'] + 1);
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$sheet['freeze'].'" topLeftCell="'.$top.'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        }

        if ($sheet['widths'] !== []) {
            $xml .= '<cols>';

            foreach ($sheet['widths'] as $index => $width) {
                $xml .= sprintf('<col min="%1$d" max="%1$d" width="%2$s" customWidth="1"/>', $index + 1, number_format(max(4, min(80, $width)), 1, '.', ''));
            }

            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';

        foreach ($sheet['rows'] as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $xml .= '<row r="'.$rowNumber.'">';

            foreach ($row as $columnIndex => $cell) {
                $reference = self::column($columnIndex).$rowNumber;
                $value = $cell['value'];
                $style = $cell['style'] === self::STYLE_DEFAULT ? '' : ' s="'.$cell['style'].'"';

                if ($value === null || $value === '') {
                    if ($style !== '') {
                        $xml .= '<c r="'.$reference.'"'.$style.'/>';
                    }

                    continue;
                }

                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$reference.'"'.$style.'><v>'.$this->number($value).'</v></c>';

                    continue;
                }

                $xml .= '<c r="'.$reference.'"'.$style.' t="inlineStr"><is><t xml:space="preserve">'.$this->escape((string) $value).'</t></is></c>';
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData><pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/></worksheet>';
    }

    private function styles(): string
    {
        // Built-in number formats: 3 = #,##0, 4 = #,##0.00, 9 = 0%.
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="11"/><color rgb="FF1D2025"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1D2025"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="16"/><color rgb="FF1D2025"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><sz val="10"/><color rgb="FF5C6370"/><name val="Calibri"/><family val="2"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF0F3"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left/><right/><top/><bottom style="thin"><color rgb="FFC9CDD4"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="9" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function workbook(): string
    {
        $sheets = '';

        foreach ($this->sheets as $index => $sheet) {
            $sheets .= '<sheet name="'.$this->escape($sheet['name']).'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView/></bookViews><sheets>'.$sheets.'</sheets></workbook>';
    }

    private function workbookRelationships(): string
    {
        $relationships = '';

        foreach ($this->sheets as $index => $sheet) {
            $relationships .= '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($index + 1).'.xml"/>';
        }

        $styles = count($this->sheets) + 1;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relationships
            .'<Relationship Id="rId'.$styles.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function contentTypes(): string
    {
        $sheets = '';

        foreach ($this->sheets as $index => $sheet) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .$sheets
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    private function coreProperties(): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$this->escape($this->title).'</dc:title>'
            .'<dc:creator>'.$this->escape($this->author).'</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function appProperties(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"><Application>Foundrio</Application></Properties>';
    }

    /**
     * Excel sheet names: at most 31 characters, none of : \ / ? * [ ], and
     * unique within the workbook.
     */
    private function sheetName(string $name): string
    {
        $name = trim((string) preg_replace('/[:\\\\\/?*\[\]]/', ' ', $name)) ?: 'Sheet';
        $name = mb_substr($name, 0, 31);
        $existing = array_column($this->sheets, 'name');
        $candidate = $name;

        for ($suffix = 2; in_array($candidate, $existing, true); $suffix++) {
            $candidate = mb_substr($name, 0, 28).' '.$suffix;
        }

        return $candidate;
    }

    private function number(int|float $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        return is_finite($value) ? rtrim(rtrim(sprintf('%.6F', $value), '0'), '.') : '0';
    }

    /**
     * XML-escape text and drop characters XML 1.0 does not allow.
     */
    private function escape(string $text): string
    {
        $text = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text);

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
