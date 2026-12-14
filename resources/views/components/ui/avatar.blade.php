@props(['student' => null, 'src' => null, 'alt' => null, 'size' => 'sm', 'mascotOnly' => false, 'initials' => null])

@php
    if ($student !== null) {
        $src ??= $mascotOnly
            ? asset(\App\Support\Mascot::path(\App\Support\Mascot::forSex($student->sex), 'main'))
            : route('children.photo', $student);
        $alt ??= __('profiling.avatar_alt', ['name' => $student->name]);
    }

    $appearance = [
        'aspect-square shrink-0 rounded-full border border-kl-border-soft object-cover',
        'size-10' => $size === 'sm',
        'size-16' => $size === 'md',
        'size-32 sm:size-40' => $size === 'lg',
    ];
@endphp

@if($initials !== null && $src === null && ! $attributes->has('x-bind:src') && ! $attributes->has(':src'))
    <span aria-hidden="true" {{ $attributes->class($appearance)->class('inline-grid place-items-center bg-kl-info-container font-semibold text-kl-on-info-container') }}>{{ $initials }}</span>
@else
    <img @if($src !== null) src="{{ $src }}" @endif alt="{{ $alt ?? '' }}" loading="lazy" decoding="async" {{ $attributes->class($appearance)->class('bg-kl-surface-muted') }}>
@endif
