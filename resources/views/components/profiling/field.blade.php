@props([
    'field', 'values' => [], 'prefix' => '', 'label' => null, 'as' => 'input',
    'namespace' => 'profiling', 'options' => [], 'placeholder' => null, 'required' => false, 'help' => null,
])

@php
    $key = $prefix === '' ? $field : $prefix.'.'.$field;
    $name = $prefix === '' ? $field : $prefix.'['.$field.']';
    $value = old($key, data_get($values, $field));
    $value = $value instanceof \BackedEnum ? $value->value : (is_bool($value) ? (int) $value : $value);
    $value = is_scalar($value) ? $value : null;
@endphp

<x-ui.field :name="$name" :error-key="$key" :label="$label ?? __($namespace.'.fields.'.$field)" :as="$as"
    :required="$required" :help="$help" :value="$as === 'input' ? $value : null" :attributes="$attributes">
    @if($as === 'select')
        <option value="">{{ $placeholder ?? __('profiling.placeholder') }}</option>
        @foreach($options as $optionKey => $option)
            @php
                $optionValue = $option instanceof \BackedEnum ? $option->value : $optionKey;
                $optionLabel = $option instanceof \BackedEnum ? $option->label() : $option;
            @endphp
            <option value="{{ $optionValue }}" @selected($value !== null && (string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    @elseif($as === 'textarea')
        {{ $value }}
    @endif
</x-ui.field>
