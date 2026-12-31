<?php

namespace App\Http\Controllers;

use App\Exports\ExpenseReportExport;
use App\Models\Expense;
use App\Services\ExpenseReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, ExpenseReportService $reports): Response
    {
        $this->authorize('viewAny', Expense::class);
        $wedding = $this->wedding();
        $filters = $request->only(['expense_type', 'member_id', 'from', 'to']);

        return Inertia::render('Reports/Index', [
            'report' => $reports->build($wedding->id, $filters),
            'filters' => $filters,
            'members' => $request->user()->currentFamily->members()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function excel(Request $request, ExpenseReportService $reports): BinaryFileResponse
    {
        $this->authorize('viewAny', Expense::class);
        $report = $reports->build($this->wedding()->id, $request->only(['expense_type', 'member_id', 'from', 'to']));

        return Excel::download(new ExpenseReportExport(collect($report['rows'])), 'expense-report.xlsx');
    }

    public function pdf(Request $request, ExpenseReportService $reports)
    {
        $this->authorize('viewAny', Expense::class);
        $wedding = $this->wedding();
        $report = $reports->build($wedding->id, $request->only(['expense_type', 'member_id', 'from', 'to']));

        $pdf = Pdf::loadView('reports.expenses', [
            'wedding' => $wedding,
            'report' => $report,
        ]);

        return $pdf->download('expense-report.pdf');
    }
}
