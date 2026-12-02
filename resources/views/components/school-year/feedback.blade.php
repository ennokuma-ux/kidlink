@if(session('success'))
    <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
@endif
@if($errors->any())
    <x-ui.alert variant="danger">
        @if(count($errors->all()) > 1)
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @else
            {{ $errors->first() }}
        @endif
    </x-ui.alert>
@endif
