<header class="space-y-1 text-center">
    <p class="font-semibold">{{ $settings['center_name'] }}</p>
    @if($location = implode(', ', array_filter([$settings['barangay'], $settings['municipality'], $settings['province'], $settings['region']])))
        <p class="text-sm text-kl-ink-muted">{{ $location }}</p>
    @endif
    <h2 class="text-xl font-bold">{{ $heading }}</h2>
    <p>{{ $section?->display_name ?? __('hardening.unplaced') }} @if($section) | {{ $section->schoolYear->label }} @endif | {{ $period }}</p>
</header>
