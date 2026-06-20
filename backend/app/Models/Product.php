<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'category_id',
        'status_id',
        'price',
        'stock',
        'weight_kg',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'weight_kg' => 'decimal:2',
        'stock' => 'integer',
        'category_id' => 'integer',
        'status_id' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    // Only enabled products are sellable/visible by default.
    public function scopeSellable(Builder $query): Builder
    {
        return $query->where('status_id', Status::ENABLE);
    }
}
