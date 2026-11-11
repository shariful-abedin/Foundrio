<?php

namespace Database\Seeders;

use App\Enums\AuditEvent;
use App\Enums\Department;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EmployeeAccounts;
use App\Services\TaskWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Presentation data for the administrator Rajin (rajin@foundrio.test): five
 * employees he manages, two projects he is responsible for and construction
 * tasks in progress, so the admin and employee panels show real progress.
 *
 * Everything is created through the application's own services, exactly as
 * the admin and employee screens would: accounts through EmployeeAccounts,
 * tasks, status changes and work updates through TaskWorkflow (which also
 * writes the activity log and the in-app notifications).
 *
 * Tasks have no percentage of their own. Progress is what the application
 * already calculates from finished tasks: each employee's completion rate
 * and each project's progress land between 40% and 60%, and every task that
 * is in progress carries a work update stating how far along it is.
 *
 * It only adds records. It refuses to run outside the local and testing
 * environments, without a strong DEV_SEED_PASSWORD, unless Rajin exists as an
 * active administrator, or when a demo email belongs to someone else. Running
 * it again creates nothing new: accounts are matched by email, projects and
 * tasks by name.
 *
 * Run with: php artisan db:seed --class=DemoPresentationSeeder
 */
class DemoPresentationSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'rajin@foundrio.test';

    /**
     * @var list<array{name: string, email: string, designation: string, department: Department, joined_on: string, project: string}>
     */
    public const EMPLOYEES = [
        ['name' => 'Arif Hossain', 'email' => 'arif@foundrio.test', 'designation' => 'Structural Engineer', 'department' => Department::StructuralEngineering, 'joined_on' => '2024-03-10', 'project' => 'Bashundhara Residential Tower'],
        ['name' => 'Tanvir Ahmed', 'email' => 'tanvir@foundrio.test', 'designation' => 'Site Engineer', 'department' => Department::Construction, 'joined_on' => '2023-08-21', 'project' => 'Bashundhara Residential Tower'],
        ['name' => 'Samiul Islam', 'email' => 'samiul@foundrio.test', 'designation' => 'Architect', 'department' => Department::Architecture, 'joined_on' => '2024-01-15', 'project' => 'Purbachal Commercial Complex'],
        ['name' => 'Mahmud Rahman', 'email' => 'mahmud@foundrio.test', 'designation' => 'Estimation Engineer', 'department' => Department::ProjectManagement, 'joined_on' => '2023-11-05', 'project' => 'Purbachal Commercial Complex'],
        ['name' => 'Fahim Chowdhury', 'email' => 'fahim@foundrio.test', 'designation' => 'Electrical Engineer', 'department' => Department::Mep, 'joined_on' => '2024-06-02', 'project' => 'Bashundhara Residential Tower'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(EmployeeAccounts $accounts, TaskWorkflow $workflow, ActivityLogger $logger): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('The presentation seeder only runs in the local and testing environments.');

            return;
        }

        $password = (string) config('auth.dev_seed_password');

        if (Validator::make(['password' => $password], ['password' => ['required', Password::default()]])->fails()) {
            $this->command?->error('Set DEV_SEED_PASSWORD in .env to a strong password (12+ characters with upper- and lower-case letters, a number and a symbol).');

            return;
        }

        $rajin = User::query()->where('email', self::ADMIN_EMAIL)->first();

        if ($rajin === null || ! $rajin->isAdmin() || ! $rajin->is_active) {
            $this->command?->error('Rajin ('.self::ADMIN_EMAIL.') must exist as an active Administrator. Nothing was created.');

            return;
        }

        $conflicts = $this->conflictingAccounts($rajin);

        if ($conflicts !== []) {
            $this->command?->error('These emails already belong to accounts that are not employees managed by Rajin, so they were left untouched and nothing was created: '.implode(', ', $conflicts));

            return;
        }

        DB::transaction(function () use ($accounts, $workflow, $logger, $rajin, $password): void {
            $employees = collect(self::EMPLOYEES)->mapWithKeys(fn (array $row): array => [$row['email'] => $this->employee($accounts, $rajin, $row, $password)]);
            $projects = collect($this->projects())->mapWithKeys(fn (array $details, string $name): array => [$name => $this->project($logger, $rajin, $name, $details, $employees)]);

            foreach ($this->tasks() as $email => $tasks) {
                $employee = $employees[$email];
                $project = $projects[collect(self::EMPLOYEES)->firstWhere('email', $email)['project']];

                foreach ($tasks as $task) {
                    $this->task($workflow, $rajin, $employee, $project, $task);
                }
            }
        });

        $this->report($rajin);
    }

    /**
     * Demo emails already used by an account other than an employee Rajin manages.
     *
     * @return list<string>
     */
    private function conflictingAccounts(User $rajin): array
    {
        return User::withTrashed()
            ->with('employeeProfile')
            ->whereIn('email', array_column(self::EMPLOYEES, 'email'))
            ->get()
            ->reject(fn (User $user): bool => $user->isEmployee() && ! $user->trashed() && $user->employeeProfile?->managed_by === $rajin->id)
            ->pluck('email')
            ->values()
            ->all();
    }

    /**
     * The existing account, or a new active employee managed by Rajin.
     *
     * @param  array{name: string, email: string, designation: string, department: Department, joined_on: string, project: string}  $row
     */
    private function employee(EmployeeAccounts $accounts, User $rajin, array $row, string $password): User
    {
        $existing = User::query()->where('email', $row['email'])->first();

        if ($existing !== null) {
            return $existing;
        }

        $employee = $accounts->create(
            $rajin,
            ['name' => $row['name'], 'email' => $row['email'], 'password' => $password],
            ['designation' => $row['designation'], 'department' => $row['department'], 'joined_on' => $row['joined_on']],
            null,
        );

        // Like the other demo accounts (DevelopmentSeeder), signing in does not
        // first demand a new password.
        $employee->forceFill(['password_changed_at' => now()])->save();

        return $employee;
    }

    /**
     * The existing project, or a new one created the way ProjectController::store does.
     *
     * @param  array<string, mixed>  $details
     * @param  Collection<string, User>  $employees
     */
    private function project(ActivityLogger $logger, User $rajin, string $name, array $details, Collection $employees): Project
    {
        $existing = Project::query()->where('manager_id', $rajin->id)->where('name', $name)->first();

        if ($existing !== null) {
            return $existing;
        }

        $project = new Project(['name' => $name, ...$details]);
        $project->slug = Project::uniqueSlug($name);
        $project->manager_id = $rajin->id;
        $project->created_by = $rajin->id;
        $project->updated_by = $rajin->id;
        $project->is_published = false;
        $project->save();

        $members = collect(self::EMPLOYEES)->where('project', $name)->pluck('email');
        $project->members()->sync($members->mapWithKeys(fn (string $email): array => [$employees[$email]->id => ['assigned_by' => $rajin->id]])->all());

        $logger->log(AuditEvent::ProjectCreated, "Created project {$project->reference()} “{$project->name}”", $project, actor: $rajin);

        return $project;
    }

    /**
     * Creates the task unless Rajin already assigned one with this title to
     * the employee, then walks it through the workflow to its status.
     *
     * @param  array{title: string, description: string, priority: TaskPriority, status: TaskStatus, start: int, due: int, progress?: string}  $definition
     */
    private function task(TaskWorkflow $workflow, User $rajin, User $employee, Project $project, array $definition): void
    {
        $alreadyAssigned = Task::query()
            ->where('created_by', $rajin->id)
            ->where('title', $definition['title'])
            ->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($employee->id))
            ->exists();

        if ($alreadyAssigned) {
            return;
        }

        $task = $workflow->create($rajin, [
            'title' => $definition['title'],
            'description' => $definition['description'],
            'priority' => $definition['priority']->value,
            'start_date' => now()->addDays($definition['start'])->toDateString(),
            'deadline' => now()->addDays($definition['due'])->endOfDay(),
        ], collect([$employee]), $project);

        $status = $definition['status'];

        if ($status === TaskStatus::Pending) {
            return;
        }

        $task = $workflow->changeStatus($task, TaskStatus::InProgress, $employee);

        if ($status === TaskStatus::InProgress) {
            $workflow->postUpdate($task, $employee, $definition['progress'], []);

            return;
        }

        $task = $workflow->changeStatus($task, TaskStatus::Completed, $employee);

        if ($status === TaskStatus::Approved) {
            $workflow->changeStatus($task, TaskStatus::Approved, $rajin);
        }
    }

    /**
     * Prints each employee's tasks and completion rate.
     */
    private function report(User $rajin): void
    {
        $employees = User::query()
            ->managedBy($rajin)
            ->employees()
            ->whereIn('email', array_column(self::EMPLOYEES, 'email'))
            ->withTaskStatistics()
            ->orderBy('name')
            ->get();

        $this->command?->table(
            ['Employee', 'Email', 'Active', 'Tasks', 'Done', 'Open', 'Completion'],
            $employees->map(fn (User $employee): array => [
                $employee->name,
                $employee->email,
                $employee->is_active ? 'Yes' : 'No',
                $employee->assigned_tasks_count,
                $employee->done_tasks_count,
                $employee->open_tasks_count,
                ($employee->completionRate() ?? 0).'%',
            ])->all(),
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function projects(): array
    {
        return [
            'Bashundhara Residential Tower' => [
                'client' => 'Private residential client',
                'category' => ProjectCategory::Residential,
                'status' => ProjectStatus::UnderConstruction,
                'location' => 'Bashundhara R/A, Dhaka',
                'summary' => 'A 14-storey residential tower with two basement levels.',
                'description' => "A 14-storey residential tower with 52 apartments, two basement car-park levels and a rooftop community space.\n\nThe frame is reinforced concrete on bored piles. The structure is complete up to level 5; MEP first fix is under way on the lower floors.",
                'start_date' => now()->subMonths(5)->toDateString(),
                'due_date' => now()->addMonths(14)->toDateString(),
                'budget' => 185000000,
            ],
            'Purbachal Commercial Complex' => [
                'client' => 'Corporate client',
                'category' => ProjectCategory::Commercial,
                'status' => ProjectStatus::InDesign,
                'location' => 'Purbachal, Dhaka',
                'summary' => 'A six-storey office and retail complex.',
                'description' => "A six-storey office and retail complex with ground-floor shops, five floors of open-plan offices and a landscaped forecourt.\n\nDetailed design is in progress: architectural drawings, interiors, the Phase 2 cost estimate and the construction schedule.",
                'start_date' => now()->subMonths(2)->toDateString(),
                'due_date' => now()->addMonths(20)->toDateString(),
                'budget' => 240000000,
            ],
        ];
    }

    /**
     * Tasks per employee. `start` and `due` are days from today. Each employee
     * finishes 40–60% of their tasks; open tasks state their progress in a
     * work update.
     *
     * @return array<string, list<array{title: string, description: string, priority: TaskPriority, status: TaskStatus, start: int, due: int, progress?: string}>>
     */
    private function tasks(): array
    {
        return [
            // 2 of 4 finished: 50%.
            'arif@foundrio.test' => [
                ['title' => 'Building structural inspection — levels 3 to 5', 'description' => 'Inspect the beams, columns and slabs on levels 3 to 5 for cracks, honeycombing and concrete cover. Record every finding with photos and mark any element that needs remedial work.', 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'start' => -6, 'due' => 9, 'progress' => 'Progress: 45%. Level 3 is complete and level 4 is half done. Minor honeycombing found at column C7 and noted for repair. Level 5 is planned for next week.'],
                ['title' => 'Foundation work supervision — Block B pile caps', 'description' => 'Supervise excavation, blinding concrete, reinforcement and pouring for the Block B pile caps. Check bar spacing and cover before every pour and sign off the pour cards.', 'priority' => TaskPriority::Urgent, 'status' => TaskStatus::InProgress, 'start' => -10, 'due' => 6, 'progress' => 'Progress: 55%. 6 of the 11 pile caps are poured and signed off. Reinforcement for PC-7 and PC-8 was checked today; both pours are booked for Sunday.'],
                ['title' => 'Level 2 slab reinforcement check', 'description' => 'Check bar sizes, spacing, laps and chairs for the level 2 slab against the structural drawings before the concrete pour is approved.', 'priority' => TaskPriority::High, 'status' => TaskStatus::Approved, 'start' => -14, 'due' => 2],
                ['title' => 'Column load test report review', 'description' => 'Review the third-party load test report for the ground floor columns and confirm the results meet the design loads.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Completed, 'start' => -8, 'due' => 4],
            ],
            // 2 of 5 finished: 40%.
            'tanvir@foundrio.test' => [
                ['title' => 'Site progress documentation — week 46', 'description' => 'Photograph every work front, update the progress log against the schedule and prepare the weekly progress report for the client meeting.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::InProgress, 'start' => -3, 'due' => 4, 'progress' => 'Progress: 50%. Photos taken for Blocks A and B, and the progress log is updated to Wednesday. Block C and the report summary are still to do.'],
                ['title' => 'Safety compliance inspection — scaffolding and PPE', 'description' => 'Check scaffolding tags, edge protection, harness use and PPE on all floors. List every non-conformity with the responsible subcontractor and a date to fix it.', 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'start' => -2, 'due' => 5, 'progress' => 'Progress: 40%. Floors 1 to 4 inspected: two scaffold sections without tags and one unguarded edge on level 3, reported to the subcontractor.'],
                ['title' => 'Construction material quality inspection — cement and steel delivery', 'description' => 'Inspect the incoming cement and 20 mm rebar delivery: check mill certificates, batch numbers and storage, and take samples for laboratory testing.', 'priority' => TaskPriority::High, 'status' => TaskStatus::Pending, 'start' => 1, 'due' => 8],
                ['title' => 'Ground floor concrete curing record', 'description' => 'Keep the daily curing record for the ground floor slab and columns for 14 days and attach it to the quality file.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Approved, 'start' => -12, 'due' => 1],
                ['title' => 'Site mobilisation checklist', 'description' => 'Complete the mobilisation checklist for the new site office, storage yard, water supply and temporary power.', 'priority' => TaskPriority::Low, 'status' => TaskStatus::Completed, 'start' => -15, 'due' => 3],
            ],
            // 3 of 5 finished: 60%.
            'samiul@foundrio.test' => [
                ['title' => 'Architectural drawing review — façade revision R3', 'description' => "Review revision R3 of the façade drawings against the client's comments: window alignment, cladding joints and material call-outs.", 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'start' => -4, 'due' => 6, 'progress' => 'Progress: 50%. North and east elevations are reviewed with 7 comments marked up. South and west elevations are next.'],
                ['title' => 'Interior design review — lobby and reception', 'description' => 'Review the interior proposal for the lobby and reception: finishes, lighting and accessibility. Consolidate comments for the interior consultant.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::InProgress, 'start' => -3, 'due' => 9, 'progress' => 'Progress: 40%. Finish schedule and ceiling plan reviewed. Lighting and accessibility checks are still to do.'],
                ['title' => 'Door and window schedule update', 'description' => 'Update the door and window schedule to match the latest floor plans, including fire ratings and ironmongery.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Completed, 'start' => -7, 'due' => 2],
                ['title' => 'Ground floor plan coordination', 'description' => 'Coordinate the ground floor plan with the structural grid and the MEP risers, and issue the coordinated plan.', 'priority' => TaskPriority::High, 'status' => TaskStatus::Approved, 'start' => -13, 'due' => 1],
                ['title' => 'Staircase detail drawings', 'description' => 'Prepare section and detail drawings for the main staircases, including handrails, nosings and finishes.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Completed, 'start' => -9, 'due' => 4],
            ],
            // 2 of 4 finished: 50%.
            'mahmud@foundrio.test' => [
                ['title' => 'Project budget estimation — Phase 2', 'description' => 'Prepare the Phase 2 cost estimate from the latest drawings and current material rates, with a summary by trade for the management review.', 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'start' => -6, 'due' => 8, 'progress' => 'Progress: 55%. Substructure and frame are costed. Finishes and MEP rates are being collected from suppliers.'],
                ['title' => 'Construction schedule preparation — 12-week look-ahead', 'description' => 'Prepare the 12-week look-ahead schedule with activities, durations and dependencies for the structure and façade packages.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::InProgress, 'start' => -4, 'due' => 5, 'progress' => 'Progress: 50%. Structure activities are scheduled through week 6; façade sequencing is in progress.'],
                ['title' => 'Bill of quantities — substructure', 'description' => 'Take off quantities for excavation, piling, pile caps and basement walls and prepare the substructure bill of quantities.', 'priority' => TaskPriority::High, 'status' => TaskStatus::Approved, 'start' => -15, 'due' => 1],
                ['title' => 'Subcontractor quotation comparison — piling', 'description' => 'Compare the three piling quotations on price, programme and method, and recommend a subcontractor.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Completed, 'start' => -10, 'due' => 3],
            ],
            // 2 of 5 finished: 40%.
            'fahim@foundrio.test' => [
                ['title' => 'Electrical installation inspection — levels 1 to 3', 'description' => 'Inspect conduits, cable sizes, distribution boards and earthing continuity on levels 1 to 3 against the approved electrical drawings, and record any deviation.', 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'start' => -5, 'due' => 7, 'progress' => 'Progress: 60%. Levels 1 and 2 are inspected and match the drawings, except one undersized cable on DB-2B, which is flagged. Level 3 is tomorrow.'],
                ['title' => 'Earthing and lightning protection test', 'description' => 'Measure earth resistance at every earth pit and test the lightning protection down conductors; compare the readings with the design limits.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::InProgress, 'start' => -2, 'due' => 10, 'progress' => 'Progress: 45%. 4 of the 9 earth pits are tested, all below 1 ohm. The roof down-conductor test is planned once the weather clears.'],
                ['title' => 'Generator room layout review', 'description' => 'Review the generator room layout for clearances, ventilation and fuel storage before the equipment order is placed.', 'priority' => TaskPriority::Low, 'status' => TaskStatus::Pending, 'start' => 2, 'due' => 14],
                ['title' => 'Basement conduit routing check', 'description' => 'Check the conduit routes in basement 1 and 2 for clashes with drainage and ventilation ducts before the ceiling is closed.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Completed, 'start' => -9, 'due' => 2],
                ['title' => 'Distribution board schedule', 'description' => 'Prepare the distribution board schedule for levels 1 to 5 with circuit loads and breaker ratings.', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Approved, 'start' => -11, 'due' => 3],
            ],
        ];
    }
}
