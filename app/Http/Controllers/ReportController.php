<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Services\DocumentService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $type = (string) $request->input('type', 'sales');
        $period = (string) $request->input('period', 'month');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        [$from, $to] = $reports->resolvePeriod($period, $dateFrom, $dateTo);
        $report = $reports->build($type, $from, $to);

        return view('reports.index', [
            'types'    => ReportService::TYPES,
            'periods'  => ReportService::PERIODS,
            'type'     => array_key_exists($type, ReportService::TYPES) ? $type : 'sales',
            'period'   => array_key_exists($period, ReportService::PERIODS) ? $period : 'month',
            'dateFrom' => $from->toDateString(),
            'dateTo'   => $to->toDateString(),
            'report'   => $report,
        ]);
    }

    public function exportPdf(Request $request, ReportService $reports, DocumentService $docs)
    {
        $type = (string) $request->input('type', 'sales');
        $period = (string) $request->input('period', 'month');
        [$from, $to] = $reports->resolvePeriod($period, $request->input('date_from'), $request->input('date_to'));

        $report = $reports->build($type, $from, $to);
        $company = $docs->companyHeader();
        $periodLabel = $from->format('d/m/Y') . ' au ' . $to->format('d/m/Y');

        return Pdf::loadView('documents.report', compact('report', 'company', 'periodLabel'))
            ->setPaper('a4', 'landscape')
            ->download("rapport-{$type}-" . now()->format('Ymd-His') . '.pdf');
    }

    public function exportExcel(Request $request, ReportService $reports)
    {
        $type = (string) $request->input('type', 'sales');
        $period = (string) $request->input('period', 'month');
        [$from, $to] = $reports->resolvePeriod($period, $request->input('date_from'), $request->input('date_to'));

        $report = $reports->build($type, $from, $to);

        return Excel::download(
            new ArrayReportExport($report['headings'], $report['rows'], $report['title']),
            "rapport-{$type}-" . now()->format('Ymd-His') . '.xlsx'
        );
    }
}
