@push('styles')
<style>
    @page { margin: 14mm; }

    @media print {
        #app-sidebar, [data-app-header], [data-no-print] { display: none !important; }
        html, body, body > div:first-child, body > div:first-child > div, main {
            display: block !important;
            height: auto !important;
            margin: 0 !important;
            overflow: visible !important;
            padding: 0 !important;
            background-color: white !important;
        }
        .attendance-report, .attendance-report * {
            color: black !important;
            background-color: white !important;
            box-shadow: none !important;
        }
        .attendance-report { max-width: none; font-size: 10pt; }
        .attendance-report .kl-table { display: table !important; border-collapse: collapse; font-size: 9pt; }
        .attendance-report .kl-table thead { display: table-header-group !important; position: static; width: auto; height: auto; clip-path: none; overflow: visible; }
        .attendance-report .kl-table tbody { display: table-row-group !important; }
        .attendance-report .kl-table tr { display: table-row !important; break-inside: avoid; }
        .attendance-report .kl-table th, .attendance-report .kl-table td {
            display: table-cell !important;
            border: 1px solid #444 !important;
            padding: 4pt 6pt !important;
        }
        .attendance-report .kl-table-label { display: none !important; }
        .attendance-signatures { break-inside: avoid; }
    }
</style>
@endpush
