<dl class="grid gap-3 sm:grid-cols-2">
    <div>
        <dt class="mb-1 text-sm font-semibold">{{ __('audit.before') }}</dt>
        <dd class="flex flex-wrap items-center gap-2">
            <x-attendance.mark :status="$correction->from_status" />
            @if($correction->from_proof_path)
                <x-attendance.proof :url="route('attendance.proof.correction', [$correction, 'original'])" />
            @endif
            @if($correction->from_arrival_time)
                <span class="text-sm">{{ substr($correction->from_arrival_time, 0, 5) }}</span>
            @endif
        </dd>
    </div>
    <div>
        <dt class="mb-1 text-sm font-semibold">{{ __('attendance.proposed') }}</dt>
        <dd class="flex flex-wrap items-center gap-2">
            <x-attendance.mark :status="$correction->to_status" />
            @if($correction->proof_path)
                <x-attendance.proof :url="route('attendance.proof.correction', [$correction, 'proposed'])" />
            @endif
            @if($correction->to_arrival_time)
                <span class="text-sm">{{ substr($correction->to_arrival_time, 0, 5) }}</span>
            @endif
        </dd>
    </div>
</dl>
<div>
    <p class="text-sm font-semibold">{{ __('attendance.change_reason') }}</p>
    <p class="whitespace-pre-wrap break-words">{{ $correction->reason }}</p>
</div>
@if($correction->review_note)
    <div>
        <p class="text-sm font-semibold">{{ __('attendance.review_note') }}</p>
        <p class="whitespace-pre-wrap break-words">{{ $correction->review_note }}</p>
    </div>
@endif
