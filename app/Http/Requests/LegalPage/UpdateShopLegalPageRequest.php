<?php

namespace App\Http\Requests\LegalPage;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShopLegalPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
            'sections' => 'required|array|min:1',
            'sections.*.heading' => 'required|string|max:255',
            'sections.*.content' => 'nullable|string',
        ];
    }
}
