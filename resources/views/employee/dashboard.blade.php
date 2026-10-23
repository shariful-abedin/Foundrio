@extends('layouts.panel', ['title' => 'Employee workspace'])

@section('content')
    <p class="eyebrow text-brass-deep">Employee workspace</p>
    <h1 class="heading-section mt-8">Welcome, {{ $user->name }}</h1>
    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-slate">
        You are signed in as an employee. Your workspace for assigned tasks, submissions and project updates is being prepared and will appear here.
    </p>

    <x-portal.account-summary :user="$user" class="mt-16" />
@endsection
