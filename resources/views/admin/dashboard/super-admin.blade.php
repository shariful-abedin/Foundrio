@use('App\Enums\TaskStatus')
@use('Illuminate\Support\Number')

@php
    $money = fn (string|float $amount): string => Number::currency((float) $amount, 'BDT');
    $isInDeficit = (float) $finances['balance'] < 0;
@endphp

@extends('layouts.workspace', ['title' => 'Dashboard'])

@section('content')
    <x-workspace.page-header eyebrow="Super Admin" :title="'Welcome, '.$user->name" description="The whole company at a glance: people, projects, tasks and finances.">
        <x-slot:meta>
            <p class="mt-3 inline-flex items-center gap-2 text-sm text-paper/55 admin:mt-2">
                <x-icon name="calendar" class="size-4 text-brass" />{{ now()->format('l, j F Y') }}
            </p>
        </x-slot:meta>
        <x-slot:actions>
            <x-workspace.action :href="route('admin.employees.create')" icon="plus" variant="outline">Add employee</x-workspace.action>
            <x-workspace.action :href="route('admin.admins.create')" icon="plus" variant="outline">Add admin</x-workspace.action>
            <x-workspace.action :href="route('admin.finance.create')" icon="plus">Record transaction</x-workspace.action>
        </x-slot:actions>
    </x-workspace.page-header>

    @include('admin.dashboard.partials.attention')

    <section class="mt-10" aria-labelledby="company-figures-title">
        <h2 id="company-figures-title" class="text-base font-semibold text-paper">Company at a glance</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li><x-workspace.stat label="Total employees" :value="$employeeCount" :note="$activeEmployeeCount.' active'" icon="users" tone="info" :href="route('admin.employees.index')" /></li>
            <li><x-workspace.stat label="Total admins" :value="$adminCount" note="Administrator accounts" icon="shield" :href="route('admin.admins.index')" /></li>
            <li><x-workspace.stat label="Active projects" :value="$projectSummary['ongoing']" :note="$projectSummary['pending'].' pending start'" icon="folder" :href="route('admin.projects.index')" /></li>
            <li><x-workspace.stat label="Completed projects" :value="$projectSummary['completed']" :note="$projectSummary['total'].' projects in total'" icon="quality" tone="success" :href="route('admin.projects.index', ['status' => 'completed'])" /></li>
            <li><x-workspace.stat label="Pending tasks" :value="$taskSummary['open']" :note="$taskSummary['overdue'].' overdue · '.$taskSummary['in_progress'].' in progress'" icon="tasks" tone="warning" :href="route('admin.tasks.index')" :alert="$taskSummary['overdue'] > 0" /></li>
            <li><x-workspace.stat label="Completed tasks" :value="$taskSummary['done']" :note="$taskSummary['total'].' tasks in total'" icon="check-square" tone="success" :href="route('admin.tasks.index', ['status' => TaskStatus::Completed->value])" /></li>
            <li><x-workspace.stat label="Total revenue" :value="$money($finances['revenue'])" note="All recorded income" icon="wallet" tone="success" :href="route('admin.finance.index', ['type' => 'revenue'])" /></li>
            <li><x-workspace.stat label="Total expenses" :value="$money($finances['expenses'])" note="All recorded spending" icon="wallet" tone="warning" :href="route('admin.finance.index', ['type' => 'expense'])" /></li>
            <li><x-workspace.stat label="Company balance" :value="$money($finances['balance'])" :note="$isInDeficit ? 'Expenses exceed revenue' : 'Revenue minus expenses'" icon="chart" tone="info" :href="route('admin.finance.index')" :alert="$isInDeficit" /></li>
        </ul>
    </section>

    <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-12 xl:items-start">
        <x-workspace.panel title="Revenue and expenses, last six months" class="xl:col-span-8">
            <x-slot:actions>
                <a href="{{ route('admin.reports.index') }}#finance" class="link-arrow text-paper/70 transition-colors hover:text-paper">
                    <span>Full report</span>
                    <x-icon name="arrow-right" class="size-4 text-brass" />
                </a>
            </x-slot:actions>

            <x-chart.columns
                caption="Revenue and expenses per month for the last six months"
                :currency="true"
                :series="[
                    ['key' => 'revenue', 'label' => 'Revenue', 'class' => 'fill-series-1'],
                    ['key' => 'expenses', 'label' => 'Expenses', 'class' => 'fill-series-2'],
                ]"
                :rows="$monthlyFinancials->all()"
            />
        </x-workspace.panel>

        <x-workspace.panel title="Tasks by status" class="xl:col-span-4">
            <x-chart.bars
                caption="Number of tasks in each status"
                :items="collect($tasksByStatus)->mapWithKeys(fn ($count, $status) => [TaskStatus::from($status)->label() => $count])->all()"
            />
        </x-workspace.panel>
    </div>

    {{-- Full width with entries in two columns, so it no longer leaves a gap beside the chart. --}}
    <x-workspace.panel title="Recent activity" class="mt-8">
        <x-slot:actions>
            <a href="{{ route('admin.activity.index') }}" class="link-arrow text-paper/70 transition-colors hover:text-paper">
                <span>Activity log</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        </x-slot:actions>
        <x-workspace.activity-list :entries="$recentActivity" class="gap-x-10 md:grid-cols-2" />
    </x-workspace.panel>

    <section class="mt-14" aria-labelledby="deadlines-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="deadlines-title" class="font-display text-xl font-semibold tracking-tight">Upcoming deadlines</h2>
            <a href="{{ route('admin.tasks.index', ['overdue' => 1]) }}" class="link-arrow text-paper/75 transition-colors hover:text-paper">
                <span>Overdue tasks</span>
                <x-icon name="arrow-right" class="size-4 text-brass" />
            </a>
        </div>
        @if ($upcomingTasks->isEmpty())
            <x-workspace.empty icon="tasks" title="No open tasks" class="mt-6">Tasks assigned to employees will appear here, nearest deadline first.</x-workspace.empty>
        @else
            <x-workspace.task-table :tasks="$upcomingTasks" route="admin.tasks.show" caption="Open tasks, nearest deadline first" class="mt-6" />
        @endif
    </section>

    @include('admin.dashboard.partials.inquiries')
@endsection
