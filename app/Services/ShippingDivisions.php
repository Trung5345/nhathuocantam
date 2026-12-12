<?php

namespace App\Services;

class ShippingDivisions
{
    private ?array $data = null;

    public function provinces(): array
    {
        return array_map(fn ($province) => $province['name'], $this->data());
    }

    public function wards(?string $province): array
    {
        return $this->data()[$province]['wards'] ?? [];
    }

    private function data(): array
    {
        return $this->data ??= json_decode(
            file_get_contents(database_path('data/shipping-divisions.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        )['provinces'];
    }
}
