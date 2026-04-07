<?php

namespace Tests\Feature;

use App\Models\Assign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentsReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_report_page_is_displayed_with_grouped_totals(): void
    {
        $user = User::factory()->create();
        $deliveryA = User::factory()->create(['name' => 'Delivery A']);
        $deliveryB = User::factory()->create(['name' => 'Delivery B']);

        Assign::create([
            'route' => 'R-100',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-01',
            'status' => 'delivered',
            'price' => 10.00,
            'delivery_id' => $deliveryA->id,
            'internal_status' => 'assigned',
        ]);

        Assign::create([
            'route' => 'R-100',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-01',
            'status' => 'delivered',
            'price' => 10.00,
            'delivery_id' => $deliveryA->id,
            'internal_status' => 'assigned',
        ]);

        Assign::create([
            'route' => 'R-100',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-02',
            'status' => 'pending',
            'price' => 20.00,
            'delivery_id' => $deliveryA->id,
            'internal_status' => 'assigned',
        ]);

        Assign::create([
            'route' => 'R-200',
            'plan_delivery_date' => '2026-03-31',
            'customer_account_code' => 'AC-03',
            'status' => 'delivered',
            'price' => 15.00,
            'delivery_id' => $deliveryB->id,
            'internal_status' => 'assigned',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('reports.payments', [
                'delivery_date_from' => '2026-03-30',
                'delivery_date_to' => '2026-03-30',
            ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Payments')
            ->where('totals.groups', 2)
            ->where('totals.assigns', 3)
            ->where('totals.price', 40)
            ->has('reportRows', 2)
            ->where('filters.delivery_date_from', '2026-03-30')
            ->where('filters.delivery_date_to', '2026-03-30')
        );
    }

    public function test_payments_report_price_uses_confirm_rate_when_available(): void
    {
        $user = User::factory()->create();
        $delivery = User::factory()->create(['name' => 'Delivery Confirm']);

        Assign::create([
            'route' => 'R-400',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-20',
            'status' => 'delivered',
            'price' => 5.00,
            'confirm_rate' => 12.75,
            'delivery_id' => $delivery->id,
            'internal_status' => 'assigned',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('reports.payments', [
                'delivery_date_from' => '2026-03-30',
                'delivery_date_to' => '2026-03-30',
            ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Payments')
            ->where('totals.price', 12.75)
            ->where('reportRows.0.price', 12.75)
        );
    }

    public function test_payments_report_applies_missed_package_discount(): void
    {
        $user = User::factory()->create();
        $delivery = User::factory()->create(['name' => 'Delivery Missed']);

        Assign::create([
            'route' => 'R-500',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-30',
            'status' => 'missed',
            'price' => 100.00,
            'delivery_id' => $delivery->id,
            'internal_status' => 'assigned',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('reports.payments', [
                'delivery_date_from' => '2026-03-30',
                'delivery_date_to' => '2026-03-30',
            ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Payments')
            ->where('totals.price', -65)
            ->where('reportRows.0.price', -65)
        );
    }

    public function test_payments_report_excel_can_be_downloaded_with_filters(): void
    {
        $user = User::factory()->create();
        $delivery = User::factory()->create(['name' => 'Delivery Export']);

        Assign::create([
            'route' => 'R-300',
            'plan_delivery_date' => '2026-03-30',
            'customer_account_code' => 'AC-10',
            'status' => 'delivered',
            'price' => 22.50,
            'delivery_id' => $delivery->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('reports.payments.export', [
                'route' => 'R-300',
                'delivery_date_from' => '2026-03-30',
                'delivery_date_to' => '2026-03-30',
                'delivery_id' => $delivery->id,
            ]));

        $response->assertOk();
        $this->assertStringContainsString('payments-report-', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }
}
