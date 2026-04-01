<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    protected $table = "domains";
    protected $fillable = [
        'shop_id',
        'domain',
        'type',
        'is_primary',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
