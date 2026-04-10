<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ValidationMessage extends Model
{
    protected $fillable = [
        'field',
        'rule',
        'field_rule',
        'message',
        'original_message',
        'pages',
    ];
}

