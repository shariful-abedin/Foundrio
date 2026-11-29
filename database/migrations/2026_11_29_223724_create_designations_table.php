<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The job titles administrators manage. Employee profiles keep the title as
 * text (employee_profiles.designation) and are matched by name, so renaming
 * a designation updates its employees (App\Services\DesignationCatalog).
 *
 * The table starts with the standard titles, plus every title an employee
 * already holds, so nobody is left with a title the list does not know.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>> department value => titles
     */
    private const STANDARD_TITLES = [
        'architecture' => ['Principal Architect', 'Senior Architect', 'Architect', 'Junior Architect', 'Landscape Architect'],
        'structural_engineering' => ['Senior Structural Engineer', 'Structural Engineer'],
        'civil_engineering' => ['Civil Engineer', 'Draftsperson', 'Surveyor'],
        'mep' => ['MEP Engineer', 'Electrical Engineer', 'Mechanical Engineer', 'Plumbing Engineer'],
        'interior_design' => ['Senior Interior Designer', 'Interior Designer'],
        'project_management' => ['Project Manager', 'Project Coordinator', 'Estimation Engineer', 'Quantity Surveyor'],
        'construction' => ['Construction Manager', 'Site Engineer', 'Site Supervisor', 'Safety Officer'],
        'administration' => ['Office Manager', 'Administrative Officer', 'Accountant', 'HR Officer'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('department', 50)->index();
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        $taken = [];

        foreach (self::STANDARD_TITLES as $department => $titles) {
            foreach ($titles as $title) {
                $rows[] = ['name' => $title, 'department' => $department, 'created_at' => $now, 'updated_at' => $now];
                $taken[mb_strtolower($title)] = true;
            }
        }

        // Titles already in use, under the department of an employee who holds them.
        // Compared without case, since the unique index may ignore case too.
        DB::table('employee_profiles')
            ->select('designation', 'department')
            ->whereNotNull('designation')
            ->where('designation', '!=', '')
            ->orderBy('id')
            ->get()
            ->each(function (object $profile) use (&$rows, &$taken, $now): void {
                $key = mb_strtolower($profile->designation);

                if (! isset($taken[$key])) {
                    $rows[] = ['name' => $profile->designation, 'department' => $profile->department ?: 'administration', 'created_at' => $now, 'updated_at' => $now];
                    $taken[$key] = true;
                }
            });

        DB::table('designations')->insert($rows);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('designations');
    }
};
