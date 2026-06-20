<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'category' => [
                'id' => $this->category_id,
                'name' => $this->whenLoaded('category', fn () => $this->category?->name),
            ],
            'status' => [
                'id' => $this->status_id,
                'label' => $this->whenLoaded('status', fn () => $this->status?->description),
            ],
            'price' => $this->price,
            'stock' => $this->stock,
            'weight_kg' => $this->weight_kg,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
