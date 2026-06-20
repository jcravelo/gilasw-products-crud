<?php

namespace App\Services\Import\Dtos;

// One untrusted staging row; every data field is a raw string until the pipeline coerces it.
final class RawRow
{
    public function __construct(
        public readonly int $stagingId,
        public readonly ?string $name,
        public readonly ?string $sku,
        public readonly ?string $description,
        public readonly ?string $categoryId,
        public readonly ?string $price,
        public readonly ?string $stock,
        public readonly ?string $weightKg,
        public readonly int $statusId,
    ) {}
}
