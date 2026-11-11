@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
    // Error bag holding this field's message, e.g. Fortify's "updatePassword".
    'bag' => 'default',
    // Password fields get a show/hide control unless this is false.
    'toggle' => true,
    // "light" for paper surfaces (sign-in screens), "dark" for ink surfaces (public site).
    'tone' => 'light',
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $hasToggle = $type === 'password' && $toggle;
    $isDark = $tone === 'dark';
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

{{-- content-start keeps the label and input at the top when a neighbouring field (with a hint or error)
     makes the row taller; stretching pushed the input down and moved the show/hide control off it. --}}
<div class="grid content-start gap-2">
    <label for="{{ $id }}" @class(['text-[0.7rem] font-medium tracking-[0.2em] uppercase admin:text-sm admin:tracking-normal admin:normal-case', 'text-steel' => ! $isDark, 'text-paper/65 admin:text-paper/85' => $isDark])>{{ $label }}</label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block h-13 w-full border px-4 text-base transition-colors focus:ring-1 focus:outline-none admin:h-11 admin:rounded-lg admin:px-3.5 admin:text-[0.95rem] admin:scheme-light',
                'border-ink/20 bg-white text-ink placeholder:text-concrete hover:border-ink/40 focus:border-ink focus:ring-ink aria-invalid:border-red-700 aria-invalid:focus:ring-red-700' => ! $isDark,
                'border-paper/15 bg-paper/4 text-paper scheme-dark placeholder:text-paper/50 hover:border-paper/35 focus:border-brass focus:ring-brass aria-invalid:border-red-400 aria-invalid:focus:ring-red-400 admin:border-paper/15 admin:bg-charcoal admin:shadow-card' => $isDark,
                'pr-20' => $hasToggle,
            ]) }}
        >

        @if ($hasToggle)
            <button
                type="button"
                @class([
                    'absolute inset-y-0 right-0 flex items-center px-4 text-[0.68rem] font-medium tracking-[0.18em] uppercase transition-colors focus-visible:-outline-offset-4 admin:text-xs admin:font-semibold admin:tracking-normal admin:normal-case',
                    'text-slate hover:text-ink' => ! $isDark,
                    'text-paper/65 hover:text-paper' => $isDark,
                ])
                aria-controls="{{ $id }}"
                data-password-toggle
                hidden
            >
                <span data-password-toggle-label>Show</span><span class="sr-only"> password</span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" @class(['text-sm leading-relaxed', 'text-slate' => ! $isDark, 'text-paper/55' => $isDark])>{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" @class(['text-sm leading-relaxed', 'text-red-700' => ! $isDark, 'text-red-300' => $isDark])>{{ $error }}</p>
    @endif
</div>
