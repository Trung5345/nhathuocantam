<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Services\Inventory;
use App\Services\ProductPhoto as PhotoStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'brand_id', 'name', 'sku', 'price', 'stock', 'unit', 'description', 'image', 'product_type',
        'online_enabled', 'source_url', 'source_checked_on', 'registration_number', 'manufacturer', 'dosage_form',
        'information_source_url', 'price_source_url',
        'strength', 'ingredients', 'packaging', 'indications', 'directions', 'contraindications', 'side_effects', 'warnings', 'price_kind',
        'price_collected_on', 'image_source_url', 'image_license', 'image_credit', 'packaging_reference_url',
        'supplier_id', 'compare_at_price', 'sale_units', 'storage_instructions', 'health_topic', 'health_topic_source_url',
    ];

    protected $attributes = ['product_type' => 'demo', 'online_enabled' => false, 'price_kind' => 'simulated'];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'online_enabled' => 'boolean',
            'source_checked_on' => 'date',
            'price_collected_on' => 'date',
            'sale_units' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->search_name = Str::lower(Str::ascii($product->name));
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('id');
    }

    public function unitsForSale(): array
    {
        return [$this->unit => 1] + ($this->sale_units ?? []);
    }

    public function canBuyOnline(): bool
    {
        return $this->price > 0 && $this->price_kind !== 'missing' && match ($this->product_type) {
            ProductType::Demo => true,
            ProductType::OTC, ProductType::NonDrug => $this->online_enabled && $this->source_url && $this->source_checked_on,
            default => false,
        };
    }

    public function purchaseRestriction(): string
    {
        return match ($this->product_type) {
            ProductType::Prescription => 'Thuốc kê đơn · Không bán qua website',
            ProductType::Unverified => 'Chưa xác minh phân loại',
            default => 'Chỉ dùng để tra cứu',
        };
    }

    public function priceLabel(): ?string
    {
        if ($this->product_type === ProductType::OTC && $this->canBuyOnline()) {
            return 'Giá bán';
        }

        return match ($this->price_kind) {
            'reference' => 'Giá tham khảo · '.($this->price_collected_on?->format('d/m/Y') ?? 'Cần bổ sung ngày thu thập'),
            'missing' => $this->product_type === ProductType::Prescription ? 'Chưa có giá tại Việt Nam' : 'Chưa có giá',
            'simulated' => $this->product_type === ProductType::OTC ? 'Giá danh mục' : null,
            default => null,
        };
    }

    public function foreignPriceReference(): ?array
    {
        if ($this->price_kind !== 'missing' || $this->product_type !== ProductType::Prescription) {
            return null;
        }

        return config('foreign-drug-prices.products.'.$this->sku);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    public function expiredBatches(): HasMany
    {
        return $this->batches()->where('expires_on', '<', Inventory::today());
    }

    public function scopeWithSellableStock(Builder $query): Builder
    {
        return $query->withSum('expiredBatches as expired_stock', 'quantity');
    }

    public function scopeWhereSellableStockBetween(Builder $query, int $minimum, int $maximum): Builder
    {
        $expired = StockBatch::query()->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('stock_batches.product_id', 'products.id')
            ->where('expires_on', '<', Inventory::today());

        return $query->whereRaw('(products.stock - ('.$expired->toSql().')) BETWEEN ? AND ?',
            [...$expired->getBindings(), $minimum, $maximum]);
    }

    public function scopePurchasableInStock(Builder $query): Builder
    {
        return $query->where('price', '>', 0)->where('price_kind', '!=', 'missing')
            ->where(fn (Builder $types) => $types->where('product_type', ProductType::Demo)
                ->orWhere(fn (Builder $retail) => $retail->whereIn('product_type', [ProductType::OTC, ProductType::NonDrug])
                    ->where('online_enabled', true)->where('source_url', '!=', '')->whereNotNull('source_checked_on')))
            ->whereSellableStockBetween(1, PHP_INT_MAX);
    }

    public function loadSellableStock(): void
    {
        $this->loadSum('expiredBatches as expired_stock', 'quantity');
    }

    public function sellableStock(): int
    {
        return $this->stock - (int) $this->expired_stock;
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        if ($term === '') {
            return $query;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower(Str::ascii($term))).'%';

        return $query->where(function (Builder $matches) use ($pattern) {
            $matches->whereRaw("search_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(sku) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(registration_number) LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(ingredients) LIKE ? ESCAPE '!'", [$pattern]);
        });
    }

    public function scopeVisibleInCatalog(Builder $query): Builder
    {
        $paths = array_filter([
            ...Storage::disk('public')->files('products'),
            ...Storage::disk('local')->files('product-images'),
        ], fn (string $path) => PhotoStorage::disk($path) !== null);

        return $query->where(fn (Builder $visible) => $visible->whereIn('image', $paths)
            ->orWhereHas('photos', fn (Builder $photos) => $photos->whereIn('path', $paths)));
    }

    public function imageUrl(): string
    {
        return $this->photoUrls()[0] ?? $this->photoPlaceholderUrl();
    }

    /** @return list<string> */
    public function photoUrls(): array
    {
        $urls = [];
        if ($this->photoExists($this->image)) {
            $urls[] = route('product-image', $this, false).'?v='.$this->updated_at?->getTimestamp();
        }
        foreach ($this->photos as $photo) {
            if ($this->photoExists($photo->path)) {
                $urls[] = route('product-gallery-image', [$this, $photo], false);
            }
        }

        return $urls;
    }

    private function photoExists(?string $path): bool
    {
        $disk = PhotoStorage::disk($path);

        return $disk !== null && Storage::disk($disk)->exists($path);
    }

    public function photoPlaceholderUrl(): string
    {
        $illustration = match ($this->product_type) {
            ProductType::OTC, ProductType::Prescription => 'medicine',
            ProductType::NonDrug => 'care',
            default => 'general',
        };

        return asset("images/catalog-{$illustration}.webp");
    }
}
