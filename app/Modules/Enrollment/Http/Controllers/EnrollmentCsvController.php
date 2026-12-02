<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Enrollment\Actions\ImportEnrollmentCsv;
use App\Modules\Enrollment\Http\Requests\UploadEnrollmentCsvRequest;
use App\Modules\Enrollment\IntakeCsv;
use App\Modules\Enrollment\Models\EnrollmentImport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnrollmentCsvController extends Controller
{
    // Shows the upload form and the template for the Super Admin.
    public function create(): View
    {
        return view('enrollment.admin.csv-upload');
    }

    // Downloads a blank UTF-8 CSV with columns in intake form order.
    public function template(IntakeCsv $csv): StreamedResponse
    {
        return response()->streamDownload(function () use ($csv): void {
            $stream = fopen('php://output', 'wb');
            try {
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, $csv->headings(), escape: '');
            } finally {
                fclose($stream);
            }
        }, 'kidlink-enrollment-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Stages the file and redirects to its privately owned preview.
    public function store(UploadEnrollmentCsvRequest $request, ImportEnrollmentCsv $import): RedirectResponse
    {
        $batch = $import->preview($request->user(), $request->file('csv'));

        return to_route('admin.enrollment-imports.show', $batch);
    }

    // Shows paginated row errors and counts before and after confirmation.
    public function show(EnrollmentImport $batch): View
    {
        $counts = $batch->rows()->select('status', DB::raw('count(*) as total'))->groupBy('status')->toBase()->pluck('total', 'status');
        $rows = $batch->rows()->select(['id', 'number', 'label', 'status', 'errors'])->orderBy('number')
            ->paginate(config('kidlink.enrollment.page_size'));

        return view('enrollment.admin.csv-preview', compact('batch', 'counts', 'rows'));
    }

    // Confirms an authorized preview and returns to the final summary.
    public function confirm(Request $request, EnrollmentImport $batch, ImportEnrollmentCsv $import): RedirectResponse
    {
        $import->confirm($request->user(), $batch);

        return to_route('admin.enrollment-imports.show', $batch);
    }
}
