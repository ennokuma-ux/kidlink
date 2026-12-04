@push('styles')
<style>
    @page { margin: 14mm; }

    @media print {
        #app-sidebar, [data-app-header], [data-nav-overlay], #kl-loader, #kl-offline, [data-no-print] {
            display: none !important;
        }
        html, body, [data-app-shell], [data-app-content], main {
            display: block !important;
            height: auto !important;
            margin: 0 !important;
            overflow: visible !important;
            padding: 0 !important;
            background-color: rgb(var(--kl-surface)) !important;
        }
        .attendance-report {
            --kl-ink: var(--kl-print-ink);
            --kl-ink-muted: var(--kl-print-ink);
            --kl-surface-muted: var(--kl-surface);
            max-width: none;
            font-size: 10pt;
        }
        [data-report-card] {
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        [data-report-card] [role="table"] {
            display: table !important;
            border-collapse: collapse;
            font-size: 9pt;
        }
        [data-report-card] [data-table-head] {
            display: table-header-group !important;
            position: static;
            width: auto;
            height: auto;
            margin: 0;
            clip: auto;
            clip-path: none;
            overflow: visible;
            white-space: normal;
        }
        [data-report-card] [data-table-body] { display: table-row-group !important; }
        [data-report-card] [role="row"] { display: table-row !important; break-inside: avoid; }
        [data-report-card] [role="columnheader"], [data-report-card] [role="cell"] {
            display: table-cell !important;
            border: 1px solid rgb(var(--kl-border));
            padding: 4pt 6pt !important;
        }
        [data-report-card] .kl-table-label { display: none !important; }
        [data-report-card] [data-attendance-mark] {
            color: rgb(var(--kl-print-ink));
            background-color: transparent;
        }
        [data-report-card] [data-attendance-mark-icon] {
            background-color: currentColor;
            print-color-adjust: exact;
        }
        .attendance-signatures { break-inside: avoid; }
    }
</style>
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
