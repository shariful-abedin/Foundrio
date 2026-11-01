<?php

namespace Database\Seeders;

use App\Enums\Department;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TransactionCategory;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\EmployeeProfile;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Demo company data for trying the workspace locally: a super administrator,
 * two administrators, six employees, projects, tasks in every state and a
 * year of revenue and expenses.
 *
 * Every demo account uses the password in DEV_SEED_PASSWORD, so the seeder
 * refuses to run outside the local and testing environments, without that
 * password, or when the password is weak. It runs once; delete the demo
 * accounts (or migrate:fresh) to seed again.
 *
 * Run with: php artisan db:seed --class=DevelopmentSeeder
 */
class DevelopmentSeeder extends Seeder
{
    public const SUPER_ADMIN_EMAIL = 'superadmin@foundrio.test';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('The development seeder only runs in the local and testing environments.');

            return;
        }

        $password = (string) config('auth.dev_seed_password');

        if (Validator::make(['password' => $password], ['password' => ['required', Password::default()]])->fails()) {
            $this->command?->error('Set DEV_SEED_PASSWORD in .env to a strong password (12+ characters with upper- and lower-case letters, a number and a symbol).');

            return;
        }

        if (User::withTrashed()->where('email', self::SUPER_ADMIN_EMAIL)->exists()) {
            $this->command?->warn('Demo data is already seeded.');

            return;
        }

        $superAdmin = $this->account('Farhana Kabir', self::SUPER_ADMIN_EMAIL, UserRole::SuperAdmin, $password);
        $admins = [
            $this->account('Tanvir Ahmed', 'tanvir.admin@foundrio.test', UserRole::Admin, $password),
            $this->account('Nusrat Jahan', 'nusrat.admin@foundrio.test', UserRole::Admin, $password),
        ];

        $employees = collect([
            ['Rafiq Hasan', 'rafiq', 'Senior Architect', Department::Architecture, 0],
            ['Sadia Islam', 'sadia', 'Structural Engineer', Department::StructuralEngineering, 0],
            ['Imran Chowdhury', 'imran', 'Site Engineer', Department::Construction, 0],
            ['Mehjabin Rahman', 'mehjabin', 'Interior Designer', Department::InteriorDesign, 1],
            ['Arif Hossain', 'arif', 'MEP Engineer', Department::Mep, 1],
            ['Tahmina Akter', 'tahmina', 'Project Coordinator', Department::ProjectManagement, 1],
        ])->map(function (array $row) use ($admins, $password): User {
            [$name, $handle, $designation, $department, $adminIndex] = $row;
            $employee = $this->account($name, "{$handle}@foundrio.test", UserRole::Employee, $password);

            EmployeeProfile::factory()->for($employee)->managedBy($admins[$adminIndex])->create([
                'employee_code' => EmployeeProfile::codeFor($employee),
                'designation' => $designation,
                'department' => $department,
            ]);

            return $employee;
        });

        $projects = collect([
            ['Gulshan Lakeview Residence', ProjectStatus::UnderConstruction, 0, [0, 1, 2]],
            ['Banani Corporate Tower', ProjectStatus::InDesign, 0, [0, 1]],
            ['Uttara Community Clinic', ProjectStatus::Completed, 1, [3, 4]],
            ['Chattogram Port Warehouse', ProjectStatus::UnderConstruction, 1, [4, 5]],
            ['Sylhet Tea Resort Pavilion', ProjectStatus::Pending, 1, [3, 5]],
        ])->map(function (array $row) use ($admins, $employees): Project {
            [$name, $status, $adminIndex, $memberIndexes] = $row;
            $project = Project::factory()->managedBy($admins[$adminIndex])->status($status)->create([
                'name' => $name,
                'slug' => Project::uniqueSlug($name),
                'completion_date' => $status === ProjectStatus::Completed ? now()->subMonth() : null,
                'created_by' => $admins[$adminIndex]->id,
            ]);
            $project->members()->attach(collect($memberIndexes)->mapWithKeys(fn (int $index) => [$employees[$index]->id => ['assigned_by' => $admins[$adminIndex]->id]])->all());

            ProjectUpdate::factory()->for($project)->create(['user_id' => $admins[$adminIndex]->id]);

            return $project;
        });

        $this->seedTasks($admins, $employees->all(), $projects->all());
        $this->seedLedger($superAdmin, $projects->all());

        $this->command?->info('Seeded demo data. Sign in at /admin/login as '.self::SUPER_ADMIN_EMAIL.', tanvir.admin@foundrio.test or rafiq@foundrio.test with DEV_SEED_PASSWORD.');
    }

    private function account(string $name, string $email, UserRole $role, string $password): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);
    }

    /**
     * Tasks spread over the last six months in every status, some overdue,
     * so the dashboards and reports have something to show.
     *
     * @param  list<User>  $admins
     * @param  list<User>  $employees
     * @param  list<Project>  $projects
     */
    private function seedTasks(array $admins, array $employees, array $projects): void
    {
        $titles = [
            'Prepare structural load calculations', 'Finalise ground floor plan', 'Site soil test report', 'Revise façade elevation drawings',
            'Coordinate MEP shop drawings', 'Interior material board', 'Weekly site progress photos', 'Update bill of quantities',
            'Fire safety compliance review', 'Client presentation deck', 'Foundation inspection checklist', 'Lighting layout for lobby',
        ];
        $statuses = [TaskStatus::Approved, TaskStatus::Completed, TaskStatus::Completed, TaskStatus::InProgress, TaskStatus::Pending, TaskStatus::RevisionRequired];
        $priorities = TaskPriority::cases();

        foreach ($employees as $index => $employee) {
            $admin = $admins[$index < 3 ? 0 : 1];
            $employeeProjects = collect($projects)->filter(fn (Project $project) => $project->manager_id === $admin->id)->values();

            foreach (range(0, 5) as $offset) {
                $status = $statuses[($index + $offset) % count($statuses)];
                $createdAt = now()->subDays(170 - $offset * 28 - $index * 3);
                $isOverdue = $status->isOpen() && $offset % 2 === 0;
                $deadline = $isOverdue ? now()->subDays(2 + $index)->endOfDay() : $createdAt->copy()->addDays(21)->endOfDay()->max(now()->addDays(3 + $offset)->endOfDay());

                $task = Task::factory()->create([
                    'title' => $titles[($index * 2 + $offset) % count($titles)],
                    'priority' => $priorities[($index + $offset) % count($priorities)],
                    'status' => $status,
                    'project_id' => $employeeProjects->get(($index + $offset) % max(1, $employeeProjects->count()))?->id,
                    'created_by' => $admin->id,
                    'start_date' => $createdAt->toDateString(),
                    'deadline' => $status->isDone() ? $createdAt->copy()->addDays(21)->endOfDay() : $deadline,
                    'started_at' => $status === TaskStatus::Pending ? null : $createdAt->copy()->addDay(),
                    'completed_at' => $status->isDone() ? $createdAt->copy()->addDays(10 + $offset * 3) : null,
                    'approved_at' => $status === TaskStatus::Approved ? $createdAt->copy()->addDays(20) : null,
                    'approved_by' => $status === TaskStatus::Approved ? $admin->id : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $task->assignees()->attach($employee->id, ['assigned_by' => $admin->id]);

                if ($offset === 3) {
                    TaskComment::factory()->for($task)->create(['user_id' => $employee->id, 'body' => 'Started on this — I will share a draft by the end of the week.']);
                    TaskComment::factory()->for($task)->create(['user_id' => $admin->id, 'body' => 'Thanks. Please flag anything that blocks you.']);
                }
            }
        }
    }

    /**
     * Twelve months of revenue and expenses.
     *
     * @param  list<Project>  $projects
     */
    private function seedLedger(User $superAdmin, array $projects): void
    {
        $revenueCategories = [TransactionCategory::ProjectPayment, TransactionCategory::DesignFee, TransactionCategory::ConsultancyFee];
        $expenseCategories = [TransactionCategory::Salaries, TransactionCategory::Materials, TransactionCategory::RentAndUtilities, TransactionCategory::Subcontractors, TransactionCategory::Software];

        foreach (range(11, 0) as $monthsAgo) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);

            foreach (range(0, 2) as $entry) {
                FinancialTransaction::factory()->create([
                    'type' => TransactionType::Revenue,
                    'category' => $revenueCategories[($monthsAgo + $entry) % count($revenueCategories)],
                    'amount' => 350000 + (($monthsAgo * 7 + $entry * 13) % 10) * 85000,
                    'description' => 'Client payment — '.$month->format('F Y'),
                    'transaction_date' => $month->copy()->addDays(4 + $entry * 8)->min(now())->toDateString(),
                    'project_id' => $projects[($monthsAgo + $entry) % count($projects)]->id,
                    'created_by' => $superAdmin->id,
                ]);
            }

            foreach (range(0, 3) as $entry) {
                FinancialTransaction::factory()->create([
                    'type' => TransactionType::Expense,
                    'category' => $expenseCategories[($monthsAgo + $entry) % count($expenseCategories)],
                    'amount' => 120000 + (($monthsAgo * 5 + $entry * 11) % 10) * 52000,
                    'description' => $expenseCategories[($monthsAgo + $entry) % count($expenseCategories)]->label().' — '.$month->format('F Y'),
                    'transaction_date' => $month->copy()->addDays(2 + $entry * 6)->min(now())->toDateString(),
                    'created_by' => $superAdmin->id,
                ]);
            }
        }
    }
}
