@extends('layouts.app')

@section('title', __('notifications.title'))
@section('theme-color', config('kidlink.theme.child.primary'))
@section('body-class', 'theme-child bg-kl-surface-muted text-kl-ink')

@section('content')
<main class="mx-auto min-h-screen max-w-3xl space-y-5 px-4 py-5" x-data="{
    canSpeak: 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window,
    // Plays the message in the page language or reads its English translation.
    speak(button) {
        const synth = window.speechSynthesis;
        const language = document.documentElement.lang.toLowerCase().split('-')[0];
        const voices = synth.getVoices();
        const localVoice = voices.find(voice => voice.lang.toLowerCase().split('-')[0] === language);
        const englishVoice = voices.find(voice => voice.lang.toLowerCase().split('-')[0] === 'en');
        const utterance = new SpeechSynthesisUtterance(localVoice ? button.dataset.message : button.dataset.english);
        const voice = localVoice || englishVoice;
        if (voice) utterance.voice = voice;
        utterance.lang = voice?.lang || 'en-US';
        synth.cancel();
        synth.speak(utterance);
    }
}">
    <x-ui.button :href="route('student.home')" variant="secondary" size="lg">
        <x-icon name="home" /> {{ __('notifications.back_to_games') }}
    </x-ui.button>
    <h1 class="text-3xl font-extrabold">{{ isset($announcement) ? __('announcements.announcement') : __('notifications.title') }}</h1>
    @if(session('status'))
        <x-ui.alert>{{ session('status') }}</x-ui.alert>
    @endif
    @forelse($items as $item)
        <x-ui.card class="flex flex-wrap items-center gap-4">
            @if($item['id'])
                <form method="POST" action="{{ route('notifications.open', $item['id']) }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" class="size-20 text-5xl" :aria-label="$item['text']">
                        @if($item['icon'] === 'megaphone')
                            <x-mascot :mascot="\App\Support\Mascot::forSex(null)" :size="56" state="happy" aria-hidden="true" />
                        @else
                            <x-icon :name="$item['icon']" />
                        @endif
                    </x-ui.button>
                </form>
            @elseif($item['icon'] === 'megaphone')
                <x-mascot :mascot="\App\Support\Mascot::forSex(null)" :size="72" state="happy" aria-hidden="true" />
            @else
                <span aria-hidden="true" class="inline-flex size-20 shrink-0 items-center justify-center rounded-2xl bg-kl-surface-muted text-5xl text-kl-primary">
                    <x-icon :name="$item['icon']" />
                </span>
            @endif
            <p class="min-w-0 flex-1 basis-40 break-words text-xl font-bold">{{ $item['text'] }}</p>
            <x-ui.button class="min-h-16" size="lg" data-message="{{ $announcement->body ?? $item['text'] }}" data-english="{{ $announcement->body ?? $item['english'] }}"
                x-show="canSpeak" style="display:none" @click="speak($el)">
                <x-icon name="play-circle" /> {{ __('notifications.read_to_me') }}
            </x-ui.button>
        </x-ui.card>
    @empty
        <x-ui.card><x-ui.empty-state :message="__('notifications.empty')" /></x-ui.card>
    @endforelse
    @isset($announcement)
        <x-ui.card class="whitespace-pre-wrap break-words text-lg">{{ $announcement->body }}</x-ui.card>
    @else
        <x-school-year.pagination :paginator="$items" />
    @endisset
</main>
@endsection
