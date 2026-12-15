<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\IssueCategory;
use App\Models\Region;
use App\Services\ReportRecapQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportRecapController extends Controller
{
    public function index(Request $request, ReportRecapQuery $recap): View
    {
        $filters = $recap->validate($request);
        $query = $recap->build($filters);
        $summary = $this->summary($query);

        return view('admin.recap.index', [
            'reports' => (clone $query)->latest('created_at')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'total' => $summary['total'],
            'statuses' => $summary['statuses'],
            'regions' => Region::orderBy('name')->get(['id', 'name']),
            'categories' => IssueCategory::orderBy('name')->get(['id', 'name']),
            'reportStatuses' => ReportStatus::cases(),
        ]);
    }

    public function pdf(Request $request, ReportRecapQuery $recap)
    {
        $filters = $recap->validate($request);
        $query = $recap->build($filters);
        $reports = (clone $query)->latest('created_at')->get();
        $summary = $this->summary($query);
        $filterLabels = $this->filterLabels($filters);

        return app('dompdf.wrapper')->loadView('admin.recap.pdf', compact('reports', 'filters', 'summary', 'filterLabels'))
            ->setPaper('a4', 'landscape')
            ->download('airin-recap-'.now()->format('Ymd-His').'.pdf');
    }

    public function excel(Request $request, ReportRecapQuery $recap)
    {
        $filters = $recap->validate($request);
        $query = $recap->build($filters);
        $summary = $this->summary($query);
        $filterLabels = $this->filterLabels($filters);
        $rows = [
            ['AirIN Periodic Report Recap'],
            ['Reporting period', $filterLabels['period']],
            ['Region', $filterLabels['region']],
            ['Category', $filterLabels['category']],
            ['Status', $filterLabels['status']],
            [],
            ['Summary statistics'],
            ['Filtered reports', $summary['total']],
        ];
        foreach (ReportStatus::cases() as $status) {
            $rows[] = [$status->label(), $summary['statuses'][$status->value] ?? 0];
        }
        $rows[] = [];
        $rows[] = ['Filtered report records'];
        $rows[] = ['Ticket', 'Title', 'Reported at', 'Region', 'Category', 'Address', 'Status'];

        foreach ((clone $query)->latest('created_at')->cursor() as $report) {
            $status = $report->status;
            $rows[] = [
                $report->ticket_number,
                $report->title,
                $report->created_at?->format('Y-m-d H:i'),
                $report->region?->name,
                $report->category?->name,
                $report->detailed_address ?: $report->address,
                $status instanceof ReportStatus ? $status->label() : (string) $status,
            ];
        }

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray($rows, null, 'A1');
        $worksheet->setTitle('Report Recap');
        $worksheet->mergeCells('A1:G1');
        $worksheet->mergeCells('A7:G7');
        $reportHeadingRow = 10 + count(ReportStatus::cases());
        $columnHeadingRow = $reportHeadingRow + 1;
        $worksheet->mergeCells("A{$reportHeadingRow}:G{$reportHeadingRow}");
        $worksheet->getStyle('A1:G1')->getFont()->setBold(true)->setSize(16);
        $worksheet->getStyle('A7:G7')->getFont()->setBold(true);
        $worksheet->getStyle("A{$reportHeadingRow}:G{$reportHeadingRow}")->getFont()->setBold(true);
        $worksheet->getStyle("A{$columnHeadingRow}:G{$columnHeadingRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $worksheet->getStyle("A{$columnHeadingRow}:G{$columnHeadingRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1D4ED8');
        foreach (range('A', 'G') as $column) {
            $worksheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'airin-recap-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function summary(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'statuses' => (clone $query)->reorder()->select('status', DB::raw('count(*) as aggregate'))
                ->groupBy('status')->pluck('aggregate', 'status')->all(),
        ];
    }

    private function filterLabels(array $filters): array
    {
        $region = isset($filters['region_id']) ? Region::find($filters['region_id'])?->name : null;
        $category = isset($filters['category_id']) ? IssueCategory::find($filters['category_id'])?->name : null;
        $status = isset($filters['status']) ? ReportStatus::tryFrom($filters['status'])?->label() : null;

        return [
            'period' => ($filters['start_date'] ?? 'Any date').' to '.($filters['end_date'] ?? 'Any date'),
            'region' => $region ?? 'All regions',
            'category' => $category ?? 'All categories',
            'status' => $status ?? 'All statuses',
        ];
    }
}
