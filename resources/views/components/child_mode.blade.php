@php
    $manageAccountsUrl = match (auth()->user()->role) {
        'teacher' => route('teacher.accounts.index'),
        'parent' => route('parent.dashboard'),
        default => null,
    };
@endphp

<div x-data="kidlinkChildPicker" data-accounts-url="{{ route('child-mode.accounts') }}">
    <x-ui.button variant="warning" size="sm" x-ref="pickerTrigger" aria-haspopup="dialog"
        :aria-label="__('child.mode')"
        aria-controls="child-mode-picker" @click="openPicker()">
        <x-icon name="game-controller" class="text-lg" />
        <span class="sr-only xl:not-sr-only">{{ __('child.mode') }}</span>
    </x-ui.button>

    {{-- The padding sits on an inner wrapper so a click that lands on the dialog itself is a backdrop click. --}}
    <dialog id="child-mode-picker" x-ref="picker" @close="finishPicker()" @click.self="$refs.picker.close()" role="dialog" aria-modal="true"
        class="theme-child kl-dialog m-auto w-[calc(100%-2rem)] max-w-lg rounded-3xl border border-kl-border bg-kl-surface p-0 text-kl-ink shadow-xl"
        aria-labelledby="child-picker-title">
        <div class="p-4 sm:p-6">
        <div class="flex items-center justify-between gap-2 border-b border-kl-border-soft pb-3">
            <h2 id="child-picker-title" class="text-xl font-bold">{{ __('child.choose_title') }}</h2>
            <x-ui.button variant="ghost" size="sm" :aria-label="__('child.close')" @click="$refs.picker.close()">
                <span aria-hidden="true" class="text-2xl">&times;</span>
            </x-ui.button>
        </div>

        <div class="mt-4">
            <x-ui.field name="q" id="child-picker-search" :label="__('child.search_aria')" type="search"
                :placeholder="__('child.search_placeholder')" :maxlength="config('kidlink.ui.child_picker_query_limit')" autocomplete="off" autofocus
                x-model="search" @input.debounce.250ms="loadPage(1)" />
        </div>

        <p class="my-2 text-sm text-kl-ink-muted" role="status"
           x-text="loading || loadedSearch !== search.trim() ? @js(__('design.child_picker_loading')) : summary"></p>

        <div x-show="failed" class="space-y-2">
            <x-ui.alert variant="danger">{{ __('design.child_picker_error') }}</x-ui.alert>
            <x-ui.button variant="secondary" size="sm" @click="loadPage(requestedPage)">{{ __('design.retry') }}</x-ui.button>
        </div>

        <div x-show="!loading && !failed && loadedSearch === search.trim()">
            <div class="grid max-h-80 gap-2 overflow-y-auto p-1.5">
                <template x-for="account in accounts" :key="account.id">
                    <form method="POST" :action="account.url" @submit="rememberEntry()">
                        @csrf
                        <button type="submit" class="kl-touch kl-focus flex w-full items-center gap-3 rounded-2xl border border-kl-border-soft bg-kl-background px-3 text-left hover:bg-kl-info-container">
                            <x-ui.avatar x-bind:src="account.photo_url" x-bind:alt="account.photo_alt" />
                            <span class="min-w-0 flex-1 py-2">
                                <span class="block break-words font-semibold" x-text="account.name"></span>
                                <span class="block text-sm text-kl-ink-muted" x-text="account.class_name || @js(__('child.no_section'))"></span>
                            </span>
                            <x-icon name="game-controller" class="shrink-0 text-lg text-kl-primary" />
                            <span class="sr-only">{{ __('child.play') }}</span>
                        </button>
                    </form>
                </template>
            </div>

            <div x-show="accounts.length === 0" class="space-y-2 py-3 text-kl-ink-muted">
                <p x-show="search.trim()" class="text-sm">{{ __('child.no_match') }}</p>
                <p x-show="!search.trim()" class="text-sm">{{ __('child.empty_title') }}</p>
                @if($manageAccountsUrl)
                    <x-ui.button x-show="!search.trim()" variant="secondary" size="sm" :href="$manageAccountsUrl">{{ __('child.manage_accounts') }}</x-ui.button>
                @endif
            </div>

            <div x-show="lastPage > 1" class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <x-ui.button variant="secondary" size="sm" ::disabled="page <= 1" @click="loadPage(page - 1)">
                    {{ __('design.previous') }}
                </x-ui.button>
                <span class="text-sm font-semibold tabular-nums" x-text="pageLabel" aria-live="polite"></span>
                <x-ui.button variant="secondary" size="sm" ::disabled="page >= lastPage" @click="loadPage(page + 1)">
                    {{ __('design.next') }}
                </x-ui.button>
            </div>
        </div>

        <div class="mt-4 flex justify-end border-t border-kl-border/40 pt-3">
            <x-ui.button variant="ghost" size="sm" @click="$refs.picker.close()">{{ __('child.cancel') }}</x-ui.button>
        </div>
        </div>
    </dialog>
</div>

@once
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('kidlinkChildPicker', () => ({
            search: '',
            loadedSearch: '',
            accounts: [],
            summary: '',
            page: 1,
            lastPage: 1,
            pageLabel: '',
            requestedPage: 1,
            requestNumber: 0,
            loading: false,
            failed: false,
            accountsUrl: '',

            // Reads the list address from the component root, because $el is the clicked element inside methods.
            init() {
                this.accountsUrl = this.$el.dataset.accountsUrl;
            },

            // Opens the modal and starts with a fresh list of children.
            openPicker() {
                this.search = '';
                this.loadedSearch = '';
                this.summary = '';
                this.$refs.picker.showModal();
                this.loadPage(1);
            },

            // Loads a result page and ignores responses superseded by a new search.
            async loadPage(page) {
                if (!this.$refs.picker.open) return;

                const request = ++this.requestNumber;
                const query = this.search.trim();
                const url = new URL(this.accountsUrl, window.location.origin);
                url.searchParams.set('page', page);
                if (query) url.searchParams.set('q', query);

                this.requestedPage = page;
                this.failed = false;
                this.loading = true;

                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error(response.status);
                    const results = await response.json();
                    if (request !== this.requestNumber || query !== this.search.trim()) return;

                    this.accounts = results.accounts;
                    this.summary = results.summary;
                    this.page = results.page;
                    this.lastPage = results.last_page;
                    this.pageLabel = results.page_label;
                    this.loadedSearch = query;
                } catch {
                    if (request === this.requestNumber && query === this.search.trim()) {
                        this.failed = true;
                        this.summary = '';
                        this.loadedSearch = query;
                    }
                } finally {
                    if (request === this.requestNumber) this.loading = false;
                }
            },

            // Invalidates pending requests and returns focus to the opener.
            finishPicker() {
                this.requestNumber++;
                this.$refs.pickerTrigger.focus();
            },

            // Lets the student page play its existing greeting after the switch.
            rememberEntry() {
                try {
                    sessionStorage.setItem('klTransition', JSON.stringify({ ts: Date.now(), from: '/', kind: 'enter' }));
                } catch {
                    return;
                }
            },
        }));
    });
</script>
@endonce
