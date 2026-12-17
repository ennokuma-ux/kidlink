@props(['facts', 'namespace' => 'profiling'])

<dl {{ $attributes->class('grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3') }}>
    @foreach($facts as $key => $value)
        <div class="min-w-0 border-b border-kl-border-soft pb-2">
            <dt class="text-sm font-semibold text-kl-ink-muted">{{ __($namespace.'.fields.'.$key) }}</dt>
            <dd class="mt-0.5 whitespace-pre-line break-words text-kl-ink">{{ filled($value) ? $value : __('profiling.unspecified') }}</dd>
        </div>
    @endforeach
</dl>
