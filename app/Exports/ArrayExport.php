<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

/** Strict null comparison so a 0 count is written as 0, not an empty cell. */
class ArrayExport implements FromArray, WithHeadings, WithStrictNullComparison
{
    public function __construct(private array $headings, private array $rows)
    {
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->rows;
    }
}
