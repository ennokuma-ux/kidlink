@props([
    'title',
    'consequence',
    'verb',
    'trigger' => null,
    'triggerClass' => null,
    'icon' => null,
    'variant' => 'danger',
    'cancelLabel' => null,
    'typedVerb' => null,
    'action' => null,
    'method' => 'POST',
    'open' => false,
])

@php
    $dialogId = 'confirm-'.\Illuminate\Support\Str::uuid();
@endphp

<div {{ $attributes }} x-data="{ entered: '' }">
    <x-ui.button :variant="$variant" size="sm" :class="$triggerClass" x-ref="confirmTrigger" aria-haspopup="dialog"
        :aria-controls="$dialogId" @click="entered = ''; $refs.confirmDialog.showModal()">
        @if($icon)<x-icon :name="$icon" />@endif
        {{ $trigger ?? $verb }}
    </x-ui.button>
    <dialog id="{{ $dialogId }}" x-ref="confirmDialog" @close="$refs.confirmTrigger.focus()"
            @if($open) x-init="$el.showModal()" @endif
            aria-labelledby="{{ $dialogId }}-title" aria-describedby="{{ $dialogId }}-consequence"
            class="kl-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl border border-kl-border-soft bg-kl-surface p-5 text-kl-ink shadow-xl sm:p-7">
        <h2 id="{{ $dialogId }}-title" class="text-lg font-bold">{{ $title }}</h2>
        <p id="{{ $dialogId }}-consequence" class="mt-2 text-sm leading-relaxed text-kl-ink-muted">{{ $consequence }}</p>
        <form method="{{ $action ? 'POST' : 'dialog' }}" class="mt-4 space-y-4"
            @if($action) action="{{ $action }}" @else data-no-loader @endif
            @if($typedVerb) data-verb="{{ $typedVerb }}" @submit="if (entered.trim() !== $el.dataset.verb) $event.preventDefault()" @endif>
            @if($action)
                @csrf
                @if($method !== 'POST')
                    @method($method)
                @endif
            @endif
            {{ $slot }}
            @if($typedVerb)
                <x-ui.field name="confirm_verb" :id="$dialogId.'-verb'"
                    :label="__('design.type_to_confirm', ['verb' => $typedVerb])"
                    autocomplete="off" x-model="entered" required />
            @endif
            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.button variant="secondary" size="sm" autofocus @click="$refs.confirmDialog.close()">
                    {{ $cancelLabel ?? __('design.cancel') }}
                </x-ui.button>
                @if($typedVerb)
                    <x-ui.button type="submit" :variant="$variant" size="sm" ::disabled="entered.trim() !== $el.form.dataset.verb">
                        {{ $verb }}
                    </x-ui.button>
                @else
                    <x-ui.button type="submit" :variant="$variant" size="sm">{{ $verb }}</x-ui.button>
                @endif
            </div>
        </form>
    </dialog>
</div>
