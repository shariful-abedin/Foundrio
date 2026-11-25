@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

<div class="grid content-start gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-2">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except('id')->class('block min-h-24 w-full rounded-xl border border-line-strong bg-white/85 px-3.5 py-2.5 text-[0.95rem] leading-relaxed text-ink shadow-[inset_0_1px_2px_rgb(22_27_38/0.04)] transition placeholder:text-ink-3/70 hover:border-ink/25 focus:border-accent focus:bg-white focus:ring-3 focus:ring-accent/15 focus:outline-none aria-invalid:border-danger') }}
    >{{ old($name, $value) }}</textarea>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-relaxed text-ink-3">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="text-xs leading-relaxed font-medium text-danger">{{ $error }}</p>
    @endif
</div>
