<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_matches_the_selected_revenue_period_and_includes_only_completed_sales(): void
    {
        $this->seed(DemoAccountSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-12 12:00', 'Asia/Ho_Chi_Minh'));
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'user')->firstOrFail();
        $orderDetails = [
            'user_id' => $customer->id, 'recipient' => 'Khách hàng', 'phone' => '0901234567',
            'province' => 'Hà Nội', 'address' => 'Địa chỉ thử',
        ];

        foreach ([
            ['2026-12-11 18:15:00', OrderStatus::Completed, 32000],
            ['2026-12-11 16:30:00', OrderStatus::Completed, 5500],
            ['2026-12-04 12:00:00', OrderStatus::Completed, 1200],
            ['2026-12-12 03:00:00', OrderStatus::Cancelled, 8000],
        ] as [$utcTime, $status, $total]) {
            $order = Order::create($orderDetails + ['total' => $total]);
            $order->forceFill(['status' => $status])->save();
            $order->statusUpdates()->create(['status' => $status, 'user_id' => $admin->id])
                ->forceFill(['created_at' => Carbon::parse($utcTime, 'UTC')])->save();
        }

        $this->actingAs($admin)->get(route('admin.report', ['days' => 7]))->assertOk()
            ->assertViewHas('periodRevenue', 37500)
            ->assertSee(route('admin.report.export', ['days' => 7]));

        $export = $this->get(route('admin.report.export', ['days' => 7]))
            ->assertOk()->assertDownload('doanh-thu-7-ngay-2026-12-12.csv');
        $csv = $export->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("2026-12-12,32000\r\n2026-12-11,5500", $csv);
        $this->assertStringNotContainsString('2026-12-04,1200', $csv);
        $this->assertStringContainsString('"Tổng cộng",37500', $csv);

        $defaultExport = $this->get(route('admin.report.export', ['days' => 99]))
            ->assertDownload('doanh-thu-14-ngay-2026-12-12.csv');
        $this->assertStringContainsString('"Tổng cộng",38700', $defaultExport->streamedContent());
    }
}
