<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportStudents;
use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Election;
use App\Services\ElectionResults;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function studentTemplate(): BinaryFileResponse
    {
        return Excel::download(new ArrayExport(ImportStudents::COLUMNS, [
            ['02000123456', 'Juan Dela Cruz', 'BSIT', '1', 'BSIT101', 'juan.delacruz@example.com'],
        ]), 'students-template.csv', ExcelType::CSV);
    }

    /** Temp passwords from the last import; the cache entry expires after 30 minutes. */
    public function credentials(string $token): BinaryFileResponse
    {
        $payload = Cache::get("credentials:{$token}");
        abort_unless($payload, 404, 'This credentials sheet has expired. Reset passwords individually instead.');

        AuditLog::record('students.credentials_downloaded');

        return Excel::download(
            new ArrayExport(['student_id', 'name', 'temporary_password'], decrypt($payload)),
            'student-credentials-'.now()->format('Ymd-His').'.csv',
            ExcelType::CSV,
        );
    }

    /** Official results with logo header and signature lines. Only after voting closes. */
    public function resultsPdf(Election $election, ElectionResults $results): Response
    {
        Gate::authorize('viewTally', $election);
        abort_unless(in_array($election->status->value, ['closed', 'published']), 403, 'Results are available after voting closes.');

        $logo = Settings::logoPath();
        AuditLog::record('report.results_pdf', $election);

        return Pdf::loadView('pdf.results', $results->for($election) + [
            'election' => $election,
            'settings' => Settings::all(),
            'logo' => $logo ? 'data:'.mime_content_type($logo).';base64,'.base64_encode(file_get_contents($logo)) : null,
        ])->setPaper('a4')->download(Str::slug($election->title).'-results.pdf');
    }

    public function turnoutCsv(Election $election, ElectionResults $results): BinaryFileResponse
    {
        Gate::authorize('viewTally', $election);

        $rows = $results->turnoutBy($election, ['course', 'year_level'])
            ->map(fn ($r) => [$r->course, $r->year_level, $r->registered, $r->voted, $r->turnout])
            ->all();
        $rows[] = ['TOTAL', '', $total = array_sum(array_column($rows, 2)), $voted = array_sum(array_column($rows, 3)), $total ? round($voted / $total * 100, 1) : 0];

        AuditLog::record('report.turnout_csv', $election);

        return Excel::download(
            new ArrayExport(['course', 'year_level', 'registered', 'voted', 'turnout_percent'], $rows),
            Str::slug($election->title).'-turnout.csv',
            ExcelType::CSV,
        );
    }
}
