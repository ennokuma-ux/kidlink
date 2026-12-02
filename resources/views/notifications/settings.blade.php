@extends(auth()->user()->role === 'parent' ? 'layouts.parent' : 'layouts.teacher')

@section('title', __('notifications.settings'))
@section('page-title', __('notifications.settings'))

@section('content')
<div class="mx-auto max-w-2xl space-y-4">
    @if(session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif
    <x-ui.card>
        <form method="POST" action="{{ route('notifications.settings.update') }}" class="space-y-3">
            @csrf
            @method('PUT')
            @foreach($types as $type)
                <label class="kl-touch flex items-center gap-3 font-semibold">
                    <input type="hidden" name="enabled[{{ $type->value }}]" value="0">
                    <input type="checkbox" name="enabled[{{ $type->value }}]" value="1" class="kl-focus size-5 accent-kl-primary"
                        @checked(old('enabled.'.$type->value, $values[$type->value] ?? true))>
                    {{ __('notifications.preferences.'.$type->value) }}
                </label>
            @endforeach
            <x-ui.button type="submit">{{ __('notifications.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
