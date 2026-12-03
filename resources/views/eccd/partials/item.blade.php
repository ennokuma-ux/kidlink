<x-ui.card class="space-y-3 {{ $editable && $saved === null ? 'border-kl-accent/70' : '' }}">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <h4 class="max-w-prose flex-1 text-base font-semibold"><span class="tabular-nums">{{ $item->number }}.</span> {{ __('eccd_checklist.source_text', ['text' => $item->text]) }}</h4>
        @if($saved)
            <x-ui.badge :variant="match ($saved->mark) {
                \App\Modules\Eccd\Enums\Mark::Present, \App\Modules\Eccd\Enums\Mark::CreditedSkip => 'success',
                \App\Modules\Eccd\Enums\Mark::Absent => 'warning',
                default => 'neutral',
            }">{{ $saved->mark->label() }}</x-ui.badge>
        @endif
    </div>
    @if($item->parental_report_allowed || $item->must_be_elicited)
        <div class="flex flex-wrap gap-2">
            @if($item->parental_report_allowed)
                <x-ui.badge variant="info">{{ __('eccd_checklist.parent_report') }}</x-ui.badge>
            @endif
            @if($item->must_be_elicited)
                <x-ui.badge variant="warning">{{ __('eccd_checklist.must_observe') }}</x-ui.badge>
            @endif
        </div>
    @endif
    <details class="text-sm text-kl-ink-muted">
        <summary class="kl-focus cursor-pointer rounded-lg font-semibold text-kl-ink">{{ __('eccd_checklist.how_to') }}</summary>
        <dl class="mt-3 space-y-2 rounded-xl bg-kl-surface-muted p-3">
            @if($item->material)
                <div><dt class="font-semibold">{{ __('eccd_checklist.material') }}</dt><dd>{{ __('eccd_checklist.source_text', ['text' => $item->material]) }}</dd></div>
            @endif
            @if($item->procedure)
                <div><dt class="font-semibold">{{ __('eccd_checklist.procedure') }}</dt><dd>{{ __('eccd_checklist.source_text', ['text' => $item->procedure]) }}</dd></div>
            @endif
            <div>{{ __('eccd_checklist.source_page', ['page' => $item->source_page]) }}</div>
        </dl>
    </details>

    @if($saved?->comment)
        <p class="whitespace-pre-line text-sm text-kl-ink-muted">{{ $saved->comment }}</p>
    @endif

    @if($editable || $saved?->mark === \App\Modules\Eccd\Enums\Mark::Absent)
        <div class="flex flex-wrap items-start gap-2">
            @if($editable)
                <form method="POST" action="{{ route('eccd.evaluations.mark', [$evaluation, $item]) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="revision" value="{{ $evaluation->revision }}">
                    <input type="hidden" name="mark" value="present">
                    <x-ui.button type="submit" class="min-h-12" :variant="$saved?->mark === \App\Modules\Eccd\Enums\Mark::Present ? 'success' : 'secondary'" :aria-pressed="$saved?->mark === \App\Modules\Eccd\Enums\Mark::Present ? 'true' : 'false'">
                        <x-icon name="checkmark-circle" class="size-5" />{{ __('eccd_checklist.present') }}
                    </x-ui.button>
                </form>
            @endif
            <details class="max-w-full" @if((int) old('item_id') === $item->id && $errors->has('comment')) open @endif>
                <summary class="kl-button kl-focus inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border px-4 py-2.5 font-semibold {{ $saved?->mark === \App\Modules\Eccd\Enums\Mark::Absent ? 'border-transparent bg-kl-warning text-kl-surface hover:brightness-90' : 'border-kl-border bg-kl-surface hover:bg-kl-surface-muted' }}">
                    <x-icon name="remove-circle" class="size-5" />{{ __('eccd_checklist.'.($editable ? 'absent' : 'edit_comment')) }}
                </summary>
                <form method="POST" action="{{ route('eccd.evaluations.mark', [$evaluation, $item]) }}" class="mt-3 max-w-lg space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="revision" value="{{ $evaluation->revision }}">
                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                    <input type="hidden" name="mark" value="absent">
                    <x-ui.field name="comment" :id="'comment-'.$item->id" as="textarea" :label="__('eccd_checklist.comment')"
                        :help="__('eccd_checklist.comment_prompt')" :maxlength="config('kidlink.eccd.max_note_length')" rows="2" required>{{ (int) old('item_id') === $item->id ? old('comment') : $saved?->comment }}</x-ui.field>
                    <x-ui.button type="submit" variant="secondary">{{ __('eccd_checklist.save_absent') }}</x-ui.button>
                </form>
            </details>
            @if($undoable)
                @include('eccd.partials.undo')
            @endif
        </div>
    @endif
</x-ui.card>
