<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\ShopDate;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService)
    {
        $tab = $request->query('tab', 'sales');
        $startDate = ShopDate::parse($request->query('start_date'))?->toDateString();
        $endDate = ShopDate::parse($request->query('end_date'))?->toDateString();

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
}
