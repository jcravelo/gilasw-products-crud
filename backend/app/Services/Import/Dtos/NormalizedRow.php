<?php

namespace App\Services\Import\Dtos;

// A staging row after type-coercion. Uncoercible fields are null. price/weightKg
// stay as numeric strings to avoid binary-float money errors.
final class NormalizedRow
{
    public function __construct(
        public readonly int $stagingId,
        public readonly string $name,
        public readonly string $sku,
        public readonly ?string $description,
        public readonly ?int $categoryId,
        public readonly ?string $price,
        public readonly ?int $stock,
        public readonly ?string $weightKg,
        public readonly int $statusId,
    ) {}

    // Fingerprint of business fields, for detecting exact duplicates.
    public function fingerprint(): string
    {
        return implode('|', [
            $this->name,
            $this->sku,
            $this->description ?? '',
            $this->categoryId ?? '',
            $this->price ?? '',
            $this->stock ?? '',
            $this->weightKg ?? '',
        ]);
    }
}
