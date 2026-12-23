<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analyticsService) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'area' => ['nullable', 'string', 'max:100', 'exists:areas,name'],
        ]);
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $area = $validated['area'] ?? null;

        $data = $this->analyticsService->getDashboardData($startDate, $endDate, $area);

        return view('analytics.index', array_merge($data, compact('startDate', 'endDate', 'area')));
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:rides_per_area,new_drivers_per_month,most_reported_users'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'area' => ['nullable', 'string', 'max:100', 'exists:areas,name'],
        ]);
        $type = $validated['type'] ?? 'rides_per_area';
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $area = $validated['area'] ?? null;

        $report = $this->analyticsService->getExportRows($type, $startDate, $endDate, $area);
        $filename = "{$type}_" . now()->format('Y-m-d') . ".csv";

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $report['headers']);
            foreach ($report['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
