<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\ExportFormat;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * A report export: the file format and, for period reports, the dates.
 */
class ExportReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('export-reports') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', Rule::enum(ExportFormat::class)],
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function exportFormat(): ExportFormat
    {
        return ExportFormat::from((string) $this->validated('format'));
    }

    public function fromDate(): ?Carbon
    {
        $from = $this->validated('from');

        return $from === null ? null : Carbon::parse($from);
    }

    public function toDate(): ?Carbon
    {
        $to = $this->validated('to');

        return $to === null ? null : Carbon::parse($to);
    }
}
