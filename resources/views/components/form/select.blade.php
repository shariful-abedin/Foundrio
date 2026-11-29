@props([
    'name',
    'label',
    // Choices as value => label, or group label => [value => label] for option groups.
    'options' => [],
    'selected' => null,
    // Shown as an empty first choice; with `required`, the browser asks for a real one.
    'placeholder' => null,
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

{{-- content-start keeps the label and select at the top when a neighbouring field makes the row taller. --}}
<div class="grid content-start gap-2">
    <label for="{{ $id }}" @class(['text-[0.7rem] font-medium tracking-[0.2em] uppercase admin:text-sm admin:tracking-normal admin:normal-case', 'text-steel' => ! $isDark, 'text-paper/65 admin:text-paper/85' => $isDark])>{{ $label }}</label>

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->except('id')->class([
                'block h-13 w-full cursor-pointer appearance-none border pr-12 pl-4 text-base transition-colors focus:ring-1 focus:outline-none admin:h-11 admin:rounded-lg admin:pr-9 admin:pl-3.5 admin:text-[0.95rem] admin:scheme-light',
                'border-ink/20 bg-white text-ink hover:border-ink/40 focus:border-ink focus:ring-ink aria-invalid:border-red-700 aria-invalid:focus:ring-red-700' => ! $isDark,
                'border-paper/15 bg-paper/4 text-paper scheme-dark hover:border-paper/35 focus:border-brass focus:ring-brass aria-invalid:border-red-400 aria-invalid:focus:ring-red-400 [&_option]:bg-charcoal [&_option]:text-paper admin:border-paper/15 admin:bg-charcoal admin:shadow-card' => $isDark,
            ]) }}
        >
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $value => $optionLabel)
                @if (is_array($optionLabel))
                    <optgroup label="{{ $value }}">
                        @foreach ($optionLabel as $groupValue => $groupLabel)
                            <option value="{{ $groupValue }}" @selected((string) $groupValue === (string) $selected)>{{ $groupLabel }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $value }}" @selected((string) $value === (string) $selected)>{{ $optionLabel }}</option>
                @endif
            @endforeach
        </select>

        <x-icon name="chevron-down" @class(['pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 admin:right-3', 'text-slate' => ! $isDark, 'text-brass' => $isDark]) />
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" @class(['text-sm leading-relaxed', 'text-slate' => ! $isDark, 'text-paper/55' => $isDark])>{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" @class(['text-sm leading-relaxed', 'text-red-700' => ! $isDark, 'text-red-300' => $isDark])>{{ $error }}</p>
    @endif
</div>
