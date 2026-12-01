@php
    $theme = config('kidlink.theme');
    // Converts a six-digit hex color to channels for CSS opacity modifiers.
    $channels = static function (string $hex): string {
        return hexdec(substr($hex, 1, 2)).' '.hexdec(substr($hex, 3, 2)).' '.hexdec(substr($hex, 5, 2));
    };
@endphp
<style data-theme-tokens>
    :root {
        @foreach($theme['adult'] as $role => $hex)
            --kl-{{ $role }}: {{ $channels($hex) }};
        @endforeach
        @foreach($theme['identity'] as $role => $hex)
            --kl-identity-{{ $role }}: {{ $channels($hex) }};
        @endforeach
        @foreach($theme['topics'] as $topic => $hex)
            --kl-topic-{{ $topic }}: {{ $channels($hex) }};
        @endforeach
    }
    .theme-child {
        @foreach($theme['child'] as $role => $hex)
            --kl-{{ $role }}: {{ $channels($hex) }};
        @endforeach
    }
</style>
