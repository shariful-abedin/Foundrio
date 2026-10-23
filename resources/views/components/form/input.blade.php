@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
    // Error bag holding this field's message, e.g. Fortify's "updatePassword".
    'bag' => 'default',
    // Password fields get a show/hide control unless this is false.
    'toggle' => true,
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $hasToggle = $type === 'password' && $toggle;
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

<div class="grid gap-2">
    <label for="{{ $id }}" class="text-[0.7rem] font-medium tracking-[0.2em] text-steel uppercase">{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block h-13 w-full border border-ink/20 bg-white px-4 text-base text-ink transition-colors placeholder:text-concrete hover:border-ink/40 focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none',
                'aria-invalid:border-red-700 aria-invalid:focus:ring-red-700',
                'pr-20' => $hasToggle,
            ]) }}
        >

        @if ($hasToggle)
            <button
                type="button"
                class="absolute inset-y-0 right-0 flex items-center px-4 text-[0.68rem] font-medium tracking-[0.18em] text-slate uppercase transition-colors hover:text-ink focus-visible:-outline-offset-4"
                aria-controls="{{ $id }}"
                data-password-toggle
                hidden
            >
                <span data-password-toggle-label>Show</span><span class="sr-only"> password</span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm leading-relaxed text-slate">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="text-sm leading-relaxed text-red-700">{{ $error }}</p>
    @endif
</div>
