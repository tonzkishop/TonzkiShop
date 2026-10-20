<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService)
    {
        $tab = $request->query('tab', 'sales');
        $startDate = $this->date($request->query('start_date'));
        $endDate = $this->date($request->query('end_date'));

        $data = [
            'tab' => $tab,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

        switch ($tab) {
            case 'inventory':
                $data['report'] = $reportService->inventoryReport();
                break;
            case 'labor':
                $data['report'] = $reportService->laborReport($startDate, $endDate);
                break;
            case 'sales':
            default:
                $data['report'] = $reportService->salesReport($startDate, $endDate);
                $data['chart'] = $reportService->revenueChart((string) $request->query('group', 'month'), $startDate, $endDate);
                break;
        }

        return view('reports.index', $data);
    }

    /**
     * A Y-m-d date from the query string, or null when it's missing or malformed.
     */
    private function date(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
