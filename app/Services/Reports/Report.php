<?php

namespace App\Services\Reports;

use App\Enums\ReportType;
use Illuminate\Support\Carbon;

/**
 * A generated report, independent of its output format: key figures and
 * tables of raw values. ReportBuilder fills it; the PDF and Excel renderers
 * format it.
 */
final readonly class Report
{
    /**
     * @param  list<array{label: string, value: string}>  $figures
     * @param  list<ReportTable>  $tables
     */
    public function __construct(
        public ReportType $type,
        public string $title,
        public string $period,
        public Carbon $generatedAt,
        public array $figures,
        public array $tables,
        public ?string $note = null,
    ) {}

    /**
     * File name for a download, e.g. "foundrio-financial-summary-2026-11-24.pdf".
     */
    public function fileName(string $extension): string
    {
        return 'foundrio-'.str($this->type->label())->slug().'-'.$this->generatedAt->format('Y-m-d').'.'.$extension;
    }
}
