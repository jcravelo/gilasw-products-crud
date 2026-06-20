<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Import\ImportProductsService;
use Illuminate\Http\JsonResponse;

class ImportController extends Controller
{
    // Run the import pipeline and return the full per-row report.
    public function store(ImportProductsService $service): JsonResponse
    {
        $report = $service->import();

        return response()->json($report->toArray());
    }
}
