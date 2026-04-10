<?php

namespace App\Services;

use App\Models\ValidationMessage;
use Illuminate\Support\Facades\Schema;

class ValidationMessageService
{
    public function getFieldRuleMessages(): array
    {
        if (! Schema::hasTable('validation_messages')) {
            return [];
        }

        try {
            return ValidationMessage::query()
                ->whereNotNull('field_rule')
                ->whereNotNull('message')
                ->pluck('message', 'field_rule')
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    public function getFieldRuleMessage(string $fieldRule): ?string
    {
        if (! Schema::hasTable('validation_messages')) {
            return null;
        }

        try {
            return ValidationMessage::query()
                ->where('field_rule', $fieldRule)
                ->value('message');
        } catch (\Throwable) {
            return null;
        }
    }
}

