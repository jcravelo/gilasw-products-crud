<?php

namespace Tests\Unit;

use App\Services\Import\Dtos\RawRow;
use App\Services\Import\Dtos\RowResult;
use App\Services\Import\RowNormalizer;
use PHPUnit\Framework\TestCase;

class RowNormalizerTest extends TestCase
{
    private function normalize(array $overrides = []): array
    {
        $raw = new RawRow(
            stagingId: $overrides['stagingId'] ?? 1,
            name: $overrides['name'] ?? 'Widget',
            sku: $overrides['sku'] ?? 'WD-001',
            description: $overrides['description'] ?? 'A widget',
            categoryId: $overrides['categoryId'] ?? '1',
            price: $overrides['price'] ?? '10.00',
            stock: $overrides['stock'] ?? '5',
            weightKg: $overrides['weightKg'] ?? '0.5',
            statusId: $overrides['statusId'] ?? 1,
        );
        $result = new RowResult($raw->stagingId, $raw->sku);
        $normalized = (new RowNormalizer)->normalize($raw, $result);

        return [$normalized, $result];
    }

    public function test_it_strips_currency_symbol_from_price(): void
    {
        [$n, $r] = $this->normalize(['price' => '$29.99']);

        $this->assertSame('29.99', $n->price);
        $this->assertContains('currency-strip', array_map(fn ($c) => $c->rule, $r->changes));
    }

    public function test_non_numeric_price_becomes_null(): void
    {
        [$n] = $this->normalize(['price' => 'free']);

        $this->assertNull($n->price);
    }

    public function test_negative_stock_is_clamped_to_zero(): void
    {
        [$n, $r] = $this->normalize(['stock' => '-5']);

        $this->assertSame(0, $n->stock);
        $this->assertContains('negative-stock-clamp', array_map(fn ($c) => $c->rule, $r->changes));
    }

    public function test_date_serial_weight_is_rejected_as_null(): void
    {
        [$n, $r] = $this->normalize(['weightKg' => '46146.0']);

        $this->assertNull($n->weightKg);
        $this->assertContains('date-serial-weight-rejected', array_map(fn ($c) => $c->rule, $r->changes));
    }

    public function test_empty_weight_becomes_null_and_is_flagged(): void
    {
        [$n, $r] = $this->normalize(['weightKg' => '']);

        $this->assertNull($n->weightKg);
        $this->assertContains('missing-weight', array_map(fn ($c) => $c->rule, $r->changes));
    }

    public function test_plausible_weight_is_kept_unchanged(): void
    {
        [$n, $r] = $this->normalize(['weightKg' => '35.0']);

        $this->assertSame('35.0', $n->weightKg);
        $this->assertSame([], $r->changes);
    }

    public function test_name_is_trimmed(): void
    {
        [$n] = $this->normalize(['name' => '  Widget  ']);

        $this->assertSame('Widget', $n->name);
    }

    public function test_whitespace_only_name_collapses_to_empty(): void
    {
        [$n] = $this->normalize(['name' => "   \t  "]);

        $this->assertSame('', $n->name);
    }

    public function test_category_id_parses_to_int_or_null(): void
    {
        [$resolved] = $this->normalize(['categoryId' => '9']);
        $this->assertSame(9, $resolved->categoryId);

        [$empty] = $this->normalize(['categoryId' => '']);
        $this->assertNull($empty->categoryId);
    }
}
