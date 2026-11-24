<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RevenueChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-21 10:00:00'); // a Wednesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sale(string $at, float $total, string $status = 'completed'): void
    {
        $sale = Sale::factory()->create(['total' => $total, 'status' => $status]);
        $sale->forceFill(['created_at' => $at])->save();
    }

    public function test_default_windows_for_each_grouping(): void
    {
        $report = app(ReportService::class);

        $this->assertCount(14, $report->revenueChart('day')['labels']);
        $this->assertCount(12, $report->revenueChart('week')['labels']);
        $this->assertCount(6, $report->revenueChart('month')['labels']);
        $this->assertSame(['2022', '2023', '2024', '2025', '2026'], $report->revenueChart('year')['labels']);
        $this->assertSame('month', $report->revenueChart('nonsense')['group'], 'unknown grouping falls back to month');
    }

    public function test_revenue_lands_in_the_right_bucket(): void
    {
        $this->sale('2026-10-21 09:00', 100);
        $this->sale('2026-10-19 08:00', 50);  // Monday, same week
        $this->sale('2026-10-18 12:00', 30);  // Sunday evening in Manila, previous week
        $this->sale('2026-10-21 09:30', 999, 'cancelled');

        $report = app(ReportService::class);

        $days = $report->revenueChart('day');
        $this->assertSame('Oct 21', end($days['labels']));
        $this->assertSame(100.0, end($days['values']));

        $weeks = $report->revenueChart('week');
        $this->assertSame('Wk of Oct 19', end($weeks['labels']));
        $this->assertSame(150.0, end($weeks['values']), 'weeks start on Monday');
        $this->assertSame(30.0, $weeks['values'][count($weeks['values']) - 2]);

        $this->assertSame(180.0, end($report->revenueChart('month')['values']));
        $this->assertSame(180.0, end($report->revenueChart('year')['values']));
    }

    public function test_chart_follows_the_selected_date_range(): void
    {
        $this->sale('2026-10-05 12:00', 40);

        $chart = app(ReportService::class)->revenueChart('day', '2026-10-01', '2026-10-07');

        $this->assertCount(7, $chart['labels']);
        $this->assertSame('Oct 1', $chart['labels'][0]);
        $this->assertSame(40.0, $chart['values'][4]);
    }

    public function test_reports_page_renders_each_grouping(): void
    {
        $user = User::factory()->admin()->create();

        foreach (array_keys(ReportService::CHART_GROUPS) as $group) {
            $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales', 'group' => $group]))
                ->assertOk()
                ->assertSee('Revenue by '.$group);
        }

        $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales', 'start_date' => 'garbage']))->assertOk();
    }

    public function test_all_groupings_and_kpi_use_the_exact_selected_philippine_day(): void
    {
        $this->sale('2026-11-22 15:59:59', 800);
        $this->sale('2026-11-22 16:00:00', 100);
        $this->sale('2026-11-23 15:59:59', 12);
        $this->sale('2026-11-23 16:00:00', -100);

        $admin = User::factory()->admin()->create();
        foreach (array_keys(ReportService::CHART_GROUPS) as $group) {
            $response = $this->actingAs($admin)->get(route('reports.index', [
                'start_date' => '2026-11-23', 'end_date' => '2026-11-23', 'group' => $group,
            ]))->assertOk();
            $this->assertSame(112.0, $response->viewData('report')['net_revenue']);
            $this->assertSame([112.0], $response->viewData('chart')['values']);
        }
    }

    public function test_long_date_filter_combines_early_sales_and_refunds_without_losing_revenue(): void
    {
        $this->sale('2025-12-31 15:59:59', 999);
        $this->sale('2025-12-31 16:00:00', 100);
        $this->sale('2026-01-02 15:59:59', -20);
        $this->sale('2026-01-02 16:00:00', 12);
        $this->sale('2026-05-01 15:59:59', 30);
        $this->sale('2026-05-01 16:00:00', 999);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('reports.index', [
            'group' => 'day', 'start_date' => '2026-01-01', 'end_date' => '2026-05-01',
        ]))->assertOk();

        $chart = $response->viewData('chart');
        $this->assertCount(120, $chart['labels']);
        $this->assertSame(['Through Jan 2, 2026', 'Jan 3'], array_slice($chart['labels'], 0, 2));
        $this->assertSame([80.0, 12.0], array_slice($chart['values'], 0, 2));
        $this->assertSame('May 1', $chart['labels'][119]);
        $this->assertSame(30.0, $chart['values'][119]);
        $this->assertSame('Jan 1, 2026 – May 1, 2026', $chart['range']);
        $this->assertSame(122.0, array_sum($chart['values']));
        $this->assertSame($response->viewData('report')['net_revenue'], array_sum($chart['values']));
    }

    public function test_end_date_alone_includes_every_completed_receipt_through_that_philippine_day(): void
    {
        $this->sale('2022-01-01 12:00:00', 999, 'cancelled');
        $this->sale('2024-12-31 16:00:00', 100);
        $this->sale('2026-10-21 15:59:59', -40);
        $this->sale('2026-10-21 16:00:00', 999);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('reports.index', [
            'group' => 'month', 'end_date' => '2026-10-21',
        ]))->assertOk();

        $chart = $response->viewData('chart');
        $this->assertSame('Jan 2025', $chart['labels'][0]);
        $this->assertSame(100.0, $chart['values'][0]);
        $this->assertSame('Oct 2026', end($chart['labels']));
        $this->assertSame(-40.0, end($chart['values']));
        $this->assertSame(60.0, array_sum($chart['values']));
        $this->assertSame($response->viewData('report')['net_revenue'], array_sum($chart['values']));
    }

    public function test_start_date_alone_includes_later_receipts_even_after_today(): void
    {
        $this->sale('2026-10-20 15:59:59', 999);
        $this->sale('2026-10-20 16:00:00', 120);
        $this->sale('2026-10-22 16:00:00', -20);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('reports.index', [
            'group' => 'day', 'start_date' => '2026-10-21',
        ]))->assertOk();

        $chart = $response->viewData('chart');
        $this->assertSame(['Oct 21', 'Oct 22', 'Oct 23'], $chart['labels']);
        $this->assertSame([120.0, 0.0, -20.0], $chart['values']);
        $this->assertSame($response->viewData('report')['net_revenue'], array_sum($chart['values']));
    }
}
