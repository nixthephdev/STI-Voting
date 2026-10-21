<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Reads every cell as a string so Student IDs keep their leading zeros (02000123456).
 */
class StudentsImport extends StringValueBinder implements Import, WithCustomValueBinder, WithHeadingRow
{
}
