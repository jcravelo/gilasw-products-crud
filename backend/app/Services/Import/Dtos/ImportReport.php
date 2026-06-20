<?php

namespace App\Services\Import\Dtos;

use App\Services\Import\Enums\RowOutcome;

// Per-row entries plus rolled-up summary counts for an import run.
final class ImportReport
{
    /** @var RowResult[] */
    public array $rows = [];

    public int $duplicatesCollapsed = 0;

    public int $conflicts = 0;

    public function add(RowResult $row): void
    {
        $this->rows[] = $row;
    }

    public function countByOutcome(RowOutcome $outcome): int
    {
        return count(array_filter($this->rows, fn (RowResult $r) => $r->outcome === $outcome));
    }

    public function productsWritten(): int
    {
        return count(array_filter($this->rows, fn (RowResult $r) => $r->written));
    }

    // status_id => count, across written products.
    public function statusBreakdown(): array
    {
        $out = [];
        foreach ($this->rows as $r) {
            if ($r->written) {
                $out[$r->statusId] = ($out[$r->statusId] ?? 0) + 1;
            }
        }
        ksort($out);

        return $out;
    }

    public function summary(): array
    {
        return [
            'total' => count($this->rows),
            'imported' => $this->countByOutcome(RowOutcome::Imported),
            'normalized' => $this->countByOutcome(RowOutcome::Normalized),
            'quarantined' => $this->countByOutcome(RowOutcome::Quarantined),
            'rejected' => $this->countByOutcome(RowOutcome::Rejected),
            'products_written' => $this->productsWritten(),
            'duplicates_collapsed' => $this->duplicatesCollapsed,
            'conflicts' => $this->conflicts,
            'status_breakdown' => $this->statusBreakdown(),
        ];
    }

    public function toArray(): array
    {
        return [
            'summary' => $this->summary(),
            'rows' => array_map(fn (RowResult $r) => $r->toArray(), $this->rows),
        ];
    }
}
