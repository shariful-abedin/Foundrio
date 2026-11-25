<?php

namespace App\Support\Export;

/**
 * A small PDF writer for tabular reports, so exports need no third-party
 * package. It lays out headings, paragraphs, key figures and tables (with
 * wrapped cells and repeated headers) on A4 pages, and numbers the pages.
 *
 * It uses the standard Helvetica fonts (no font files) with the Windows-1252
 * character set; characters outside it are shown as "?". An optional JPEG
 * logo is drawn on the first page.
 */
class PdfDocument
{
    private const MARGIN = 40.0;

    private const HEADER_SPACE = 34.0;

    private const FOOTER_SPACE = 30.0;

    private const INK = [0.114, 0.125, 0.145];

    private const MUTED = [0.36, 0.39, 0.44];

    private const ACCENT = [0.53, 0.40, 0.17];

    private const HEADER_FILL = [0.925, 0.933, 0.945];

    private const ZEBRA_FILL = [0.972, 0.976, 0.98];

    private const TILE_FILL = [0.957, 0.961, 0.969];

    private const RULE = [0.79, 0.80, 0.83];

    /**
     * Glyph widths (1/1000 em) of Helvetica and Helvetica-Bold for the
     * printable ASCII range, from the standard Adobe font metrics.
     */
    private const WIDTHS = [
        'F1' => [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584],
        'F2' => [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584],
    ];

    private float $width;

    private float $height;

    /**
     * @var list<string>
     */
    private array $pages = [];

    private float $y = 0;

    private ?array $logo = null;

    public function __construct(
        private string $title = 'Report',
        private string $footer = '',
        bool $landscape = true,
    ) {
        [$this->width, $this->height] = $landscape ? [841.89, 595.28] : [595.28, 841.89];
    }

    /**
     * Draw this JPEG at the top of the first page (RGB or greyscale only).
     */
    public function logo(?string $jpegPath): static
    {
        if ($jpegPath === null || ! is_file($jpegPath)) {
            return $this;
        }

        $info = @getimagesize($jpegPath);

        if ($info === false || $info[2] !== IMAGETYPE_JPEG || ! in_array($info['channels'] ?? 3, [1, 3], true)) {
            return $this;
        }

        $this->logo = [
            'data' => (string) file_get_contents($jpegPath),
            'width' => (int) $info[0],
            'height' => (int) $info[1],
            'colorSpace' => ($info['channels'] ?? 3) === 1 ? 'DeviceGray' : 'DeviceRGB',
        ];

        return $this;
    }

    public function heading(string $text, float $size = 20): static
    {
        $this->ensureSpace($size + 10);
        $this->y += $size;
        $this->text(self::MARGIN, $this->y, $this->fit($text, $this->contentWidth(), 'F2', $size), 'F2', $size, self::INK);
        $this->y += 8;

        return $this;
    }

    public function paragraph(string $text, float $size = 9.5, bool $muted = true): static
    {
        foreach ($this->wrap($text, $this->contentWidth(), 'F1', $size, 20) as $line) {
            $this->ensureSpace($size + 4);
            $this->y += $size + 3;
            $this->text(self::MARGIN, $this->y, $line, 'F1', $size, $muted ? self::MUTED : self::INK);
        }

        $this->y += 4;

        return $this;
    }

    public function sectionTitle(string $text): static
    {
        $this->ensureSpace(60);
        $this->y += 18;
        $this->text(self::MARGIN, $this->y, $this->fit($text, $this->contentWidth(), 'F2', 12), 'F2', 12, self::INK);
        $this->y += 6;
        $this->line(self::MARGIN, $this->y, $this->width - self::MARGIN, $this->y, self::ACCENT, 1);
        $this->y += 8;

        return $this;
    }

    /**
     * Key figures as a row of tiles.
     *
     * @param  list<array{label: string, value: string}>  $figures
     */
    public function figures(array $figures): static
    {
        if ($figures === []) {
            return $this;
        }

        $perRow = min(4, count($figures));
        $gap = 10.0;
        $tileWidth = ($this->contentWidth() - $gap * ($perRow - 1)) / $perRow;
        $tileHeight = 44.0;

        foreach (array_chunk($figures, $perRow) as $row) {
            $this->ensureSpace($tileHeight + $gap);

            foreach ($row as $index => $figure) {
                $x = self::MARGIN + $index * ($tileWidth + $gap);
                $this->rect($x, $this->y, $tileWidth, $tileHeight, self::TILE_FILL);
                $this->text($x + 10, $this->y + 15, $this->fit($figure['label'], $tileWidth - 20, 'F1', 8), 'F1', 8, self::MUTED);
                $this->text($x + 10, $this->y + 34, $this->fit($figure['value'], $tileWidth - 20, 'F2', 14), 'F2', 14, self::INK);
            }

            $this->y += $tileHeight + $gap;
        }

        return $this;
    }

    /**
     * A table whose header repeats on every page it spans. Cell text wraps
     * up to four lines.
     *
     * @param  list<array{label: string, width?: float, align?: 'left'|'right'}>  $columns  width is a relative weight
     * @param  list<list<string|null>>  $rows
     * @param  list<string|null>|null  $totals  a bold closing row
     */
    public function table(array $columns, array $rows, ?array $totals = null): static
    {
        $weights = array_map(fn (array $column): float => (float) ($column['width'] ?? 1), $columns);
        $unit = $this->contentWidth() / max(0.0001, array_sum($weights));
        $widths = array_map(fn (float $weight): float => $weight * $unit, $weights);

        $drawHeader = function () use ($columns, $widths): void {
            $height = 20.0;
            $this->rect(self::MARGIN, $this->y, $this->contentWidth(), $height, self::HEADER_FILL);
            $x = self::MARGIN;

            foreach ($columns as $index => $column) {
                $this->cell($x, $this->y + 13.5, $widths[$index], $column['label'], 'F2', 8, $column['align'] ?? 'left', self::INK);
                $x += $widths[$index];
            }

            $this->y += $height;
        };

        $this->ensureSpace(44);
        $drawHeader();

        if ($rows === []) {
            $this->y += 14;
            $this->text(self::MARGIN + 6, $this->y, 'No records.', 'F1', 8.5, self::MUTED);
            $this->y += 8;

            return $this;
        }

        $allRows = array_map(fn (array $row): array => ['cells' => $row, 'bold' => false], $rows);

        if ($totals !== null) {
            $allRows[] = ['cells' => $totals, 'bold' => true];
        }

        foreach ($allRows as $rowIndex => $row) {
            $font = $row['bold'] ? 'F2' : 'F1';
            $lines = [];

            foreach ($columns as $index => $column) {
                $lines[$index] = $this->wrap((string) ($row['cells'][$index] ?? ''), $widths[$index] - 10, $font, 8.5, 4);
            }

            $height = max(array_map('count', $lines)) * 11 + 7;

            if ($this->y + $height > $this->height - self::MARGIN - self::FOOTER_SPACE) {
                $this->addPage();
                $drawHeader();
            }

            if ($row['bold']) {
                $this->rect(self::MARGIN, $this->y, $this->contentWidth(), $height, self::HEADER_FILL);
            } elseif ($rowIndex % 2 === 1) {
                $this->rect(self::MARGIN, $this->y, $this->contentWidth(), $height, self::ZEBRA_FILL);
            }

            $x = self::MARGIN;

            foreach ($columns as $index => $column) {
                foreach ($lines[$index] as $lineIndex => $line) {
                    $this->cell($x, $this->y + 12 + $lineIndex * 11, $widths[$index], $line, $font, 8.5, $column['align'] ?? 'left', self::INK, false);
                }

                $x += $widths[$index];
            }

            $this->y += $height;
            $this->line(self::MARGIN, $this->y, $this->width - self::MARGIN, $this->y, self::RULE, 0.4);
        }

        $this->y += 6;

        return $this;
    }

    /**
     * The finished document.
     */
    public function output(): string
    {
        if ($this->pages === []) {
            $this->addPage();
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = sprintf('<< /Title %s /Producer (Foundrio) /CreationDate (D:%s) >>', $this->literal($this->title), gmdate('YmdHis').'Z');

        $next = 6;
        $resources = '/Font << /F1 3 0 R /F2 4 0 R >>';

        if ($this->logo !== null) {
            $objects[$next] = $this->stream(
                sprintf('/Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent 8 /Filter /DCTDecode', $this->logo['width'], $this->logo['height'], $this->logo['colorSpace']),
                $this->logo['data'],
            );
            $resources .= " /XObject << /Im1 {$next} 0 R >>";
            $next++;
        }

        $kids = [];
        $total = count($this->pages);

        foreach ($this->pages as $index => $content) {
            $content .= $this->footerContent($index + 1, $total);
            $compressed = (string) gzcompress($content, 6);

            $pageObject = $next++;
            $contentObject = $next++;

            $objects[$pageObject] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << %s >> /Contents %d 0 R >>',
                $this->number($this->width), $this->number($this->height), $resources, $contentObject,
            );
            $objects[$contentObject] = $this->stream('/Filter /FlateDecode', $compressed);
            $kids[] = "{$pageObject} 0 R";
        }

        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $kids), $total);
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";

        for ($number = 1; $number < $size; $number++) {
            $pdf .= isset($offsets[$number]) ? sprintf("%010d 00000 n \n", $offsets[$number]) : "0000000000 65535 f \n";
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /**
     * Width of the text in points, in the given font and size.
     */
    public function measure(string $text, string $font, float $size): float
    {
        $units = 0;

        foreach (str_split($this->encode($text)) as $character) {
            $code = ord($character);
            $units += match (true) {
                $code >= 32 && $code <= 126 => self::WIDTHS[$font][$code - 32],
                in_array($code, [0x85, 0x89, 0x97], true) => 1000,
                in_array($code, [0x91, 0x92, 0x82], true) => $font === 'F2' ? 278 : 222,
                in_array($code, [0x93, 0x94, 0x84], true) => $font === 'F2' ? 500 : 333,
                $code === 0x95 => 350,
                $code === 0xA0 => 278,
                default => 611,
            };
        }

        return $units * $size / 1000;
    }

    private function addPage(): void
    {
        $this->pages[] = '';
        $this->y = self::MARGIN;

        $isFirst = count($this->pages) === 1;

        if ($isFirst && $this->logo !== null) {
            $height = 30.0;
            $width = $height * $this->logo['width'] / max(1, $this->logo['height']);
            $this->append(sprintf("q %s 0 0 %s %s %s cm /Im1 Do Q\n",
                $this->number($width), $this->number($height), $this->number(self::MARGIN), $this->number($this->height - self::MARGIN - $height)));
            $this->y += $height + 12;

            return;
        }

        // Running header on every page.
        $this->text(self::MARGIN, $this->y + 8, $this->fit($this->title, $this->contentWidth() * 0.7, 'F2', 8.5), 'F2', 8.5, self::MUTED);
        $this->line(self::MARGIN, $this->y + 16, $this->width - self::MARGIN, $this->y + 16, self::RULE, 0.5);
        $this->y += self::HEADER_SPACE - 6;
    }

    private function ensureSpace(float $height): void
    {
        if ($this->pages === [] || $this->y + $height > $this->height - self::MARGIN - self::FOOTER_SPACE) {
            $this->addPage();
        }
    }

    private function footerContent(int $page, int $total): string
    {
        $y = $this->height - self::MARGIN + 6;
        $label = "Page {$page} of {$total}";
        $saved = $this->pages;
        $this->pages = [''];

        $this->line(self::MARGIN, $y - 14, $this->width - self::MARGIN, $y - 14, self::RULE, 0.5);
        $this->text(self::MARGIN, $y, $this->fit($this->footer, $this->contentWidth() * 0.75, 'F1', 7.5), 'F1', 7.5, self::MUTED);
        $this->text($this->width - self::MARGIN - $this->measure($label, 'F1', 7.5), $y, $label, 'F1', 7.5, self::MUTED);

        $content = $this->pages[0];
        $this->pages = $saved;

        return $content;
    }

    private function cell(float $x, float $baseline, float $width, string $text, string $font, float $size, string $align, array $color, bool $fit = true): void
    {
        $padding = 5.0;
        $text = $fit ? $this->fit($text, $width - 2 * $padding, $font, $size) : $text;
        $left = $align === 'right' ? $x + $width - $padding - $this->measure($text, $font, $size) : $x + $padding;

        $this->text($left, $baseline, $text, $font, $size, $color);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $color
     */
    private function text(float $x, float $top, string $text, string $font, float $size, array $color): void
    {
        if ($text === '') {
            return;
        }

        $this->append(sprintf("BT %s rg /%s %s Tf %s %s Td %s Tj ET\n",
            $this->color($color), $font, $this->number($size), $this->number($x), $this->number($this->height - $top), $this->literal($text)));
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $color
     */
    private function rect(float $x, float $top, float $width, float $height, array $color): void
    {
        $this->append(sprintf("%s rg %s %s %s %s re f\n",
            $this->color($color), $this->number($x), $this->number($this->height - $top - $height), $this->number($width), $this->number($height)));
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $color
     */
    private function line(float $x1, float $top1, float $x2, float $top2, array $color, float $thickness): void
    {
        $this->append(sprintf("%s RG %s w %s %s m %s %s l S\n",
            $this->color($color), $this->number($thickness), $this->number($x1), $this->number($this->height - $top1), $this->number($x2), $this->number($this->height - $top2)));
    }

    /**
     * Shorten the text with an ellipsis until it fits the width.
     */
    private function fit(string $text, float $width, string $font, float $size): string
    {
        $text = $this->clean($text);

        if ($this->measure($text, $font, $size) <= $width) {
            return $text;
        }

        while ($text !== '' && $this->measure($text.'...', $font, $size) > $width) {
            $text = mb_substr($text, 0, -1);
        }

        return rtrim($text).'...';
    }

    /**
     * Break the text into lines that fit the width; the last allowed line
     * ends with an ellipsis when text remains.
     *
     * @return list<string>
     */
    private function wrap(string $text, float $width, string $font, float $size, int $maxLines): array
    {
        $words = preg_split('/\s+/u', $this->clean($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";

            if ($this->measure($candidate, $font, $size) <= $width) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }

            // A single word wider than the column is cut.
            $current = $this->measure($word, $font, $size) <= $width ? $word : $this->fit($word, $width, $font, $size);
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if ($lines === []) {
            return [''];
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = $this->fit($lines[$maxLines - 1].' …', $width, $font, $size);
        }

        return $lines;
    }

    private function clean(string $text): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text));
    }

    /**
     * UTF-8 to Windows-1252 (the WinAnsi encoding of the standard fonts).
     */
    private function encode(string $text): string
    {
        $encoded = @mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return is_string($encoded) ? $encoded : '';
    }

    private function literal(string $text): string
    {
        return '('.str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $this->encode($text)).')';
    }

    private function stream(string $dictionary, string $data): string
    {
        return sprintf("<< %s /Length %d >>\nstream\n%s\nendstream", $dictionary, strlen($data), $data);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $color
     */
    private function color(array $color): string
    {
        return implode(' ', array_map(fn (float $channel): string => $this->number($channel), $color));
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(sprintf('%.3F', $value), '0'), '.') ?: '0';
    }

    private function contentWidth(): float
    {
        return $this->width - 2 * self::MARGIN;
    }

    private function append(string $operators): void
    {
        $this->pages[array_key_last($this->pages)] .= $operators;
    }
}
