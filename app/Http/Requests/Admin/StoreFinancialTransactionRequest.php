<?php

namespace App\Http\Requests\Admin;

use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Records a revenue or expense entry. Amounts are positive with at most two
 * decimals, the category must belong to the chosen type, and entries record
 * money that has already moved, so they cannot be dated in the future.
 */
class StoreFinancialTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', FinancialTransaction::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'category' => ['required', Rule::enum(TransactionCategory::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'project_id' => ['nullable', 'integer', Rule::exists(Project::class, 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['type', 'category'])) {
                    return;
                }

                $type = TransactionType::from($this->string('type')->toString());

                if (TransactionCategory::from($this->string('category')->toString())->type() !== $type) {
                    $validator->errors()->add('category', __('Choose a category listed under :type.', ['type' => $type->label()]));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => __('The amount must be greater than zero.'),
            'amount.decimal' => __('Enter the amount with at most two decimal places.'),
            'transaction_date.before_or_equal' => __('The date cannot be in the future.'),
            'project_id.exists' => __('Choose an existing project.'),
        ];
    }
}
