@props([
    'name',
    'label',
    'as' => 'input',
    'id' => null,
    'help' => null,
    'tooltip' => null,
    'required' => false,
    'errorBag' => 'default',
    'errorKey' => null,
    'passwordToggle' => false,
])

@php
    $id ??= 'field-'.\Illuminate\Support\Str::slug($name);
    $error = isset($errors) ? $errors->getBag($errorBag)->first($errorKey ?? $name) : '';
    if (is_array($attributes->get('value'))) {
        $attributes = $attributes->except('value');
    }
    $describedBy = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $help ? $id.'-help' : null,
        $tooltip ? $id.'-tip' : null,
        $error ? $id.'-error' : null,
    ])));
    $controlAttributes = $attributes->except('aria-describedby')->merge([
        'id' => $id,
        'name' => $name,
        'required' => $required,
        'aria-describedby' => $describedBy ?: null,
        'aria-invalid' => $error ? 'true' : null,
    ]);
@endphp

<div class="space-y-1.5">
    <div class="flex flex-wrap items-center gap-2">
        <label for="{{ $id }}" class="text-sm font-semibold text-kl-ink-muted">
            {{ $label }}
            @if($required)
                <span class="text-kl-danger" aria-hidden="true">*</span>
            @endif
        </label>
        @if($tooltip)
            <details class="relative">
                <summary class="kl-touch kl-focus kl-disclosure inline-flex cursor-pointer items-center justify-center rounded-full border border-kl-border text-base font-bold text-kl-info hover:bg-kl-surface-muted"
                         aria-label="{{ __('design.help_for', ['field' => $label]) }}">?</summary>
                <p id="{{ $id }}-tip" class="absolute left-0 z-20 mt-2 w-52 max-w-[55vw] rounded-xl border border-kl-border bg-kl-surface p-3 text-sm text-kl-ink shadow-md">
                    {{ $tooltip }}
                </p>
            </details>
        @endif
    </div>
    @if($help)
        <p id="{{ $id }}-help" class="text-sm text-kl-ink-muted">{{ $help }}</p>
    @endif
    {{-- Explicit components, not x-dynamic-component: it cannot compile Alpine attributes such as @input.debounce. --}}
    @switch($as)
        @case('select')
            <x-ui.select :attributes="$controlAttributes">{{ $slot }}</x-ui.select>
            @break
        @case('textarea')
            <x-ui.textarea :attributes="$controlAttributes">{{ $slot }}</x-ui.textarea>
            @break
        @default
            @if($passwordToggle)
                <x-ui.password-input :attributes="$controlAttributes->except('type')" />
            @else
                <x-ui.input :attributes="$controlAttributes" />
            @endif
    @endswitch
    @if($error)
        <p id="{{ $id }}-error" class="text-sm font-semibold text-kl-danger">{{ $error }}</p>
    @endif
</div>
