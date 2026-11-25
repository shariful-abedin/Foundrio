@props([
    'name',
    'label',
    'checked' => false,
    'value' => '1',
    'hint' => null,
    // "switch" renders a toggle; "box" a plain checkbox (used for confirmations).
    'style' => 'box',
    // Sends "0" when unticked, for boolean settings.
    'withHidden' => false,
])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['_', '', '_'], $name.($style === 'switch' ? '' : '_'.$value)));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($errorKey);
    // Only this field's own old input overrides the given state, so an error in another form on the page changes nothing here.
    $oldValue = old($errorKey);
    $isChecked = $oldValue === null ? $checked : (bool) $oldValue;
@endphp

<div {{ $attributes->only('class')->class(['grid gap-1']) }}>
    <label for="{{ $id }}" @class([
        'flex cursor-pointer items-start gap-3',
        'justify-between' => $style === 'switch',
    ])>
        @if ($style === 'switch')
            <span class="min-w-0">
                <span class="block text-sm font-medium text-ink">{{ $label }}</span>
                @if ($hint)
                    <span class="mt-0.5 block text-xs leading-relaxed text-ink-3">{{ $hint }}</span>
                @endif
            </span>
        @endif

        @if ($withHidden)
            <input type="hidden" name="{{ $name }}" value="0">
        @endif
        <input
            id="{{ $id }}"
            type="checkbox"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($isChecked)
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except(['class', 'id'])->class([
                'sa-switch mt-0.5' => $style === 'switch',
                'mt-0.5 size-4 shrink-0 cursor-pointer rounded border-line-strong accent-[#87652c]' => $style !== 'switch',
            ]) }}
        >

        @if ($style !== 'switch')
            <span class="min-w-0 text-sm leading-relaxed text-ink-2">
                {{ $label }}
                @if ($hint)
                    <span class="mt-0.5 block text-xs text-ink-3">{{ $hint }}</span>
                @endif
            </span>
        @endif
    </label>

    @if ($error)
        <p id="{{ $id }}-error" class="text-xs leading-relaxed font-medium text-danger">{{ $error }}</p>
    @endif
</div>
