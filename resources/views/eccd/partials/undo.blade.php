<form method="POST" action="{{ route('eccd.evaluations.undo', [$evaluation, $item]) }}">
    @csrf
    @method('DELETE')
    <input type="hidden" name="revision" value="{{ $evaluation->revision }}">
    <x-ui.button type="submit" variant="secondary" class="min-h-12">{{ __('eccd_checklist.undo') }}</x-ui.button>
</form>
