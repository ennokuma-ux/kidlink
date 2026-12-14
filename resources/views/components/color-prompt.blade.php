@props(['prompt' => 'find'])

<button type="button" id="color-prompt" data-allow-repeat
    class="kl-focus min-h-12 rounded-xl border border-kl-border bg-kl-surface px-4 font-bold text-kl-primary"
    data-template="{{ __('colors.'.$prompt) }}" data-ready="{{ __('colors.ready') }}" data-language="{{ str_replace('_', '-', app()->getLocale()) }}">
    <i class="ico ico-megaphone" aria-hidden="true"></i> {{ __('colors.read_prompt') }}
</button>
<script src="{{ \App\Support\Asset::v('js/kidlink-colors.js') }}"></script>
