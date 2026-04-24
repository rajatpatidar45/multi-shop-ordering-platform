<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class ShopMailTemplate extends Model
{
    use LogsActivity;
    use HasTranslations;

    protected $table = 'shop_mail_templates';

    protected $fillable = [
        'shop_id',
        'name',
        'type',
        'subject',
        'content',
        'html_content',
        'gp_data',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public array $translatable = [
        'subject',
        'content',
        'html_content',
        'gp_data',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
