<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Status;
use Illuminate\Http\JsonResponse;

/**
 * Read-only reference data for the SPA's category/status selectors.
 */
class ReferenceController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function statuses(): JsonResponse
    {
        return response()->json([
            'data' => Status::query()->orderBy('id')->get(['id', 'description as label']),
        ]);
    }
}
