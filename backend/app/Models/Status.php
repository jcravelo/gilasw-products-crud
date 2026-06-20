<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    public const DISABLE = 0;

    public const ENABLE = 1;

    public const FOR_CHECK = 2;

    protected $table = 'status';

    // Ids are fixed/meaningful, not auto-incremented.
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id', 'description'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
