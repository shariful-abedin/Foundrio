@use('App\Enums\TaskStatus')
@use('Illuminate\Support\Number')

@php
    $money = fn (string|float $amount): string => Number::currency((float) $amount, 'BDT');
    $completionRate = $taskSummary['total'] === 0 ? 0 : (int) round($taskSummary['done'] / $taskSummary['total'] * 100);
@endphp

@extends('layouts.workspace', ['title' => 'Reports'])

@section('content')
    <x-workspace.page-header
        eyebrow="Administration"
        title="Reports"
        :description="$canViewFinances ? 'Company-wide performance, project completion, task statistics and finances.' : 'Performance of your employees, completion of your projects and statistics for your tasks.'"
    />

    <section class="mt-10" aria-labelledby="task-stats-title">
        <h2 id="task-stats-title" class="font-display text-xl font-semibold tracking-tight">Task completion</h2>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <li><x-workspace.stat label="Completion rate" :value="$completionRate.'%'" :note="$taskSummary['done'].' of '.$taskSummary['total'].' tasks done'" icon="check-square" /></li>
            <li><x-workspace.stat label="Pending" :value="$taskSummary['open']" :note="$taskSummary['in_progress'].' in progress'" icon="clock" /></li>
            <li><x-workspace.stat label="Overdue" :value="$taskSummary['overdue']" icon="alert" :alert="$taskSummary['overdue'] > 0" /></li>
            <li><x-workspace.stat label="Projects completed" :value="$projectSummary['completed'].' / '.$projectSummary['total']" :note="$projectSummary['ongoing'].' ongoing · '.$projectSummary['pending'].' pending'" icon="folder" /></li>
        </ul>

        <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-12">
            <x-workspace.panel title="Tasks assigned and completed per month" class="xl:col-span-7 xl:self-start">
                <x-chart.columns
                    caption="Tasks assigned and tasks completed per month for the last six months"
                    :series="[
                        ['key' => 'created', 'label' => 'Assigned', 'class' => 'fill-series-1'],
                        ['key' => 'completed', 'label' => 'Completed', 'class' => 'fill-series-2'],
                    ]"
                    :rows="$taskTrend->all()"
                />
            </x-workspace.panel>

            <div class="grid grid-cols-1 content-start gap-8 xl:col-span-5">
                <x-workspace.panel title="Tasks by status">
                    <x-chart.bars caption="Number of tasks in each status" :items="collect($tasksByStatus)->mapWithKeys(fn ($count, $status) => [TaskStatus::from($status)->label() => $count])->all()" />
                </x-workspace.panel>
                <x-workspace.panel title="Open tasks by priority">
                    <x-chart.bars caption="Number of open tasks at each priority" :items="$openTasksByPriority" meter-class="meter-series-2" />
                </x-workspace.panel>
            </div>
        </div>
    </section>

    <section class="mt-14" aria-labelledby="performance-title">
        <h2 id="performance-title" class="font-display text-xl font-semibold tracking-tight">Employee performance</h2>
        @if ($employees->isEmpty())
            <x-workspace.empty icon="users" title="No employees to report on" class="mt-6" />
        @else
            <div class="relative mt-6 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
                <table class="w-full min-w-[60rem] text-left text-sm">
                    <caption class="sr-only">Employee performance</caption>
                    <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-medium">Employee</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Assigned</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Completed</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Pending</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Overdue</th>
                            <th scope="col" class="w-56 px-4 py-3.5 font-medium">Completion</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">On time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper/8">
                        @foreach ($employees as $employee)
                            <tr class="align-middle transition-colors hover:bg-paper/3">
                                <td class="px-4 py-4">
                                    <a href="{{ route('admin.employees.show', $employee) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $employee->name }}</a>
                                    <span class="mt-1 block text-paper/55">{{ $employee->employeeProfile?->designation ?? 'Employee' }}</span>
                                </td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $employee->assigned_tasks_count }}</td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $employee->done_tasks_count }}</td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $employee->open_tasks_count }}</td>
                                <td @class(['px-4 py-4 text-right tabular-nums', 'font-semibold text-red-300' => $employee->overdue_tasks_count > 0])>{{ $employee->overdue_tasks_count }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <progress class="meter meter-success" max="100" value="{{ $employee->completionRate() ?? 0 }}" aria-label="{{ $employee->name }}: {{ $employee->completionRate() ?? 0 }}% of tasks done">{{ $employee->completionRate() ?? 0 }}%</progress>
                                        <span class="w-10 text-right tabular-nums">{{ $employee->completionRate() === null ? '—' : $employee->completionRate().'%' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $employee->onTimeRate() === null ? '—' : $employee->onTimeRate().'%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="mt-14" aria-labelledby="projects-title">
        <h2 id="projects-title" class="font-display text-xl font-semibold tracking-tight">Project completion</h2>
        @if ($projects->isEmpty())
            <x-workspace.empty icon="folder" title="No projects to report on" class="mt-6" />
        @else
            <div class="relative mt-6 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
                <table class="w-full min-w-[56rem] text-left text-sm">
                    <caption class="sr-only">Project completion</caption>
                    <thead class="border-b border-paper/10 bg-graphite/60 text-[0.68rem] tracking-[0.08em] text-paper/55 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-medium">Project</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Responsible</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Tasks done</th>
                            <th scope="col" class="w-56 px-4 py-3.5 font-medium">Progress</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper/8">
                        @foreach ($projects as $project)
                            <tr class="align-middle transition-colors hover:bg-paper/3">
                                <td class="px-4 py-4"><a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-paper transition-colors hover:text-brass">{{ $project->name }}</a></td>
                                <td class="px-4 py-4 text-paper/75">{{ $project->manager?->name ?? 'Unassigned' }}</td>
                                <td class="px-4 py-4"><x-admin.status-badge :status="$project->status" /></td>
                                <td class="px-4 py-4 text-right tabular-nums">{{ $project->done_tasks_count }} / {{ $project->tasks_count }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <progress class="meter" max="100" value="{{ $project->progress() }}" aria-label="{{ $project->name }}: {{ $project->progress() }}% complete">{{ $project->progress() }}%</progress>
                                        <span class="w-10 text-right tabular-nums">{{ $project->progress() }}%</span>
                                    </div>
                                </td>
                                <td @class(['px-4 py-4 whitespace-nowrap', 'text-red-300' => $project->due_date?->isPast() && $project->status !== \App\Enums\ProjectStatus::Completed, 'text-paper/75' => ! ($project->due_date?->isPast() && $project->status !== \App\Enums\ProjectStatus::Completed)])>{{ $project->due_date?->format('j M Y') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($canViewFinances)
        <section id="finance" class="mt-14 scroll-mt-8" aria-labelledby="finance-title">
            <h2 id="finance-title" class="font-display text-xl font-semibold tracking-tight">Finances</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-3">
                <li><x-workspace.stat label="Total revenue" :value="$money($finances['revenue'])" icon="wallet" /></li>
                <li><x-workspace.stat label="Total expenses" :value="$money($finances['expenses'])" icon="wallet" /></li>
                <li><x-workspace.stat label="Company balance" :value="$money($finances['balance'])" icon="chart" :alert="(float) $finances['balance'] < 0" /></li>
            </ul>

            <x-workspace.panel title="Monthly revenue and expenses, last twelve months" class="mt-8">
                <x-chart.columns
                    caption="Revenue and expenses per month for the last twelve months"
                    :currency="true"
                    :series="[
                        ['key' => 'revenue', 'label' => 'Revenue', 'class' => 'fill-series-1'],
                        ['key' => 'expenses', 'label' => 'Expenses', 'class' => 'fill-series-2'],
                    ]"
                    :rows="$monthlyFinancials->all()"
                />
            </x-workspace.panel>

            <div class="relative mt-8 overflow-x-auto rounded-xl border border-paper/10 bg-charcoal shadow-card">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <caption class="border-b border-paper/10 bg-charcoal px-4 py-3.5 text-left text-base font-semibold text-paper">Monthly financial report</caption>
                    <thead class="border-b border-paper/10 text-[0.68rem] tracking-[0.18em] text-paper/55 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-medium">Month</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Revenue</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Expenses</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Net</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-paper/8">
                        @foreach ($monthlyFinancials->reverse() as $month)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-normal text-paper/80">{{ $month['month']->format('F Y') }}</th>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $money($month['revenue']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $money($month['expenses']) }}</td>
                                <td @class(['px-4 py-3 text-right font-medium tabular-nums', 'text-red-300' => $month['net'] < 0])>{{ $money($month['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-2">
                <x-workspace.panel title="Revenue by category">
                    @if ($revenueByCategory->isEmpty())
                        <p class="text-sm text-paper/55">No revenue recorded yet.</p>
                    @else
                        <x-chart.bars caption="Total revenue in each category" :items="$revenueByCategory->mapWithKeys(fn ($row) => [$row['category']->label() => $row['total']])->all()" :format="$money" />
                    @endif
                </x-workspace.panel>
                <x-workspace.panel title="Expenses by category">
                    @if ($expensesByCategory->isEmpty())
                        <p class="text-sm text-paper/55">No expenses recorded yet.</p>
                    @else
                        <x-chart.bars caption="Total expenses in each category" :items="$expensesByCategory->mapWithKeys(fn ($row) => [$row['category']->label() => $row['total']])->all()" :format="$money" meter-class="meter-series-2" />
                    @endif
                </x-workspace.panel>
            </div>
        </section>
    @endif
@endsection
