<?php

namespace App\Services\Reports;

/**
 * One table of a report. Column types tell the renderers how to format the
 * raw values: `text`, `money` (BDT), `integer`, `percent` (0–100) or `date`.
 */
final readonly class ReportTable
{
    /**
     * @param  list<array{label: string, type: 'text'|'money'|'integer'|'percent'|'date', width: float}>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string|int|float|null>|null  $totals
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        public ?array $totals = null,
    ) {}

    /**
     * @return array{label: string, type: 'text'|'money'|'integer'|'percent'|'date', width: float}
     */
    public static function column(string $label, string $type = 'text', float $width = 1): array
    {
        return ['label' => $label, 'type' => $type, 'width' => $width];
    }
}
