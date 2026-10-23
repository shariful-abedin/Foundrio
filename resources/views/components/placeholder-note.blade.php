@props(['tone' => 'light'])

{{-- Discloses preview content that is not yet verified company information. --}}
<p {{ $attributes->class([
    'flex items-start gap-2 text-xs leading-relaxed',
    'text-slate' => $tone !== 'dark',
    'text-paper/60' => $tone === 'dark',
]) }}>
    <x-icon name="info" class="mt-px size-3.5 shrink-0" />
    <span>{{ $slot }}</span>
</p>
