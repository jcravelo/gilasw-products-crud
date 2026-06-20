<?php

namespace App\Services\Import\Dtos;

// An auditable record of a single normalization, surfaced in the import report.
final class FieldChange
{
    public function __construct(
        public readonly string $field,
        public readonly ?string $original,
        public readonly ?string $normalized,
        public readonly string $rule,
    ) {}

    public function toArray(): array
    {
        return [
            'field' => $this->field,
            'original' => $this->original,
            'normalized' => $this->normalized,
            'rule' => $this->rule,
        ];
    }
}
