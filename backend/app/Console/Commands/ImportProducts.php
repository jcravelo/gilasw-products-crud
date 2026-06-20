<?php

namespace App\Console\Commands;

use App\Services\Import\ImportProductsService;
use Illuminate\Console\Command;

class ImportProducts extends Command
{
    protected $signature = 'products:import';

    protected $description = 'Import products from the seed_products staging table through the normalize/validate/dedup/report pipeline';

    public function handle(ImportProductsService $service): int
    {
        $this->info('Running product import pipeline...');

        $report = $service->import();
        $summary = $report->summary();

        $this->newLine();
        $this->line('<info>Import summary</info>');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total staging rows', $summary['total']],
                ['Imported (clean)', $summary['imported']],
                ['Normalized (auto-fixed)', $summary['normalized']],
                ['Quarantined (disabled/for-check)', $summary['quarantined']],
                ['Rejected (not imported)', $summary['rejected']],
                ['Products written', $summary['products_written']],
                ['Duplicates collapsed', $summary['duplicates_collapsed']],
                ['Conflicts', $summary['conflicts']],
            ],
        );

        $breakdown = $summary['status_breakdown'];
        $this->line(sprintf(
            'Status breakdown — enabled: %d, disabled: %d, for-check: %d',
            $breakdown[1] ?? 0,
            $breakdown[0] ?? 0,
            $breakdown[2] ?? 0,
        ));

        return self::SUCCESS;
    }
}
