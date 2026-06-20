<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// All-string staging table; kept separate from Product since every attribute is
// untrusted until the import pipeline normalizes it.
class SeedProduct extends Model
{
    protected $table = 'seed_products';

    public $timestamps = false;

    protected $guarded = [];
}
