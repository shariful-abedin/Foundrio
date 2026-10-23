@extends('layouts.panel', ['title' => 'My account'])

@section('content')
    <p class="eyebrow text-brass-deep">My account</p>
    <h1 class="heading-section mt-8">Welcome, {{ $user->name }}</h1>
    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-slate">
        Manage your {{ config('site.name') }} account and keep your sign-in details secure.
    </p>

    <x-portal.account-summary :user="$user" class="mt-16" />
@endsection
