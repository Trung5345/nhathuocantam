<?php

namespace Tests;

use App\Models\Product;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function addCatalogPhoto(Product ...$products): void
    {
        Storage::fake('public')->put('products/test-product.webp', 'fixture');
        foreach ($products as $product) {
            $product->update(['image' => 'products/test-product.webp']);
        }
    }

    protected function startWorkShift(User ...$users): void
    {
        foreach ($users as $user) {
            WorkShift::create([
                'user_id' => $user->id,
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHour(),
            ]);
        }
    }
}
