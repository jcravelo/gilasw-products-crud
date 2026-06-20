<?php

namespace App\Services\Import;

use App\Models\Status;
use App\Services\Import\Dtos\NormalizedRow;
use App\Services\Import\Dtos\RowResult;

// Hard rejections plus defensive status gating: risky-but-valid rows import
// disabled / for-check rather than live.
class RowValidator
{
    /**
     * @param  int[]  $validCategoryIds
     */
    public function validate(NormalizedRow $row, RowResult $result, array $validCategoryIds): void
    {
        $result->normalized = $row;
        $reject = [];

        if ($row->name === '') {
            $reject[] = 'missing required name';
        }

        if ($row->sku === '') {
            $reject[] = 'missing required sku';
        }

        if ($row->price === null) {
            $reject[] = 'invalid price (not a number)';
        }

        if ($row->stock === null) {
            $reject[] = 'invalid stock (not an integer)';
        }

        if ($row->categoryId === null) {
            $reject[] = 'missing or non-numeric category';
        } elseif (! in_array($row->categoryId, $validCategoryIds, true)) {
            $reject[] = "category {$row->categoryId} does not exist";
        }

        if ($reject !== []) {
            foreach ($reject as $reason) {
                $result->addReason($reason);
            }
            $result->writable = false;

            return;
        }

        $result->writable = true;
        $result->statusId = $this->gateStatus($row, $result);
    }

    // Carry the staging status, but take the stricter state when a defect makes
    // the product not sellable. for-check is left for the dedup stage to own.
    private function gateStatus(NormalizedRow $row, RowResult $result): int
    {
        $base = $row->statusId;

        $disableReasons = [];
        if ($row->price !== null && (float) $row->price === 0.0) {
            $disableReasons[] = 'price is 0.00 (no price) — not sellable';
        }
        if ($row->stock === 0) {
            $disableReasons[] = 'stock is 0 (out of stock) — not sellable';
        }

        if ($disableReasons !== [] && $base !== Status::FOR_CHECK) {
            foreach ($disableReasons as $reason) {
                $result->addReason($reason);
            }

            return Status::DISABLE;
        }

        if ($base === Status::DISABLE) {
            $result->addReason('carried disabled status from source');
        } elseif ($base === Status::FOR_CHECK) {
            $result->addReason('flagged for analyst review (for check)');
        }

        return $base;
    }
}
