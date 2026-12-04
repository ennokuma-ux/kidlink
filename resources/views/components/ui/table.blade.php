@props(['columns', 'caption', 'isEmpty' => false])

<div {{ $attributes->class('min-w-0') }}>
    @if($isEmpty)
        {{ $empty ?? '' }}
    @else
        <table class="kl-table w-full text-left text-sm text-kl-ink" role="table">
            <caption class="sr-only">{{ $caption }}</caption>
            <thead class="bg-kl-surface-muted" role="rowgroup" data-table-head>
                <tr role="row">
                    @foreach($columns as $label)
                        <th scope="col" role="columnheader" class="font-semibold">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody role="rowgroup" data-table-body>
                {{ $slot }}
            </tbody>
        </table>
    @endif
</div>
