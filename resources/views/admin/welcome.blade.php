@extends('layouts.panel', ['title' => 'Administration'])

@section('content')
    <p class="eyebrow text-brass-deep">Administration</p>
    <h1 class="heading-section mt-8">Welcome, {{ $user->name }}</h1>
    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-slate">
        You are signed in as an administrator. The administration panel for employees, tasks, projects, website content and the audit log is being prepared and will appear here.
    </p>

    <x-portal.account-summary :user="$user" class="mt-16" />
@endsection
