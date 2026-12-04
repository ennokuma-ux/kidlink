@if($grouped ?? false)
    @include('expert.recommendation-item')
@else
    <x-ui.card>
        @include('expert.recommendation-item')
    </x-ui.card>
@endif
