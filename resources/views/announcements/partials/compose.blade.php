    @if ($errors->any())
        <div role="alert" aria-live="assertive" class="mb-5 rounded-2xl border border-kl-danger bg-kl-danger-container p-4 text-kl-on-danger-container">
            <p class="font-bold">{{ __('Please correct the following before publishing:') }}</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('announcements.store') }}" class="space-y-6"
          x-data="{
              poll: @js((bool) old('poll_enabled')),
              options: @js(array_pad(array_values((array) old('poll_options', [])), \App\Models\AnnouncementPoll::MIN_OPTIONS, '')),
              min: {{ \App\Models\AnnouncementPoll::MIN_OPTIONS }},
              max: {{ \App\Models\AnnouncementPoll::MAX_OPTIONS }},
              // Adds a poll option and focuses the new input.
              add() {
                  if (this.options.length >= this.max) return;
                  this.options.push('');
                  this.$nextTick(this.focusLastOption.bind(this));
              },
              // Focuses the last option after Alpine renders the new field.
              focusLastOption() {
                  Array.from(this.$refs.optionList.querySelectorAll('input[type=text]')).at(-1)?.focus();
              },
              // Removes an option while preserving the minimum option count.
              remove(i) { if (this.options.length > this.min) this.options.splice(i, 1); }
          }">
        @csrf

        <div>
            <label for="title" class="block text-sm font-medium text-kl-ink mb-2">{{ __('announcements.title') }} <span class="text-kl-danger">*</span></label>
            <input type="text" name="title" id="title" required maxlength="255"
                value="{{ old('title') }}"
                class="kl-control @error('title') border-kl-danger @enderror"
                placeholder="{{ __('announcements.short_headline_placeholder') }}">
            @error('title')
                <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-3" x-data="{
            audience: @js(old('audience', 'everyone')),
            selected: @js($selected),
            items: [],
            term: '',
            page: 1,
            more: false,
            loaded: false,
            request: 0,
            // Looks up one page of sections this account is allowed to address.
            async lookup(page) {
                this.loaded = true;
                const attempt = ++this.request;
                const url = new URL(@js(route('announcements.sections')));
                url.searchParams.set('q', this.term);
                url.searchParams.set('page', page);
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok || attempt !== this.request) return;
                    const data = await response.json();
                    if (attempt !== this.request) return;
                    this.page = page;
                    this.items = data.items;
                    this.more = data.more;
                } catch {
                    return;
                }
            }
        }" x-effect="if (audience === 'section' && !loaded) lookup(1)">
            <label for="announcement-audience" class="block font-semibold">{{ __('notifications.audience') }}</label>
            <x-ui.select id="announcement-audience" name="audience" x-model="audience">
                @foreach(\App\Modules\Notifications\Enums\AnnouncementAudience::cases() as $audience)
                    @continue(auth()->user()->role === 'teacher' && $audience === \App\Modules\Notifications\Enums\AnnouncementAudience::Staff)
                    <option value="{{ $audience->value }}" @selected(old('audience', 'everyone') === $audience->value)>
                        {{ __('notifications.audiences.'.$audience->value) }}
                    </option>
                @endforeach
            </x-ui.select>
            <div class="space-y-2" x-show="audience === 'section'" style="display:none">
                <input type="hidden" name="section_id" :value="selected?.id ?? ''">
                <label for="announcement-section-search" class="block font-semibold">{{ __('notifications.sections') }}</label>
                <div class="flex gap-2">
                    <input id="announcement-section-search" type="search" maxlength="255" class="kl-control min-w-0 flex-1"
                        x-model="term" @keydown.enter.prevent="lookup(1)">
                    <x-ui.button variant="secondary" size="sm" @click="lookup(1)">{{ __('notifications.search') }}</x-ui.button>
                </div>
                <p class="font-semibold" x-text="selected?.name ?? @js(__('notifications.choose_section'))"></p>
                <p class="text-sm text-kl-ink-muted" x-show="!items.length">{{ __('notifications.no_sections') }}</p>
                <ul class="space-y-1">
                    <template x-for="section in items" :key="section.id">
                        <li><x-ui.button variant="secondary" size="sm" @click="selected = section"
                            ::aria-pressed="selected?.id === section.id" x-text="section.name"></x-ui.button></li>
                    </template>
                </ul>
                <div class="flex gap-2">
                    <x-ui.button variant="ghost" size="sm" x-show="page > 1" @click="lookup(page - 1)">{{ __('notifications.previous') }}</x-ui.button>
                    <x-ui.button variant="ghost" size="sm" x-show="more" @click="lookup(page + 1)">{{ __('notifications.next') }}</x-ui.button>
                </div>
            </div>
        </div>

        <div>
            <label for="body" class="block text-sm font-medium text-kl-ink mb-2">{{ __('announcements.announcement') }} <span class="text-kl-danger">*</span></label>
            <textarea name="body" id="body" rows="8" required maxlength="5000"
                class="kl-control resize-none @error('body') border-kl-danger @enderror"
                placeholder="{{ __('announcements.write_full_announcement_here') }}">{{ old('body') }}</textarea>
            @error('body')
                <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Label and pin --}}
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <span class="block text-sm font-medium text-kl-ink mb-2">{{ __('Tag') }}</span>
                <div class="inline-flex flex-wrap gap-2">
                    @php $oldTag = old('tag', ''); @endphp
                    <label class="cursor-pointer">
                        <input type="radio" name="tag" value="" class="sr-only peer" @checked($oldTag === '')>
                        <span class="block px-4 py-2 rounded-lg border border-kl-border-soft text-sm font-semibold text-kl-ink-muted peer-checked:bg-kl-ink peer-checked:text-kl-on-primary peer-checked:border-kl-ink peer-focus-visible:ring-2 peer-focus-visible:ring-kl-primary">{{ __('None') }}</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tag" value="urgent" class="sr-only peer" @checked($oldTag === 'urgent')>
                        <span class="block px-4 py-2 rounded-lg border border-kl-brand-yellow text-sm font-semibold text-kl-on-warning-container peer-checked:bg-kl-brand-yellow peer-checked:text-kl-on-warning-container peer-checked:border-kl-brand-yellow peer-focus-visible:ring-2 peer-focus-visible:ring-kl-primary">{{ __('Urgent') }}</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tag" value="emergency" class="sr-only peer" @checked($oldTag === 'emergency')>
                        <span class="block px-4 py-2 rounded-lg border border-kl-danger text-sm font-semibold text-kl-danger peer-checked:bg-kl-danger peer-checked:text-kl-on-primary peer-checked:border-kl-danger peer-focus-visible:ring-2 peer-focus-visible:ring-kl-primary">{{ __('Emergency') }}</span>
                    </label>
                </div>
                @error('tag')
                    <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-kl-ink mb-2">{{ __('Pin') }}</span>
                <label class="inline-flex items-center gap-3 cursor-pointer rounded-lg border border-kl-border-soft px-4 py-2.5 hover:bg-kl-table-head transition">
                    <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned')) class="w-4 h-4 text-kl-primary rounded focus:ring-kl-primary">
                    <span class="text-sm text-kl-ink">{{ __('Keep at the top of the board') }}</span>
                </label>
            </div>
        </div>

        {{-- Optional poll --}}
        <div class="rounded-xl border border-kl-border-soft p-4">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="poll_enabled" value="1" x-model="poll" class="w-4 h-4 text-kl-primary rounded focus:ring-kl-primary">
                <span class="text-sm font-semibold text-kl-ink">{{ __('Add a poll to this announcement') }}</span>
            </label>

            <div x-show="poll" x-cloak style="display:none;" class="mt-4 space-y-4">
                <div>
                    <label for="poll_question" class="block text-sm font-medium text-kl-ink mb-2">{{ __('Poll question') }} <span class="text-kl-danger">*</span></label>
                    <input type="text" name="poll_question" id="poll_question" maxlength="255" value="{{ old('poll_question') }}" :required="poll"
                        class="kl-control @error('poll_question') border-kl-danger @enderror"
                        placeholder="{{ __('e.g. Which day works best for the parents’ meeting?') }}">
                    @error('poll_question')
                        <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="block text-sm font-medium text-kl-ink mb-2">{{ __('Options') }} <span class="text-kl-ink-muted font-normal">({{ __('2 to 6') }})</span></span>
                    <div class="space-y-2" x-ref="optionList">
                        <template x-for="(option, i) in options" :key="i">
                            <div class="flex items-center gap-2">
                                <input type="text" name="poll_options[]" maxlength="150" x-model="options[i]" :required="poll && i < min"
                                    :placeholder="@js(__('Option')) + ' ' + (i + 1)"
                                    class="flex-1 px-4 py-2.5 border border-kl-border-soft rounded-lg focus:ring-2 focus:ring-kl-primary outline-none">
                                <button type="button" @click="remove(i)" x-show="options.length > min" :aria-label="@js(__('Remove option'))"
                                    class="w-9 h-9 rounded-lg text-xl leading-none text-kl-ink-muted hover:text-kl-danger hover:bg-kl-danger-container transition">&times;</button>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="add()" x-show="options.length < max"
                        class="mt-3 text-sm font-semibold text-kl-on-violet-container hover:underline">+ {{ __('Add option') }}</button>
                    @foreach(['poll_options', 'poll_options.*'] as $field)
                        @error($field)
                            <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
                        @enderror
                    @endforeach
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="poll_multiple" value="1" @checked(old('poll_multiple')) class="w-4 h-4 text-kl-primary rounded focus:ring-kl-primary">
                        <span class="text-sm text-kl-ink">{{ __('Allow choosing more than one option') }}</span>
                    </label>
                    <div>
                        <label for="poll_closes_at" class="block text-sm font-medium text-kl-ink mb-1">{{ __('Closes on') }} <span class="text-kl-ink-muted font-normal">({{ __('optional') }})</span></label>
                        <input type="datetime-local" name="poll_closes_at" id="poll_closes_at" value="{{ old('poll_closes_at') }}"
                            class="kl-control @error('poll_closes_at') border-kl-danger @enderror">
                        @error('poll_closes_at')
                            <p class="text-sm text-kl-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="text-xs text-kl-ink-muted">{{ __('Everyone who can read the board can vote and change their answer until the poll closes. Only totals are shown, not who voted for what. A poll cannot be edited once published.') }}</p>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-kl-border-soft">
            @unless($inline ?? false)
                <x-ui.button :href="route('announcements.index')" variant="secondary">{{ __('announcements.cancel') }}</x-ui.button>
            @endunless
            <x-ui.button type="submit">{{ __('announcements.publish') }}</x-ui.button>
        </div>
    </form>
