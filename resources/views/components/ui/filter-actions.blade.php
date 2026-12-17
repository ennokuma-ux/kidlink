@props(['reset', 'apply' => null, 'icon' => 'checkmark', 'size' => 'md'])

<div {{ $attributes->class('flex flex-wrap items-center gap-2') }} data-filter-actions>
    <x-ui.button type="submit" :size="$size" data-filter-apply>
        <x-icon :name="$icon" class="size-4" />{{ $apply ?? __('common.apply_filters') }}
    </x-ui.button>
    <x-ui.button :href="$reset" variant="secondary" :size="$size" data-filter-reset>
        <x-icon name="close-circle" class="size-4" />{{ __('common.reset_filters') }}
    </x-ui.button>
</div>
