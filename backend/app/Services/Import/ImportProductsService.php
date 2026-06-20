<?php

namespace App\Services\Import;

use App\Models\Category;
use App\Models\Status;
use App\Services\Import\Dtos\ImportReport;
use App\Services\Import\Dtos\RowResult;

// Orchestrates the import: normalize -> validate -> de-duplicate -> write -> report.
class ImportProductsService
{
    public function __construct(
        private readonly StagingReader $reader,
        private readonly RowNormalizer $normalizer,
        private readonly RowValidator $validator,
        private readonly DuplicateResolver $duplicateResolver,
        private readonly ProductWriter $writer,
    ) {}

    public function import(): ImportReport
    {
        $report = new ImportReport;
        $validCategoryIds = Category::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

        /** @var RowResult[] $results */
        $results = [];

        foreach ($this->reader->read() as $raw) {
            $result = new RowResult($raw->stagingId, $raw->sku !== null ? trim($raw->sku) : null);
            $normalized = $this->normalizer->normalize($raw, $result);
            $this->validator->validate($normalized, $result, $validCategoryIds);

            // Writable rows are tentatively written; dedup may demote some.
            $result->written = $result->writable;
            $results[] = $result;
        }

        $this->duplicateResolver->resolve($results, $report);
        $this->writer->write($results);

        foreach ($results as $result) {
            $result->finalize(Status::ENABLE);
            $report->add($result);
        }

        return $report;
    }
}
