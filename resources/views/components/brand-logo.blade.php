@props(['size' => 'h-12'])

<img src="{{ asset('assets/images/kidlink-logo.png') }}" width="512" height="404" alt="KidLink"
    {{ $attributes->class(['block w-auto shrink-0 object-contain', $size]) }}>
