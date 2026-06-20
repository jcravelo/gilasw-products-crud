<?php

namespace App\Services\Import;

use App\Services\Import\Dtos\FieldChange;
use App\Services\Import\Dtos\NormalizedRow;
use App\Services\Import\Dtos\RawRow;
use App\Services\Import\Dtos\RowResult;

class RowNormalizer
{
    // Heaviest real item is ~35 kg; corrupted cells hold Excel date serials (~46,000).
    private const MAX_PLAUSIBLE_WEIGHT_KG = 1000.0;

    public function normalize(RawRow $raw, RowResult $result): NormalizedRow
    {
        return new NormalizedRow(
            stagingId: $raw->stagingId,
            name: $this->name($raw, $result),
            sku: trim((string) $raw->sku),
            description: $this->description($raw),
            categoryId: $this->categoryId($raw),
            price: $this->price($raw, $result),
            stock: $this->stock($raw, $result),
            weightKg: $this->weight($raw, $result),
            statusId: $raw->statusId,
        );
    }

    private function name(RawRow $raw, RowResult $result): string
    {
        $original = $raw->name ?? '';
        $trimmed = trim($original);

        // Whitespace-only collapses to empty so the validator rejects it.
        if ($trimmed !== '' && preg_replace('/\s+/u', '', $trimmed) === '') {
            $trimmed = '';
        }

        if ($trimmed !== $original) {
            $result->addChange(new FieldChange('name', $original, $trimmed, 'trim'));
        }

        return $trimmed;
    }

    private function description(RawRow $raw): ?string
    {
        $trimmed = trim($raw->description ?? '');

        return $trimmed === '' ? null : $trimmed;
    }

    private function categoryId(RawRow $raw): ?int
    {
        $value = trim((string) $raw->categoryId);

        return preg_match('/^\d+$/', $value) ? (int) $value : null;
    }

    private function price(RawRow $raw, RowResult $result): ?string
    {
        $original = (string) $raw->price;
        $stripped = trim(preg_replace('/^[\s$€£¥]+/u', '', $original));

        if ($stripped !== trim($original)) {
            $result->addChange(new FieldChange('price', $original, $stripped, 'currency-strip'));
        }

        if (! is_numeric($stripped)) {
            $result->addChange(new FieldChange('price', $original, null, 'price-not-numeric'));

            return null;
        }

        return $stripped;
    }

    private function stock(RawRow $raw, RowResult $result): ?int
    {
        $original = trim((string) $raw->stock);

        if (! preg_match('/^-?\d+$/', $original)) {
            $result->addChange(new FieldChange('stock', $original, null, 'stock-not-integer'));

            return null;
        }

        $value = (int) $original;

        // Negative stock is impossible inventory; clamp to 0.
        if ($value < 0) {
            $result->addChange(new FieldChange('stock', $original, '0', 'negative-stock-clamp'));

            return 0;
        }

        return $value;
    }

    private function weight(RawRow $raw, RowResult $result): ?string
    {
        $original = trim((string) $raw->weightKg);

        if ($original === '') {
            $result->addChange(new FieldChange('weight_kg', $raw->weightKg, null, 'missing-weight'));

            return null;
        }

        if (! is_numeric($original)) {
            $result->addChange(new FieldChange('weight_kg', $original, null, 'weight-not-numeric'));

            return null;
        }

        // Implausibly large value = corrupted Excel date serial; drop it.
        if ((float) $original > self::MAX_PLAUSIBLE_WEIGHT_KG) {
            $result->addChange(new FieldChange('weight_kg', $original, null, 'date-serial-weight-rejected'));

            return null;
        }

        return $original;
    }
}
