@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'bag' => 'default',
    // "light" for paper surfaces (sign-in screens), "dark" for ink surfaces (public site).
    'tone' => 'light',
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $isDark = $tone === 'dark';
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

{{-- content-start keeps the label and textarea at the top when a neighbouring field makes the row taller. --}}
<div class="grid content-start gap-2">
    <label for="{{ $id }}" @class(['text-[0.7rem] font-medium tracking-[0.2em] uppercase admin:text-sm admin:tracking-normal admin:normal-case', 'text-steel' => ! $isDark, 'text-paper/65 admin:text-paper/85' => $isDark])>{{ $label }}</label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class([
            'block min-h-40 w-full resize-y border px-4 py-3.5 text-base leading-relaxed transition-colors focus:ring-1 focus:outline-none admin:rounded-lg admin:px-3.5 admin:py-3 admin:text-[0.95rem] admin:scheme-light',
            'border-ink/20 bg-white text-ink placeholder:text-concrete hover:border-ink/40 focus:border-ink focus:ring-ink aria-invalid:border-red-700 aria-invalid:focus:ring-red-700' => ! $isDark,
            'border-paper/15 bg-paper/4 text-paper scheme-dark placeholder:text-paper/50 hover:border-paper/35 focus:border-brass focus:ring-brass aria-invalid:border-red-400 aria-invalid:focus:ring-red-400 admin:border-paper/15 admin:bg-charcoal admin:shadow-card' => $isDark,
        ]) }}
    >{{ $value }}</textarea>

    @if ($hint)
        <p id="{{ $id }}-hint" @class(['text-sm leading-relaxed', 'text-slate' => ! $isDark, 'text-paper/55' => $isDark])>{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" @class(['text-sm leading-relaxed', 'text-red-700' => ! $isDark, 'text-red-300' => $isDark])>{{ $error }}</p>
    @endif
</div>
