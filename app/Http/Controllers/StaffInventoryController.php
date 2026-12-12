<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\Inventory;
use Illuminate\Http\Request;

class StaffInventoryController extends Controller
{
    public function index(Request $request)
    {
        $term = trim(mb_substr($request->string('q')->toString(), 0, 100));
        $stockFilter = $request->string('stock')->toString();
        $products = Product::with('photos')->withSellableStock()->search($term)
            ->when($stockFilter === 'low', fn ($query) => $query->whereSellableStockBetween(1, 5))
            ->when($stockFilter === 'empty', fn ($query) => $query->whereSellableStockBetween(0, 0))
            ->when($stockFilter === 'soon', fn ($query) => $query->whereHas('batches', fn ($batches) => $batches
                ->where('quantity', '>', 0)->whereDate('expires_on', '>=', Inventory::today())
                ->whereDate('expires_on', '<=', now('Asia/Ho_Chi_Minh')->addDays(30)->toDateString())))
            ->when($stockFilter === 'expired', fn ($query) => $query->whereHas('expiredBatches', fn ($batches) => $batches->where('quantity', '>', 0)))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('staff.inventory.index', compact('term', 'products', 'stockFilter'));
    }

    public function show(Product $product)
    {
        $product->loadSellableStock();
        $product->load('photos');
        $batches = $product->batches()->orderBy('expires_on')->orderBy('id')->get();
        $movements = StockMovement::where('product_id', $product->id)->latest('id')->paginate(10);

        return view('staff.inventory.show', [
            'product' => $product,
            'batches' => $batches,
            'movements' => $movements,
            'legacyStock' => $product->stock - $batches->sum('quantity'),
            'today' => Inventory::today(),
        ]);
    }

    public function receive(Request $request, Product $product, Inventory $inventory)
    {
        $data = $request->validate([
            'lot_number' => ['required', 'string', 'max:60'],
            'expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Inventory::today()],
            'quantity' => ['required', 'integer', 'between:1,100000'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $inventory->receive($product, $data, $request->user()->id);

        return back()->with('success', 'Đã nhập kho.');
    }

    public function issue(Request $request, Product $product, Inventory $inventory)
    {
        $data = $request->validate([
            'batch_id' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:1,100000'],
            'note' => ['required', 'string', 'max:300'],
        ]);

        $inventory->issue($product, $data, $request->user()->id);

        return back()->with('success', 'Đã xuất kho.');
    }

    public function editBatch(Product $product, StockBatch $batch)
    {
        return view('staff.inventory.edit-batch', compact('product', 'batch'));
    }

    public function updateBatch(Request $request, Product $product, StockBatch $batch, Inventory $inventory)
    {
        $data = $request->validate([
            'lot_number' => ['required', 'string', 'max:60'],
            'expires_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['required', 'string', 'max:130'],
        ]);
        $inventory->correctBatch($product, $batch, $data, $request->user()->id);

        return redirect()->route($request->routeIs('admin.*') ? 'admin.inventory.show' : 'staff.inventory.show', $product)
            ->with('success', 'Đã cập nhật thông tin lô.');
    }
}
