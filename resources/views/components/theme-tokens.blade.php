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
        @foreach($theme['brand'] as $role => $hex)
            --kl-brand-{{ $role }}: {{ $channels($hex) }};
        @endforeach
        @foreach($theme['topics'] as $topic => $hex)
            --kl-topic-{{ $topic }}: {{ $channels($hex) }};
        @endforeach
    }
    @foreach(config('kidlink.records.colors.attendance') as $status => $token)
        .kl-attendance-{{ strtolower($status) }} {
            @php($hasSurface = str_ends_with($token, '-surface'))
            --kl-mark-color: var(--kl-{{ $hasSurface ? substr($token, 0, -8) : $token }});
            @if($hasSurface)
                --kl-mark-surface: var(--kl-{{ $token }});
                --kl-mark-checked-ink: var(--kl-mark-color);
            @endif
        }
    @endforeach
    @foreach(config('kidlink.games.topic_themes') as $topic => $tokens)
        .kl-child-topic-{{ $topic }} {
            --kl-child-topic-border: var(--kl-{{ $tokens['border'] }});
            --kl-child-topic-surface: var(--kl-{{ $tokens['surface'] }});
            --kl-child-topic-ink: var(--kl-{{ $tokens['ink'] }});
        }
    @endforeach
    .theme-child {
        @foreach($theme['child'] as $role => $hex)
            --kl-{{ $role }}: {{ $channels($hex) }};
        @endforeach
    }
</style>
