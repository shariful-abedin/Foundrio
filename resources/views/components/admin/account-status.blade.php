@props([
    // Whether the staff account can sign in (users.is_active).
    'active',
])

{{-- Account access as a badge, matching x-admin.status-badge in the admin panel. --}}
<span {{ $attributes->class([
    'inline-flex items-center gap-2 rounded-full border px-2.5 py-1 text-xs font-medium whitespace-nowrap',
    'border-emerald-300/30 bg-emerald-300/10 text-emerald-200' => $active,
    'border-red-300/30 bg-red-400/10 text-red-200' => ! $active,
]) }}>
    <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    {{ $active ? 'Active' : 'Deactivated' }}
</span>
