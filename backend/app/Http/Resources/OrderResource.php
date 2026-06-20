<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'total' => $this->total,
            'items_count' => $this->whenCounted('items'),
            'items' => $this->when(
                $this->resource->relationLoaded('items'),
                fn () => OrderItemResource::collection($this->items),
            ),
            'created_at' => $this->created_at,
        ];
    }
}
