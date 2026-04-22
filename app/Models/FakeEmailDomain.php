<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FakeEmailDomain extends Model
{
    protected $fillable = [
        'domain',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function setDomainAttribute(mixed $value): void
    {
        $domain = strtolower(trim((string) $value));
        $this->attributes['domain'] = ltrim($domain, '@');
    }
}
