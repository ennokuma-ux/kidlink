@if(session('success'))
    <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
@endif
@if($errors->any())
    <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
@endif
