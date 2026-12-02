<div class="attendance-signatures grid grid-cols-2 gap-8 pt-8 text-center text-sm">
    <div class="border-t border-kl-ink pt-2">
        @if($worker)
            <p class="font-semibold">{{ $worker->full_name }}</p>
        @endif
        <p>{{ __('attendance.signature_cdw') }}</p>
    </div>
    <div class="border-t border-kl-ink pt-2">{{ __('attendance.signature_admin') }}</div>
</div>
