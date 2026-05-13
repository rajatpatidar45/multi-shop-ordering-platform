<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhitelistMail extends Model
{
    protected $table = 'whitelistmail';

    protected $fillable = [
        'email',
    ];

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = strtolower(trim((string) $value));
    }
}
