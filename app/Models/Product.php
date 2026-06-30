<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use LogsActivity;

    public const TYPE_SALE = 'sale';
    public const TYPE_RENT = 'rent';

    protected $table = "products";
    protected $fillable = [
        'shop_id',
        'subcategory_id',
        'name',
        'price',
        'product_type',
        'stock_quantity',
        'always_available',
        'short_description',
        'content',
        'image',
        'pickup_start_date',
        'pickup_end_date',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'stock_quantity' => 'integer',
        'always_available' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
 
    public function subCategory()
    {
        return $this->belongsTo(SubCategory::class, 'subcategory_id');
    }

    public function optionGroups()
    {
        return $this->hasMany(ProductOptionGroup::class);
    }

    public function normalizedProductType(): string
    {
        $type = strtolower(trim((string) $this->product_type));

        return in_array($type, [self::TYPE_SALE, self::TYPE_RENT], true)
            ? $type
            : self::TYPE_SALE;
    }
}
