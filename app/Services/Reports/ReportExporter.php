<?php

namespace App\Services\Reports;

use App\Enums\ExportFormat;
use App\Services\SuperAdmin\CompanyLogo;
use App\Services\SystemSettings;
use App\Support\Export\PdfDocument;
use App\Support\Export\XlsxWriter;
use Illuminate\Support\Number;

/**
 * Renders a Report as a PDF or an Excel workbook, branded with the company
 * details from System Settings.
 */
class ReportExporter
{
    public function __construct(private SystemSettings $settings, private CompanyLogo $logo) {}

    public function render(Report $report, ExportFormat $format, string $generatedBy): string
    {
        return match ($format) {
            ExportFormat::Pdf => $this->pdf($report, $generatedBy),
            ExportFormat::Xlsx => $this->xlsx($report, $generatedBy),
        };
    }

    private function pdf(Report $report, string $generatedBy): string
    {
        $company = $this->settings->companyName();
        $pdf = new PdfDocument(
            title: "{$company} — {$report->title}",
            footer: "{$company} · {$report->title} · Generated {$report->generatedAt->format('j M Y, H:i')} by {$generatedBy} · Confidential",
        );

        $pdf->logo($this->logo->jpegPath())
            ->paragraph($company, 9, true)
            ->heading($report->title)
            ->paragraph($report->period, 10, false)
            ->paragraph("Generated {$report->generatedAt->format('j M Y, H:i')} by {$generatedBy}.")
            ->figures($report->figures);

        if ($report->note !== null) {
            $pdf->paragraph($report->note);
        }

        foreach ($report->tables as $table) {
            $pdf->sectionTitle($table->title)->table(
                array_map(fn (array $column): array => [
                    'label' => $column['label'],
                    'width' => $column['width'],
                    'align' => in_array($column['type'], ['money', 'integer', 'percent'], true) ? 'right' : 'left',
                ], $table->columns),
                array_map(fn (array $row): array => $this->formatRow($row, $table->columns), $table->rows),
                $table->totals === null ? null : $this->formatRow($table->totals, $table->columns),
            );
        }

        return $pdf->output();
    }

    private function xlsx(Report $report, string $generatedBy): string
    {
        $company = $this->settings->companyName();
        $workbook = new XlsxWriter($report->title, $company);

        $summary = [
            [['value' => $report->title, 'style' => XlsxWriter::STYLE_TITLE]],
            [['value' => $company, 'style' => XlsxWriter::STYLE_MUTED]],
            [['value' => $report->period, 'style' => XlsxWriter::STYLE_MUTED]],
            [['value' => "Generated {$report->generatedAt->format('j M Y, H:i')} by {$generatedBy}", 'style' => XlsxWriter::STYLE_MUTED]],
            [],
            [['value' => 'Figure', 'style' => XlsxWriter::STYLE_HEADER], ['value' => 'Value', 'style' => XlsxWriter::STYLE_HEADER]],
        ];

        foreach ($report->figures as $figure) {
            $summary[] = [$figure['label'], $figure['value']];
        }

        if ($report->note !== null) {
            $summary[] = [];
            $summary[] = [['value' => $report->note, 'style' => XlsxWriter::STYLE_MUTED]];
        }

        $workbook->addSheet('Summary', $summary, [34, 30]);

        foreach ($report->tables as $table) {
            $rows = [array_map(fn (array $column): array => ['value' => $column['label'], 'style' => XlsxWriter::STYLE_HEADER], $table->columns)];

            foreach ($table->rows as $row) {
                $rows[] = $this->spreadsheetRow($row, $table->columns);
            }

            if ($table->totals !== null) {
                $rows[] = $this->spreadsheetRow($table->totals, $table->columns);
            }

            $widths = array_map(fn (array $column): float => max(10, $column['width'] * 14), $table->columns);
            $workbook->addSheet($table->title, $rows, $widths, freezeRows: 1);
        }

        return $workbook->toString();
    }

    /**
     * @param  list<string|int|float|null>  $row
     * @param  list<array{label: string, type: string, width: float}>  $columns
     * @return list<string|null>
     */
    private function formatRow(array $row, array $columns): array
    {
        return array_map(function (array $column, string|int|float|null $value): ?string {
            if ($value === null || $value === '') {
                return '—';
            }

            return match ($column['type']) {
                'money' => is_numeric($value) ? Number::format((float) $value, 2) : (string) $value,
                'integer' => is_numeric($value) ? Number::format((int) $value) : (string) $value,
                'percent' => is_numeric($value) ? $value.'%' : (string) $value,
                default => (string) $value,
            };
        }, $columns, array_pad($row, count($columns), null));
    }

    /**
     * @param  list<string|int|float|null>  $row
     * @param  list<array{label: string, type: string, width: float}>  $columns
     * @return list<string|int|float|null|array{value: string|int|float|null, style: int}>
     */
    private function spreadsheetRow(array $row, array $columns): array
    {
        return array_map(function (array $column, string|int|float|null $value): string|int|float|null|array {
            if ($value === null || ! is_numeric($value) || $column['type'] === 'text' || $column['type'] === 'date') {
                return $value === null ? null : (string) $value;
            }

            return match ($column['type']) {
                'money' => ['value' => round((float) $value, 2), 'style' => XlsxWriter::STYLE_MONEY],
                'integer' => ['value' => (int) $value, 'style' => XlsxWriter::STYLE_INTEGER],
                'percent' => ['value' => round((float) $value / 100, 4), 'style' => XlsxWriter::STYLE_PERCENT],
                default => $value,
            };
        }, $columns, array_pad($row, count($columns), null));
    }
}
