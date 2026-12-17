@extends(auth()->user()->role === 'parent' ? 'layouts.parent' : 'layouts.teacher')

@section('title', __(auth()->user()->role === 'parent' ? 'nav.settings' : 'notifications.settings'))
@section('page-title', __(auth()->user()->role === 'parent' ? 'nav.settings' : 'notifications.settings'))

@section('content')
@php($parentSettings = auth()->user()->role === 'parent')
<div class="space-y-6">
    @if($parentSettings)
        <x-settings.language-card />
    @endif
    @if(session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif
    <form method="POST" action="{{ route('notifications.settings.update') }}">
        @csrf
        @method('PUT')
        <x-ui.card :title="__($parentSettings ? 'parent_ui.alert_preferences' : 'notifications.settings')">
            <x-slot:actions>
                <x-ui.button type="submit"><x-icon name="checkmark" class="size-4" />{{ __($parentSettings ? 'parent_ui.save_preferences' : 'notifications.save') }}</x-ui.button>
            </x-slot:actions>
            <div class="divide-y divide-kl-border-soft">
                @foreach($types as $type)
                    @php($absent = $type === \App\Modules\Notifications\Enums\NotificationType::ChildAbsent)
                    <label class="kl-touch flex cursor-pointer items-center gap-3 py-4 font-semibold">
                        <x-ui.badge :variant="$absent ? 'danger' : 'warning'" class="size-10 shrink-0 justify-center">
                            <x-icon :name="$absent ? 'close-circle' : 'calendar'" class="size-5" />
                        </x-ui.badge>
                        <span class="grow">{{ __('notifications.preferences.'.$type->value) }}</span>
                        <input type="hidden" name="enabled[{{ $type->value }}]" value="0">
                        <input type="checkbox" name="enabled[{{ $type->value }}]" value="1" class="kl-focus size-5 shrink-0 accent-kl-primary"
                            @checked(old('enabled.'.$type->value, $values[$type->value] ?? true))>
                    </label>
                @endforeach
            </div>
        </x-ui.card>
    </form>
</div>
@endsection
