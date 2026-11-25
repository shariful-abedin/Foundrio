@props(['user'])

@if ($user->isBlocked())
    <x-super-admin.badge tone="danger" {{ $attributes }}>Blocked</x-super-admin.badge>
@elseif (! $user->is_active)
    <x-super-admin.badge tone="neutral" {{ $attributes }}>{{ $user->isAdmin() ? 'Disabled' : 'Inactive' }}</x-super-admin.badge>
@elseif ($user->mustChangePassword())
    <x-super-admin.badge tone="warning" {{ $attributes }}>Temporary password</x-super-admin.badge>
@else
    <x-super-admin.badge tone="success" {{ $attributes }}>Active</x-super-admin.badge>
@endif
