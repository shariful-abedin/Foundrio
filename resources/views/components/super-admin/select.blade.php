@props([
    'name',
    'label',
    // Choices as value => label, or label => [value => label] for option groups.
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'hint' => null,
    // Hide the label visually (for compact filter bars); it stays for screen readers.
    'compact' => false,
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $current = (string) old($name, $selected);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

<div class="grid content-start gap-1.5">
    <label for="{{ $id }}" @class(['text-sm font-medium text-ink-2', 'sr-only' => $compact])>{{ $label }}</label>

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block w-full cursor-pointer appearance-none rounded-xl border border-line-strong bg-white/85 pr-9 pl-3.5 text-ink shadow-[inset_0_1px_2px_rgb(22_27_38/0.04)] transition hover:border-ink/25 focus:border-accent focus:bg-white focus:ring-3 focus:ring-accent/15 focus:outline-none aria-invalid:border-danger',
                'h-11 text-[0.95rem]' => ! $compact,
                'h-10 text-sm' => $compact,
            ]) }}
        >
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $value => $optionLabel)
                @if (is_array($optionLabel))
                    <optgroup label="{{ $value }}">
                        @foreach ($optionLabel as $groupValue => $groupLabel)
                            <option value="{{ $groupValue }}" @selected((string) $groupValue === $current)>{{ $groupLabel }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $value }}" @selected((string) $value === $current)>{{ $optionLabel }}</option>
                @endif
            @endforeach
        </select>
        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-3" />
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-relaxed text-ink-3">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="text-xs leading-relaxed font-medium text-danger">{{ $error }}</p>
    @endif
</div>
