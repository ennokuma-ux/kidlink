@if($entries !== [])
    <ul class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
        @foreach($entries as ['term' => $term, 'status' => $status, 'dueBy' => $due])
            <li class="flex flex-wrap items-center gap-1.5">
                <span class="font-semibold">{{ $term->label() }}</span>
                <x-ui.badge :variant="$status->variant()">{{ $status->label() }}</x-ui.badge>
                @unless($status === \App\Modules\Eccd\Enums\DueStatus::NotEnrolled)
                    <span class="text-xs text-kl-ink-muted">{{ __('eccd_terms.due_on', ['date' => $due->toDateString()]) }}</span>
                @endunless
            </li>
        @endforeach
    </ul>
@endif
