@props(['groups', 'namespace' => 'profiling'])

<div {{ $attributes->class('divide-y divide-kl-border') }} data-fact-groups>
    @foreach($groups as $key => $facts)
        @continue(empty($facts))
        <section class="py-5 first:pt-0 last:pb-0" aria-labelledby="fact-group-{{ $key }}-{{ $loop->index }}">
            <h3 id="fact-group-{{ $key }}-{{ $loop->index }}" class="mb-3 text-sm font-bold uppercase tracking-wide text-kl-primary">{{ __('profiling.fact_groups.'.$key) }}</h3>
            <x-profiling.facts :facts="$facts" :namespace="$namespace" />
        </section>
    @endforeach
</div>
