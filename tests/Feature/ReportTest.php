<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_access_reports_sales_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'sales']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_inventory_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'inventory']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }

    public function test_authenticated_users_can_access_reports_customers_tab(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index', ['tab' => 'customers']));

        $response->assertStatus(200);
        $response->assertViewHas(['tab', 'report']);
    }
}
