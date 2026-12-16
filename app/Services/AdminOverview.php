<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusUpdate;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\StockBatch;
use App\Models\User;

class AdminOverview
{
    public function revenue(int $days): array
    {
        $today = now('Asia/Ho_Chi_Minh')->toImmutable()->startOfDay();
        $start = $today->subDays($days - 1);
        $revenueDays = [];

        for ($date = $start; $date <= $today; $date = $date->addDay()) {
            $revenueDays[$date->toDateString()] = ['label' => $date->format('d/m'), 'total' => 0];
        }
        $completed = OrderStatusUpdate::query()
            ->join('orders', 'orders.id', '=', 'order_status_updates.order_id')
            ->where('order_status_updates.status', OrderStatus::Completed)
            ->whereBetween('order_status_updates.created_at', [$start->utc(), $today->endOfDay()->utc()])
            ->select(['order_status_updates.created_at', 'orders.total'])
            ->cursor();
        foreach ($completed as $entry) {
            $date = $entry->created_at->timezone('Asia/Ho_Chi_Minh')->toDateString();
            $revenueDays[$date]['total'] += $entry->total;
        }

        $dailyTotals = array_column($revenueDays, 'total');

        return [
            'days' => $days,
            'today' => $today,
            'revenueDays' => $revenueDays,
            'periodRevenue' => array_sum($dailyTotals),
            'peakRevenue' => max($dailyTotals),
        ];
    }

    public function data(int $days): array
    {
        $revenueReport = $this->revenue($days);
        $today = $revenueReport['today'];
        $stock = [
            'available' => ['label' => 'Còn hàng', 'count' => 0, 'color' => '#158477'],
            'low' => ['label' => 'Sắp hết (1–5)', 'count' => 0, 'color' => '#d59237'],
            'empty' => ['label' => 'Hết hàng', 'count' => 0, 'color' => '#d56d70'],
        ];
        foreach (Product::select(['id', 'stock'])->withSellableStock()->cursor() as $product) {
            $quantity = $product->sellableStock();
            $stock[$quantity <= 0 ? 'empty' : ($quantity <= 5 ? 'low' : 'available')]['count']++;
        }

        $expiring = StockBatch::with('product:id,name')
            ->where('quantity', '>', 0)
            ->where('expires_on', '<', $today->addDays(31)->toDateString())
            ->orderBy('expires_on')->orderBy('id')->limit(5)->get();
        $topProducts = OrderItem::query()->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Completed))
            ->select('product_id')->selectRaw('MAX(product_name) AS product_name, SUM(quantity) AS units_sold')
            ->groupBy('product_id')->groupByRaw('CASE WHEN product_id IS NULL THEN product_name END')
            ->orderByDesc('units_sold')->orderBy('product_name')->orderBy('product_id')->limit(5)->get();
        $topProductDetails = Product::with('photos')->whereKey($topProducts->pluck('product_id')->filter()->all())
            ->get()->keyBy('id');

        return $revenueReport + [
            'stock' => $stock,
            'products' => array_sum(array_column($stock, 'count')),
            'categories' => Category::count(),
            'users' => User::count(),
            'orders' => Order::count(),
            'promotions' => Promotion::active()->count(),
            'revenue' => Order::where('status', OrderStatus::Completed)->sum('total'),
            'statusTotals' => Order::query()->selectRaw('status, COUNT(*) AS total_orders')->groupBy('status')->pluck('total_orders', 'status'),
            'topProducts' => $topProducts,
            'topProductDetails' => $topProductDetails,
            'recentOrders' => Order::latest('id')->limit(5)->get(['id', 'status', 'created_at', 'total']),
            'expiring' => $expiring,
        ];
    }
}
