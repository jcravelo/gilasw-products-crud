<?php

namespace App\Services\Import\Dtos;

use App\Services\Import\Enums\RowOutcome;

// The per-row record threaded through the pipeline; finalizes to one RowOutcome.
final class RowResult
{
    /** @var FieldChange[] */
    public array $changes = [];

    /** @var string[] */
    public array $reasons = [];

    public ?NormalizedRow $normalized = null;

    // Eligible to write (after validation); written = actually persisted (after dedup).
    public bool $writable = false;

    public bool $written = false;

    public int $statusId = 0;

    public RowOutcome $outcome = RowOutcome::Rejected;

    public function __construct(
        public readonly int $stagingId,
        public readonly ?string $sku,
    ) {}

    public function addChange(FieldChange $change): void
    {
        $this->changes[] = $change;
    }

    public function addReason(string $reason): void
    {
        $this->reasons[] = $reason;
    }

    public function hasChanges(): bool
    {
        return $this->changes !== [];
    }

    public function finalize(int $enabledStatusId): void
    {
        if (! $this->written) {
            $this->outcome = RowOutcome::Rejected;

            return;
        }

        if ($this->statusId !== $enabledStatusId) {
            $this->outcome = RowOutcome::Quarantined;

            return;
        }

        $this->outcome = $this->hasChanges() ? RowOutcome::Normalized : RowOutcome::Imported;
    }

    public function toArray(): array
    {
        return [
            'staging_id' => $this->stagingId,
            'sku' => $this->sku,
            'name' => $this->normalized?->name,
            'outcome' => $this->outcome->value,
            'status_id' => $this->written ? $this->statusId : null,
            'reasons' => $this->reasons,
            'changes' => array_map(fn (FieldChange $c) => $c->toArray(), $this->changes),
        ];
    }
}
