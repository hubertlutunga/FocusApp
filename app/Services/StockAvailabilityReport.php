<?php

declare(strict_types=1);

namespace App\Services;

final class StockAvailabilityReport
{
    public function __construct(
        public readonly array $products,
        public readonly string $locationName,
        public readonly bool $isShopStock,
        public readonly string $generatedAt
    ) {
    }

    public function columns(): array
    {
        $columns = [
            'product' => 'Produit',
            'unit' => 'Unité',
            'available' => 'Disponible',
        ];

        if ($this->isShopStock) {
            $columns['central'] = 'Stock gén.';
        }

        $columns['minimum'] = 'Seuil min.';

        return $columns;
    }

    public function rows(): array
    {
        $rows = [];
        foreach ($this->products as $product) {
            $name = trim((string) $product['name']);
            $sku = trim((string) $product['sku']);
            $row = [
                'product' => $sku !== '' ? $name . ' (' . $sku . ')' : $name,
                'unit' => (string) ($product['unit_symbol'] ?: $product['unit_name']),
                'available' => (float) $product['current_stock'],
            ];
            if ($this->isShopStock) {
                $row['central'] = (float) $product['central_stock'];
            }
            $row['minimum'] = (float) $product['minimum_stock'];
            $rows[] = $row;
        }

        return $rows;
    }
}
