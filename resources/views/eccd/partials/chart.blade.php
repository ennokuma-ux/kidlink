{{-- Scaled domain colors come from the configured ECCD theme palette; long undated labels wrap onto two lines. --}}
@php
    $pointColors = [];
    $labelLines = [];
    foreach ($chart['columns'] as $column) {
        if (isset($column['color'])) {
            $pointColors[(string) $column['x']] = $column['color'];
        }
        $label = (string) $column['label'];
        $lines = [$label];
        if (! ($column['date'] ?? null) && mb_strlen($label) > config('kidlink.eccd.chart.label_wrap')) {
            $lines = explode("\n", wordwrap($label, (int) ceil(strlen($label) / 2), "\n"));
            $lines = count($lines) > 2 ? [$lines[0], implode(' ', array_slice($lines, 1))] : $lines;
        }
        $labelLines[(string) $column['x']] = $lines;
    }
@endphp
<div class="eccd-chart-scroll overflow-x-auto">
    <svg class="eccd-chart block w-full min-w-[36rem] text-kl-primary" viewBox="0 0 680 350" role="img" aria-label="{{ $chartLabel }}">
        <title>{{ $chartLabel }}</title>
        @foreach($chart['grid'] as $score => $y)
            <line x1="{{ $chart['left'] }}" y1="{{ $y }}" x2="{{ $chart['right'] }}" y2="{{ $y }}" stroke="currentColor" opacity=".16" />
            <text x="{{ $chart['left'] - 8 }}" y="{{ $y + 3 }}" text-anchor="end" font-size="11" fill="currentColor">{{ $score }}</text>
        @endforeach
        <line x1="{{ $chart['left'] }}" y1="{{ $chart['top'] }}" x2="{{ $chart['left'] }}" y2="{{ $chart['bottom'] }}" stroke="currentColor" />
        <line x1="{{ $chart['left'] }}" y1="{{ $chart['bottom'] }}" x2="{{ $chart['right'] }}" y2="{{ $chart['bottom'] }}" stroke="currentColor" />
        @foreach($chart['columns'] as $column)
            <line x1="{{ $column['x'] }}" y1="{{ $chart['top'] }}" x2="{{ $column['x'] }}" y2="{{ $chart['bottom'] }}" stroke="currentColor" opacity=".16" />
            <text x="{{ $column['x'] }}" y="{{ $chart['bottom'] + 17 }}" text-anchor="middle" font-size="10" fill="currentColor">@foreach($labelLines[(string) $column['x']] as $line)<tspan x="{{ $column['x'] }}" dy="{{ $loop->first ? 0 : 12 }}">{{ $line }}</tspan>@endforeach</text>
            @if($column['date'] ?? null)
                <text x="{{ $column['x'] }}" y="{{ $chart['bottom'] + 33 }}" text-anchor="middle" font-size="10" fill="currentColor">{{ $column['date'] }}</text>
            @endif
        @endforeach
        @if($bars ?? false)
            @foreach($chart['points'] as [$x, $y, $value])
                <rect x="{{ $x - 14 }}" y="{{ $y }}" width="28" height="{{ max(1, $chart['bottom'] - $y) }}" rx="4" fill="{{ $pointColors[(string) $x] ?? 'currentColor' }}">
                    <title>{{ $value }}</title>
                </rect>
                <text x="{{ $x }}" y="{{ $y - 5 }}" text-anchor="middle" font-size="11" fill="currentColor">{{ $value }}</text>
            @endforeach
        @else
            @foreach($chart['segments'] as [$from, $to])
                <line x1="{{ $from[0] }}" y1="{{ $from[1] }}" x2="{{ $to[0] }}" y2="{{ $to[1] }}" stroke="currentColor" stroke-width="2" />
            @endforeach
            @foreach($chart['points'] as [$x, $y, $value])
                <path d="M {{ $x - 4 }} {{ $y - 4 }} l 8 8 m -8 0 l 8 -8" stroke="{{ $pointColors[(string) $x] ?? 'currentColor' }}" stroke-width="3">
                    <title>{{ $value }}</title>
                </path>
            @endforeach
        @endif
    </svg>
</div>
