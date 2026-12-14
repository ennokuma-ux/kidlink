@props(['caption', 'glyph' => null, 'glyphClass' => null, 'chipClass' => null])

<button type="button" {{ $attributes->class('kl-child-answer kl-focus') }} data-child-answer-tile data-child-answer-caption="{{ $caption }}">
    <span @class([$chipClass])><span @class(['kl-child-answer-glyph', $glyphClass]) data-child-answer-glyph>{{ $glyph }}</span></span>
</button>
