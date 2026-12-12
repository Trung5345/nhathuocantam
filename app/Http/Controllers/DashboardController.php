<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Consultation;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\StockBatch;
use App\Services\AdminOverview;
use App\Services\Inventory;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function redirectToRole(Request $request)
    {
        return redirect()->route($request->user()->dashboardRoute());
    }

    public function admin(Request $request, AdminOverview $overview)
    {
        return view('dashboard.admin', $overview->data($request->integer('days') === 14 ? 14 : 7));
    }

    public function report(Request $request, AdminOverview $overview)
    {
        return view('admin.report', $overview->revenue($this->reportDays($request)));
    }

    public function exportRevenue(Request $request, AdminOverview $overview)
    {
        $days = $this->reportDays($request);
        $report = $overview->revenue($days);
        $filename = 'doanh-thu-'.$days.'-ngay-'.$report['today']->toDateString().'.csv';

        return response()->streamDownload(function () use ($report) {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Ngày', 'Doanh thu (VND)'], escape: '', eol: "\r\n");
            foreach (array_reverse($report['revenueDays'], true) as $date => $day) {
                fputcsv($stream, [$date, $day['total']], escape: '', eol: "\r\n");
            }
            fputcsv($stream, ['Tổng cộng', $report['periodRevenue']], escape: '', eol: "\r\n");
            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function reportDays(Request $request): int
    {
        $days = $request->integer('days', 14);

        return in_array($days, [7, 14, 30], true) ? $days : 14;
    }

    public function customer(Request $request)
    {
        return view('dashboard.user', [
            'orders' => Order::where('user_id', $request->user()->id)->latest('id')->limit(4)->get(),
        ]);
    }

    public function pharmacist()
    {
        return view('dashboard.pharmacist', [
            'pending' => Consultation::where('workflow_status', 'pending')->count(),
            'processing' => Consultation::where('workflow_status', 'processing')->count(),
            'waiting' => Consultation::where('workflow_status', 'information_needed')->count(),
            'answered' => Consultation::where('workflow_status', 'answered')->count(),
            'recent' => Consultation::with('customer')->latest('id')->limit(5)->get(),
        ]);
    }

    public function staff()
    {
        return view('dashboard.staff', [
            'pending' => Order::where('status', OrderStatus::Pending)->count(),
            'shipping' => Order::where('status', OrderStatus::Shipping)->count(),
            'failed' => Order::where('status', OrderStatus::DeliveryFailed)->count(),
            'preparing' => Order::where('status', OrderStatus::Confirmed)->count(),
            'soon' => StockBatch::whereDate('expires_on', '>=', Inventory::today())
                ->whereDate('expires_on', '<=', now('Asia/Ho_Chi_Minh')->addDays(30)->toDateString())
                ->where('quantity', '>', 0)->count(),
            'low' => Product::whereSellableStockBetween(1, 5)->count(),
            'returns' => OrderReturn::where('status', 'pending')->count(),
            'queue' => Order::whereIn('status', [OrderStatus::Pending->value, OrderStatus::Confirmed->value, OrderStatus::DeliveryFailed->value])
                ->oldest('id')->limit(5)->get(),
            'expired' => StockBatch::where('expires_on', '<', Inventory::today())->where('quantity', '>', 0)->count(),
        ]);
    }
}
