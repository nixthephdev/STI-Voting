<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Imports\StudentsImport;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

class ImportStudents
{
    public const COLUMNS = ['student_id', 'name', 'course', 'year_level', 'section', 'email'];

    /**
     * Creates new students from a CSV with a temporary password each.
     * Existing Student IDs and invalid rows are skipped and reported, never overwritten.
     *
     * @return array{created: list<array{0:string,1:string,2:string}>, errors: list<string>}
     */
    public function handle(string $path): array
    {
        // ponytail: synchronous import; move to a queued job if lists grow past ~2,000 rows.
        set_time_limit(300);

        $rows = Excel::toCollection(new StudentsImport, $path, null, ExcelType::CSV)->first() ?? collect();

        $created = [];
        $errors = [];
        $seen = [];

        DB::transaction(function () use ($rows, &$created, &$errors, &$seen) {
            foreach ($rows as $i => $row) {
                $line = $i + 2; // + heading row, 1-based
                $data = collect(self::COLUMNS)->mapWithKeys(fn ($c) => [$c => trim((string) ($row[$c] ?? '')) ?: null])->all();
                $data['course'] = $data['course'] ? Str::upper($data['course']) : null;

                if (! array_filter($data)) {
                    continue; // blank line
                }

                $validator = Validator::make($data, [
                    'student_id' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z-]+$/', Rule::unique('users', 'student_id')],
                    'name' => ['required', 'string', 'max:255'],
                    'course' => ['required', Rule::in(User::COURSES)],
                    'year_level' => ['required', 'integer', 'between:1,4'],
                    'section' => ['nullable', 'string', 'max:50'],
                    'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
                ]);

                if ($validator->fails() || isset($seen[$data['student_id']])) {
                    $reason = $validator->errors()->first() ?: 'Duplicate Student ID in file.';
                    $errors[] = "Row {$line} ({$data['student_id']}): {$reason}";

                    continue;
                }
                $seen[$data['student_id']] = true;

                $password = Str::password(10, symbols: false);

                User::create($data + [
                    'password' => $password, // hashed by the model cast
                    'role' => UserRole::Student,
                    'is_active' => true,
                    'must_change_password' => true,
                ]);

                $created[] = [$data['student_id'], $data['name'], $password];
            }
        });

        AuditLog::record('students.import', null, ['created' => count($created), 'skipped' => count($errors)]);

        return ['created' => $created, 'errors' => $errors];
    }
}
