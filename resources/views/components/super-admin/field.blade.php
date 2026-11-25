@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    // Password fields get a show/hide control unless this is false.
    'toggle' => true,
])

@php
    $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($errorKey);
    $hasToggle = $type === 'password' && $toggle;
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

<div class="grid content-start gap-1.5">
    <label for="{{ $id }}" class="text-sm font-medium text-ink-2">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type !== 'password' && $type !== 'file') value="{{ old($errorKey, $value) }}" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block h-11 w-full rounded-xl border border-line-strong bg-white/85 px-3.5 text-[0.95rem] text-ink shadow-[inset_0_1px_2px_rgb(22_27_38/0.04)] transition placeholder:text-ink-3/70 hover:border-ink/25 focus:border-accent focus:bg-white focus:ring-3 focus:ring-accent/15 focus:outline-none aria-invalid:border-danger aria-invalid:focus:ring-danger/15',
                'file:mr-3 file:h-full file:cursor-pointer file:border-0 file:bg-accent-soft file:px-3 file:text-sm file:font-semibold file:text-accent-strong cursor-pointer p-0 pr-3' => $type === 'file',
                'pr-16' => $hasToggle,
            ]) }}
        >

        @if ($hasToggle)
            <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-xs font-semibold text-ink-3 transition hover:text-ink" aria-controls="{{ $id }}" data-password-toggle hidden>
                <span data-password-toggle-label>Show</span><span class="sr-only"> password</span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-relaxed text-ink-3">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="text-xs leading-relaxed font-medium text-danger">{{ $error }}</p>
    @endif
</div>
