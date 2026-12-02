@if($errors->any())
    <x-ui.alert variant="danger">
        <ul class="list-disc space-y-1 pl-4">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif
@if(session('success'))
    <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
@endif
