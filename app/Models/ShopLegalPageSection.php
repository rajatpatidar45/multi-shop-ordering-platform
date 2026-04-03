<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopLegalPageSection extends Model
{
    protected $fillable = [
        'shop_legal_page_id',
        'heading',
        'content',
        'sort_order',
    ];

    public function legalPage()
    {
        return $this->belongsTo(ShopLegalPage::class, 'shop_legal_page_id');
    }
}
