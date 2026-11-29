@extends('layouts.super-admin', ['title' => 'Dashboard'])
@use('App\Enums\ProjectStatus')
@use('Illuminate\Support\Number')

@php
    $money = fn ($amount): string => 'BDT '.Number::format((float) $amount, 0);
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $net = (float) $finances['net'];
    $statusSlots = [ProjectStatus::Pending->value => 4, ProjectStatus::InDesign->value => 1, ProjectStatus::UnderConstruction->value => 2, ProjectStatus::Completed->value => 3];
@endphp

@section('content')
    <x-super-admin.page-header :title="$greeting.', '.strtok($user->name, ' ')">
        <x-slot:actions>
            <x-super-admin.button :href="route('super-admin.reports.index')" variant="secondary" icon="chart">Reports</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.employees.create')" variant="secondary" icon="plus">Hire employee</x-super-admin.button>
            <x-super-admin.button :href="route('super-admin.admins.create')" icon="plus">Add administrator</x-super-admin.button>
        </x-slot:actions>
    </x-super-admin.page-header>

    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-super-admin.stat
            label="Employees"
            :value="Number::format($headcount['employees'])"
            :hint="$headcount['active_employees'].' active · '.($headcount['employees'] - $headcount['active_employees']).' inactive'"
            icon="users"
            tone="info"
            :href="route('super-admin.employees.index')"
        />
        <x-super-admin.stat
            label="Administrators"
            :value="Number::format($headcount['admins'])"
            :hint="$headcount['active_admins'].' active · '.($headcount['admins'] - $headcount['active_admins']).' disabled'"
            icon="shield"
            tone="accent"
            :href="route('super-admin.admins.index')"
        />
        <x-super-admin.stat
            label="Projects"
            :value="Number::format($projectSummary['total'])"
            :hint="$projectSummary['ongoing'].' active · '.$projectSummary['completed'].' completed · '.$projectSummary['pending'].' pending'"
            icon="folder"
            tone="success"
            :href="route('super-admin.projects.index')"
        />
        <x-super-admin.stat
            label="Open tasks"
            :value="Number::format($taskSummary['open'])"
            :hint="$taskSummary['in_progress'].' in progress · '.$taskSummary['overdue'].' overdue'"
            icon="tasks"
            :tone="$taskSummary['overdue'] > 0 ? 'warning' : 'neutral'"
            :href="route('super-admin.tasks.index', ['state' => 'open'])"
        />
    </div>

    <div class="mt-3 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <x-super-admin.card title="Financial analytics" icon="trending-up" class="xl:col-span-8">
            <x-slot:actions>
                <x-super-admin.button :href="route('super-admin.finance.index')" variant="ghost" size="sm">Open finance<x-icon name="arrow-right" class="size-3.5" /></x-super-admin.button>
            </x-slot:actions>

            <dl class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                <div class="rounded-xl bg-white/55 px-3 py-2.5 ring-1 ring-white/70">
                    <dt class="flex items-center gap-2 text-xs font-medium text-ink-3"><span class="h-0.5 w-3 rounded-full bg-series-1" aria-hidden="true"></span>Revenue (all time)</dt>
                    <dd class="mt-1 font-display text-lg font-semibold tabular-nums">{{ $money($finances['revenue']) }}</dd>
                    <dd class="mt-1 text-xs text-ink-3">This month {{ $money($thisMonth['revenue'] ?? 0) }}</dd>
                </div>
                <div class="rounded-xl bg-white/55 px-3 py-2.5 ring-1 ring-white/70">
                    <dt class="flex items-center gap-2 text-xs font-medium text-ink-3"><span class="h-0.5 w-3 rounded-full bg-series-2" aria-hidden="true"></span>Expenses (all time)</dt>
                    <dd class="mt-1 font-display text-lg font-semibold tabular-nums">{{ $money($finances['expenses']) }}</dd>
                    <dd class="mt-1 text-xs text-ink-3">This month {{ $money($thisMonth['expenses'] ?? 0) }}</dd>
                </div>
                <div class="rounded-xl bg-white/55 px-3 py-2.5 ring-1 ring-white/70">
                    <dt class="text-xs font-medium text-ink-3">Net result</dt>
                    <dd class="mt-1 flex items-center gap-2 font-display text-lg font-semibold tabular-nums">
                        <x-super-admin.icon :name="$net >= 0 ? 'trending-up' : 'trending-down'" @class(['size-5', 'text-success' => $net >= 0, 'text-danger' => $net < 0]) />
                        {{ $money($net) }}
                    </dd>
                    <dd class="mt-1 text-xs text-ink-3">{{ Number::format($finances['transactions']) }} ledger entries</dd>
                </div>
            </dl>

            <x-super-admin.trend-chart
                :series="[['key' => 'revenue', 'label' => 'Revenue', 'color' => 1], ['key' => 'expenses', 'label' => 'Expenses', 'color' => 2]]"
                :rows="$monthly->all()"
                caption="Revenue and expenses per month, last 12 months"
            />
        </x-super-admin.card>

        <x-super-admin.card title="Project portfolio" icon="folder" class="xl:col-span-4">
            <dl class="grid grid-cols-3 gap-2">
                @foreach (['Active' => $projectSummary['ongoing'], 'Completed' => $projectSummary['completed'], 'Pending' => $projectSummary['pending']] as $label => $count)
                    <div class="rounded-xl bg-white/55 p-2 text-center ring-1 ring-white/70">
                        <dt class="text-xs font-medium text-ink-3">{{ $label }}</dt>
                        <dd class="mt-0.5 font-display text-xl font-semibold tabular-nums">{{ $count }}</dd>
                    </div>
                @endforeach
            </dl>

            <x-super-admin.segment-bar
                class="mt-4"
                caption="Projects by status"
                :segments="collect(ProjectStatus::cases())->map(fn (ProjectStatus $status) => ['label' => $status->label(), 'value' => $projectsByStatus[$status->value], 'slot' => $statusSlots[$status->value]])->all()"
            />

            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-white/55 px-3 py-2.5 ring-1 ring-white/70">
                <div>
                    <p class="text-xs font-medium text-ink-3">Task completion</p>
                    <p class="mt-1 font-display text-lg font-semibold tabular-nums">{{ $taskSummary['total'] > 0 ? round($taskSummary['done'] / $taskSummary['total'] * 100) : 0 }}%</p>
                </div>
                <p class="text-right text-xs leading-relaxed text-ink-3">{{ Number::format($taskSummary['done']) }} of {{ Number::format($taskSummary['total']) }} tasks done</p>
            </div>
        </x-super-admin.card>
    </div>

    <div class="mt-3 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <x-super-admin.card title="Project progress" icon="chart" class="xl:col-span-7">
            <x-slot:actions>
                <x-super-admin.button :href="route('super-admin.projects.index')" variant="ghost" size="sm">All projects<x-icon name="arrow-right" class="size-3.5" /></x-super-admin.button>
            </x-slot:actions>

            @if ($activeProjects->isEmpty())
                <x-super-admin.empty title="No active projects" icon="folder">Projects in design or under construction appear here.</x-super-admin.empty>
            @else
                <ul class="grid gap-3.5">
                    @foreach ($activeProjects as $project)
                        @php $isLate = $project->due_date?->isPast(); @endphp
                        <li>
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <a href="{{ route('super-admin.projects.show', $project) }}" class="block truncate text-sm font-semibold text-ink hover:text-accent">{{ $project->name }}</a>
                                    <p class="mt-0.5 truncate text-xs text-ink-3">{{ $project->reference() }} · {{ $project->status->label() }} · {{ $project->manager?->name ?? 'No administrator' }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold tabular-nums">{{ $project->progress() }}%</p>
                                    <p @class(['text-xs', 'font-medium text-danger' => $isLate, 'text-ink-3' => ! $isLate])>{{ $project->due_date ? ($isLate ? 'Overdue · ' : 'Due ').$project->due_date->format('j M Y') : 'No due date' }}</p>
                                </div>
                            </div>
                            <x-super-admin.meter class="mt-2.5" :value="$project->progress()" :label="$project->name.' progress'" :tone="$isLate ? 'warning' : 'series'" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-super-admin.card>

        <x-super-admin.card title="Needs your attention" icon="flag" class="xl:col-span-5">
            @if ($attention === [])
                <x-super-admin.empty title="All clear" icon="check-circle">Nothing is waiting for you: no pending approvals, overdue work, budget overruns or security issues.</x-super-admin.empty>
            @else
                <ul class="grid gap-2">
                    @foreach ($attention as $item)
                        @php
                            $toneClass = match ($item['tone']) {
                                'danger' => 'bg-danger-soft text-danger',
                                'warning' => 'bg-warning-soft text-warning',
                                'info' => 'bg-info-soft text-info',
                                default => 'bg-white text-ink-2',
                            };
                        @endphp
                        <li>
                            <a href="{{ $item['url'] }}" class="group flex items-center gap-3 rounded-xl px-2.5 py-2 transition hover:bg-white/70">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}" aria-hidden="true">
                                    <x-super-admin.icon :name="$item['icon']" class="size-4.5" />
                                </span>
                                <span class="min-w-0 grow">
                                    <span class="block text-sm font-semibold text-ink">{{ $item['label'] }}</span>
                                    <span class="block truncate text-xs text-ink-3">{{ $item['detail'] }}</span>
                                </span>
                                <span class="font-display text-lg font-semibold tabular-nums">{{ $item['count'] }}</span>
                                <x-icon name="arrow-right" class="size-4 text-ink-3 transition group-hover:translate-x-0.5 group-hover:text-ink" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-super-admin.card>
    </div>

    <div class="mt-3 grid grid-cols-1 gap-3 xl:grid-cols-12">
        <x-super-admin.card title="Recent activity" icon="clock" class="xl:col-span-7">
            <x-slot:actions>
                <x-super-admin.button :href="route('super-admin.activity.index')" variant="ghost" size="sm">Audit log<x-icon name="arrow-right" class="size-3.5" /></x-super-admin.button>
            </x-slot:actions>

            @include('super-admin.partials.activity-feed', ['entries' => $recentActivity])
        </x-super-admin.card>

        <x-super-admin.card title="Spending by category" icon="wallet" class="xl:col-span-5">
            @if ($expenseCategories->isEmpty())
                <x-super-admin.empty title="No expenses recorded" icon="wallet">Expenses recorded in the ledger appear here.</x-super-admin.empty>
            @else
                <x-super-admin.bar-list
                    caption="Expenses by category, last 12 months"
                    tone="series-2"
                    :items="$expenseCategories->map(fn (array $row) => ['label' => $row['category']->label(), 'value' => $row['total'], 'display' => $money($row['total'])])->all()"
                />
            @endif
        </x-super-admin.card>
    </div>
@endsection
