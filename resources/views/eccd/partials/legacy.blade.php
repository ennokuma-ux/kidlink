@if($legacy->total() > 0)
    <x-ui.card>
        <details @if($legacy->currentPage() > 1) open @endif>
            <summary class="kl-focus cursor-pointer rounded-lg text-base font-semibold">{{ __('eccd_checklist.legacy') }}</summary>
            <div class="mt-4 overflow-x-auto">
                <x-ui.table :caption="__('eccd_checklist.legacy')" :columns="[__('eccd_checklist.domain'), __('eccd_checklist.observation'), __('eccd_checklist.status'), __('eccd_checklist.date')]">
                    @foreach($legacy as $row)
                        <tr>
                            <x-ui.table-cell :label="__('eccd_checklist.domain')">{{ $row->domain }}</x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.observation')">
                                {{ $row->indicator }}
                                @if(($showLegacyNotes ?? true) && $row->notes)
                                    <p class="mt-1 text-kl-ink-muted">{{ $row->notes }}</p>
                                @endif
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.status')">{{ match ($row->status) {
                                'Achieved' => __('parent_ui.status_achieved'),
                                'In Progress' => __('parent_ui.status_in_progress'),
                                default => __('parent_ui.status_not_yet'),
                            } }}</x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.date')">{{ $row->assessed_at?->toDateString() ?? __('eccd_checklist.unknown') }}</x-ui.table-cell>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
            <x-school-year.pagination :paginator="$legacy" />
        </details>
    </x-ui.card>
@endif
