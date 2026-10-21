<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportStudents;
use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function studentTemplate(): BinaryFileResponse
    {
        return Excel::download(new ArrayExport(ImportStudents::COLUMNS, [
            ['02000123456', 'Juan Dela Cruz', 'BSIT', '1', 'BSIT101', 'juan.delacruz@example.com'],
        ]), 'students-template.csv', \Maatwebsite\Excel\Excel::CSV);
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
            \Maatwebsite\Excel\Excel::CSV,
        );
    }
}
