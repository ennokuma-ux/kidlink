@props(['student' => null, 'src' => null, 'alt' => null, 'size' => 'sm', 'mascotOnly' => false])

@php
    if ($student !== null) {
        $src ??= $mascotOnly
            ? asset(\App\Support\Mascot::path(\App\Support\Mascot::forSex($student->sex), 'main'))
            : route('children.photo', $student);
        $alt ??= __('profiling.avatar_alt', ['name' => $student->name]);
    }
@endphp

<img @if($src !== null) src="{{ $src }}" @endif alt="{{ $alt ?? '' }}" loading="lazy" decoding="async"
    {{ $attributes->class([
        'aspect-square shrink-0 rounded-xl border border-kl-border/40 bg-kl-surface-muted object-cover',
        'size-10' => $size === 'sm',
        'size-16' => $size === 'md',
        'size-32 sm:size-40' => $size === 'lg',
    ]) }}>
