<?php

namespace App\Services\Import;

use App\Services\Import\Dtos\RawRow;
use Illuminate\Support\Facades\DB;

// Reads staging rows as inert strings; values are never evaluated or used to build SQL.
class StagingReader
{
    /** @return RawRow[] */
    public function read(): array
    {
        return DB::table('seed_products')
            ->orderBy('id')
            ->get()
            ->map(fn ($r) => new RawRow(
                stagingId: (int) $r->id,
                name: $this->str($r->name),
                sku: $this->str($r->sku),
                description: $this->str($r->description),
                categoryId: $this->str($r->category_id),
                price: $this->str($r->price),
                stock: $this->str($r->stock),
                weightKg: $this->str($r->weight_kg),
                statusId: (int) $r->status_id,
            ))
            ->all();
    }

    private function str(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
