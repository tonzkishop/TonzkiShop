<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService)
    {
        $tab = $request->query('tab', 'sales');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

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
                break;
        }

        return view('reports.index', $data);
    }
}
