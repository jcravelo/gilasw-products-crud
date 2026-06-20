<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Status;
use App\Services\Import\ImportProductsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // status + categories + the 90 malformed staging rows
        $this->seed(DatabaseSeeder::class);
    }

    private function import(): array
    {
        return app(ImportProductsService::class)->import()->summary();
    }

    public function test_it_produces_the_expected_catalog_split(): void
    {
        $summary = $this->import();

        $this->assertSame(90, $summary['total']);
        $this->assertSame(88, $summary['products_written']);
        $this->assertSame(88, Product::count());

        // 81 enable / 6 disable / 1 for-check (BS-021 trio -> 1 representative)
        $this->assertSame(81, $summary['status_breakdown'][Status::ENABLE]);
        $this->assertSame(6, $summary['status_breakdown'][Status::DISABLE]);
        $this->assertSame(1, $summary['status_breakdown'][Status::FOR_CHECK]);
    }

    public function test_outcome_counts_account_for_every_row(): void
    {
        $s = $this->import();

        $this->assertSame(66, $s['imported']);
        $this->assertSame(15, $s['normalized']);
        $this->assertSame(7, $s['quarantined']);
        $this->assertSame(2, $s['rejected']);
        $this->assertSame(1, $s['duplicates_collapsed']);
        $this->assertSame(1, $s['conflicts']);
        // Nothing silently dropped: outcomes sum to the staging total.
        $this->assertSame(
            $s['total'],
            $s['imported'] + $s['normalized'] + $s['quarantined'] + $s['rejected'],
        );
    }

    public function test_no_date_serial_weight_is_ever_stored(): void
    {
        $this->import();

        $this->assertSame(0, Product::where('weight_kg', '>', 1000)->count());
        // CT-005 carried a 46146 serial weight -> stored as null, still enabled.
        $ct = Product::where('sku', 'CT-005')->first();
        $this->assertNull($ct->weight_kg);
        $this->assertSame(Status::ENABLE, $ct->status_id);
    }

    public function test_negative_stock_is_clamped_and_row_disabled(): void
    {
        $this->import();

        $dl = Product::where('sku', 'DL-007')->first();
        $this->assertSame(0, $dl->stock);
        $this->assertSame(Status::DISABLE, $dl->status_id);
    }

    public function test_duplicate_sku_collapses_to_one_for_check_product(): void
    {
        $this->import();

        $bs = Product::where('sku', 'BS-021')->get();
        $this->assertCount(1, $bs);
        $this->assertSame(Status::FOR_CHECK, $bs->first()->status_id);
    }

    public function test_import_is_idempotent(): void
    {
        $this->import();
        $this->import(); // re-run

        $this->assertSame(88, Product::count());
    }
}
