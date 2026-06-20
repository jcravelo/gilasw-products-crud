<?php

namespace App\Services\Import;

use App\Models\Product;
use App\Services\Import\Dtos\RowResult;
use Illuminate\Support\Facades\Log;

// Idempotent: keyed on unique SKU via updateOrCreate. Each write is isolated so
// one failure can't abort the run.
class ProductWriter
{
    /**
     * @param  RowResult[]  $results
     */
    public function write(array $results): void
    {
        foreach ($results as $result) {
            if (! $result->written || $result->normalized === null) {
                continue;
            }

            $row = $result->normalized;

            try {
                Product::updateOrCreate(
                    ['sku' => $row->sku],
                    [
                        'name' => $row->name,
                        'description' => $row->description,
                        'category_id' => $row->categoryId,
                        'status_id' => $result->statusId,
                        'price' => $row->price,
                        'stock' => $row->stock,
                        'weight_kg' => $row->weightKg,
                    ],
                );
            } catch (\Throwable $e) {
                $result->written = false;
                $result->addReason('write failed: '.$e->getMessage());
                Log::warning('Product import write failed', [
                    'sku' => $row->sku,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
