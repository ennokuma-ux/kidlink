<div class="space-y-1 rounded-xl border border-kl-border p-3 text-sm">
    <h4 class="font-semibold">{{ $title }}</h4>
    @if($showMeaning)
        <p>{{ $wording['meaning'] }}</p>
    @endif
    <ul class="list-disc space-y-1 pl-5">
        @foreach($wording['activities'] as $activity)
            <li>{{ $activity }}</li>
        @endforeach
    </ul>
</div>
