<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'shop_id',
        'key',
        'value',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
