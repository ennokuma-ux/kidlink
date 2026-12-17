@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Asset::v('css/print-attendance.css') }}">
@endpush

@if($print)
    @push('scripts')
        <script>
            // Opens the print dialog after the report and its styles have loaded.
            function printAttendanceReport() {
                window.print();
            }

            window.addEventListener('load', printAttendanceReport, { once: true });
        </script>
    @endpush
@endif
