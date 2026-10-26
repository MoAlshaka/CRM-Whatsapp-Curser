<?php

namespace App\Actions\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Excel\ExcelService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ImportProductsAction
{
    public function __construct(
        private readonly ExcelService $excel,
    ) {}

    /**
     * @return array{
     *     imported: int,
     *     updated: int,
     *     skipped: int,
     *     errors: array<string>
     * }
     */
    public function execute(Tenant $tenant, User $actor, string $filePath): array
    {
        $rows = $this->excel->import($filePath);

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $data = $this->normalizeRow($row);

            $name = trim($data['name']);
            if ($name === '') {
                $skipped++;
                $errors[] = "سطر {$rowNumber}: اسم المنتج مفقود";
                continue;
            }

            $sku = trim($data['sku']) !== '' ? trim($data['sku']) : null;
            $barcode = trim($data['barcode']) !== '' ? trim($data['barcode']) : null;
            $salePrice = (float) $data['sale_price'];
            $costPrice = (float) $data['cost_price'];
            $stock = (int) $data['stock'];
            $status = in_array($data['status'], ['active', 'inactive'], true) ? $data['status'] : 'active';

            DB::transaction(function () use ($tenant, $name, $sku, $barcode, $data, $salePrice, $costPrice, $stock, $status, &$imported, &$updated) {
                $categoryId = null;
                if (trim($data['category']) !== '') {
                    $categoryName = trim($data['category']);
                    $category = Category::query()->firstOrCreate(
                        ['tenant_id' => $tenant->id, 'name' => $categoryName],
                        ['slug' => Str::slug($categoryName) ?: 'cat-'.uniqid()]
                    );
                    $categoryId = $category->id;
                }

                $existing = null;
                if ($sku !== null) {
                    $existing = Product::query()
                        ->where('tenant_id', $tenant->id)
                        ->where('sku', $sku)
                        ->first();
                }

                if ($existing) {
                    $existing->forceFill([
                        'name' => $name,
                        'category_id' => $categoryId ?? $existing->category_id,
                        'barcode' => $barcode ?? $existing->barcode,
                        'sale_price' => $salePrice,
                        'cost_price' => $costPrice,
                        'stock_quantity' => $stock,
                        'status' => $status,
                    ])->save();
                    $updated++;
                } else {
                    Product::query()->create([
                        'tenant_id' => $tenant->id,
                        'category_id' => $categoryId,
                        'name' => $name,
                        'sku' => $sku,
                        'barcode' => $barcode,
                        'sale_price' => $salePrice,
                        'cost_price' => $costPrice,
                        'stock_quantity' => $stock,
                        'reorder_level' => 5,
                        'stock_enabled' => true,
                        'status' => $status,
                    ]);
                    $imported++;
                }
            });
        }

        return [
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 10),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{name: string, sku: string, barcode: string, category: string, sale_price: float|string, cost_price: float|string, stock: int|string, status: string}
     */
    private function normalizeRow(array $row): array
    {
        $normalized = [
            'name' => '',
            'sku' => '',
            'barcode' => '',
            'category' => '',
            'sale_price' => 0,
            'cost_price' => 0,
            'stock' => 0,
            'status' => 'active',
        ];

        foreach ($row as $key => $value) {
            $cleanedKey = mb_strtolower(trim((string) $key));
            $val = trim((string) $value);

            if (in_array($cleanedKey, ['الاسم', 'اسم المنتج', 'اسم', 'name', 'product name', 'product_name'], true)) {
                $normalized['name'] = $val;
            } elseif (in_array($cleanedKey, ['sku', 'كود', 'كود المنتج', 'رمز المنتج'], true)) {
                $normalized['sku'] = $val;
            } elseif (in_array($cleanedKey, ['barcode', 'بار كود', 'باركود'], true)) {
                $normalized['barcode'] = $val;
            } elseif (in_array($cleanedKey, ['التصنيف', 'القسم', 'category', 'category name'], true)) {
                $normalized['category'] = $val;
            } elseif (in_array($cleanedKey, ['سعر البيع', 'السعر', 'سعر', 'sale price', 'sale_price', 'price'], true)) {
                $normalized['sale_price'] = $val;
            } elseif (in_array($cleanedKey, ['سعر التكلفة', 'التكلفة', 'تكلفة', 'cost price', 'cost_price', 'cost'], true)) {
                $normalized['cost_price'] = $val;
            } elseif (in_array($cleanedKey, ['المخزون', 'الكمية', 'كمية المخزون', 'stock', 'quantity', 'stock_quantity'], true)) {
                $normalized['stock'] = $val;
            } elseif (in_array($cleanedKey, ['الحالة', 'status'], true)) {
                $normalized['status'] = $val;
            }
        }

        return $normalized;
    }
}
