<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExpenseReportExport implements FromCollection, WithHeadings
{
    public function __construct(private Collection $rows) {}

    public function collection(): Collection
    {
        return $this->rows->map(fn ($row) => [
            $row['name'],
            $row['expense_type'],
            $row['members'],
            $row['cash_from'],
            $row['expense_date'],
            $row['amount'],
            $row['paid'],
            $row['remaining'],
            $row['description'],
        ]);
    }

    public function headings(): array
    {
        return ['Name', 'Type', 'Members', 'Cash from', 'Date', 'Amount', 'Paid', 'Remaining', 'Description'];
    }
}
