<?php

namespace App\Models;

use App\Enums\Department;
use Database\Factories\DesignationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A job title administrators manage and employees are given. Employee
 * profiles store the title as text, so the employees holding a designation
 * are matched by name; App\Services\DesignationCatalog keeps them in step
 * when a designation is renamed.
 *
 * @property string $name
 * @property Department $department
 */
#[Fillable(['name', 'department'])]
class Designation extends Model
{
    /** @use HasFactory<DesignationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department' => Department::class,
        ];
    }

    /**
     * The staff profiles that hold this title.
     *
     * @return HasMany<EmployeeProfile, $this>
     */
    public function employeeProfiles(): HasMany
    {
        return $this->hasMany(EmployeeProfile::class, 'designation', 'name');
    }

    /**
     * In department order, then by name.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        $departmentOrder = collect(Department::cases())
            ->map(fn (Department $department, int $position): string => "when '{$department->value}' then {$position}")
            ->implode(' ');

        return $query->orderByRaw("case department {$departmentOrder} else 99 end")->orderBy('name');
    }

    /**
     * Every designation name, for validating the employee form.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return self::query()->pluck('name')->all();
    }

    /**
     * Choices for the designation dropdown, grouped by department. A title
     * the employee holds that is not on the list (for example "Employee",
     * given automatically when a profile is created on a transfer) is
     * offered first, so editing that employee neither loses it nor forces
     * a change.
     *
     * @return array<string, array<string, string>> group label => [value => label]
     */
    public static function groupedOptions(?string $current = null): array
    {
        $designations = self::query()->ordered()->get(['name', 'department']);
        $groups = [];

        if ($current !== null && $current !== '' && ! $designations->contains('name', $current)) {
            $groups['Current designation'] = [$current => $current];
        }

        foreach ($designations->groupBy(fn (self $designation): string => $designation->department->label()) as $department => $titles) {
            $groups[$department] = $titles->mapWithKeys(fn (self $designation): array => [$designation->name => $designation->name])->all();
        }

        return $groups;
    }
}
