<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Ledger categories. Each one belongs to exactly one transaction type, so a
 * revenue record can never be filed under an expense category.
 */
enum TransactionCategory: string
{
    use HasOptions;

    case ProjectPayment = 'project_payment';
    case DesignFee = 'design_fee';
    case ConsultancyFee = 'consultancy_fee';
    case OtherIncome = 'other_income';

    case Salaries = 'salaries';
    case Materials = 'materials';
    case Equipment = 'equipment';
    case Subcontractors = 'subcontractors';
    case RentAndUtilities = 'rent_and_utilities';
    case Software = 'software';
    case Marketing = 'marketing';
    case Travel = 'travel';
    case Taxes = 'taxes';
    case OtherExpense = 'other_expense';

    public function label(): string
    {
        return match ($this) {
            self::ProjectPayment => 'Project payment',
            self::DesignFee => 'Design fee',
            self::ConsultancyFee => 'Consultancy fee',
            self::OtherIncome => 'Other income',
            self::Salaries => 'Salaries',
            self::Materials => 'Construction materials',
            self::Equipment => 'Equipment',
            self::Subcontractors => 'Subcontractors',
            self::RentAndUtilities => 'Rent & utilities',
            self::Software => 'Software & licences',
            self::Marketing => 'Marketing',
            self::Travel => 'Travel',
            self::Taxes => 'Taxes & fees',
            self::OtherExpense => 'Other expense',
        };
    }

    public function type(): TransactionType
    {
        return match ($this) {
            self::ProjectPayment, self::DesignFee, self::ConsultancyFee, self::OtherIncome => TransactionType::Revenue,
            default => TransactionType::Expense,
        };
    }

    /**
     * Categories grouped by type label, for an `<optgroup>` select.
     *
     * @return array<string, array<string, string>> type label => [value => label]
     */
    public static function groupedOptions(): array
    {
        return collect(self::cases())
            ->groupBy(fn (self $category): string => $category->type()->label())
            ->map(fn ($categories): array => $categories->mapWithKeys(fn (self $category): array => [$category->value => $category->label()])->all())
            ->all();
    }
}
