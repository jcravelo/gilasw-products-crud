<?php

namespace App\Services\Import;

use App\Models\Status;
use App\Services\Import\Dtos\ImportReport;
use App\Services\Import\Dtos\RowResult;

// products.sku is UNIQUE, so a SKU yields at most one product: exact duplicates
// collapse; conflicting duplicates keep one representative flagged "for check"
// and the variants are reported but not imported.
class DuplicateResolver
{
    /**
     * @param  RowResult[]  $results
     */
    public function resolve(array $results, ImportReport $report): void
    {
        /** @var array<string, RowResult[]> $bySku */
        $bySku = [];
        foreach ($results as $r) {
            if ($r->writable && $r->normalized !== null) {
                $bySku[$r->normalized->sku][] = $r;
            }
        }

        foreach ($bySku as $sku => $group) {
            if (count($group) === 1) {
                continue;
            }

            // Collapse exact duplicates by business-field fingerprint.
            $distinct = [];
            $seen = [];
            foreach ($group as $row) {
                $fp = $row->normalized->fingerprint();
                if (isset($seen[$fp])) {
                    $row->written = false;
                    $row->addReason("exact duplicate of SKU {$sku} — collapsed into the kept row");
                    $report->duplicatesCollapsed++;

                    continue;
                }
                $seen[$fp] = true;
                $distinct[] = $row;
            }

            if (count($distinct) === 1) {
                continue; // only exact duplicates; the single survivor is unchanged
            }

            // Conflicting data for the same SKU: keep one representative for check.
            $report->conflicts++;
            $representative = $distinct[0];
            $representative->statusId = Status::FOR_CHECK;
            $representative->addReason("duplicate SKU with conflicting data — kept as 'for check' representative for analyst review");

            foreach (array_slice($distinct, 1) as $variant) {
                $variant->written = false;
                $variant->addReason("conflicting duplicate of SKU {$sku} — not imported (representative flagged for check)");
            }
        }
    }
}
