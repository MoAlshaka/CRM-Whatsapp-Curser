<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\Tenant;
use App\Services\Excel\ExcelService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportProductsAction
{
    public function __construct(
        private readonly ExcelService $excel,
    ) {}

    /**
     * @param  array{search?: string, status?: string, category_id?: int|string}  $filters
     */
    public function execute(Tenant $tenant, array $filters = []): StreamedResponse
    {
        $generator = function () use ($tenant, $filters) {
            $query = Product::query()
                ->where('tenant_id', $tenant->id)
                ->with('category')
                ->latest('id');

            if (! empty($filters['search'])) {
                $term = trim($filters['search']);
                $query->where(function ($builder) use ($term): void {
                    $builder->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%");
                });
            }

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (! empty($filters['category_id'])) {
                $query->where('category_id', (int) $filters['category_id']);
            }

            foreach ($query->cursor() as $product) {
                yield [
                    __('products.col_name') => $product->name,
                    __('products.col_sku') => $product->sku ?? '',
                    'Barcode' => $product->barcode ?? '',
                    __('products.col_category') => $product->category?->name ?? '',
                    __('products.col_sale_price') => (float) $product->sale_price,
                    __('products.col_cost_price') => (float) $product->cost_price,
                    __('products.col_stock') => (int) $product->stock_quantity,
                    __('products.col_status') => $product->status instanceof \BackedEnum ? $product->status->value : (string) $product->status,
                ];
            }
        };

        $filename = 'products-'.now()->format('Y-m-d-His').'.xlsx';

        return $this->excel->download($generator(), $filename);
    }

    /**
     * Download a sample product import template.
     */
    public function downloadSample(): StreamedResponse
    {
        $sampleRows = [
            [
                __('products.col_name') => 'قميص أبيض قطن',
                __('products.col_sku') => 'SHIRT-WHT-01',
                'Barcode' => '123456789012',
                __('products.col_category') => 'ملابس رجالي',
                __('products.col_sale_price') => 450.00,
                __('products.col_cost_price') => 280.00,
                __('products.col_stock') => 50,
                __('products.col_status') => 'active',
            ],
            [
                __('products.col_name') => 'بنطلون جينز كلاسيك',
                __('products.col_sku') => 'JEAN-BLU-02',
                'Barcode' => '123456789013',
                __('products.col_category') => 'ملابس رجالي',
                __('products.col_sale_price') => 650.00,
                __('products.col_cost_price') => 400.00,
                __('products.col_stock') => 30,
                __('products.col_status') => 'active',
            ],
        ];

        return $this->excel->download($sampleRows, 'products-sample-template.xlsx');
    }
}
