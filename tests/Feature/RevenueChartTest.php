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
        $this->sale('2026-10-18 20:00', 30);  // Sunday, previous week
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
}
