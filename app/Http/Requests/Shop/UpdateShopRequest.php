<?php

namespace App\Http\Requests\Shop;

use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Shop|null $shop */
        $shop = $this->route('shop');

        return $shop ? ($this->user()?->can('update', $shop) ?? false) : false;
    }

    public function rules(): array
    {
        /** @var Shop|null $shop */
        $shop = $this->route('shop');

        return [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'domain_url' => [
                'required',
                'url',
                'max:255',
                Rule::unique('shops', 'domain_url')->ignore($shop?->id),
            ],
            'hero_banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:min_width=1200,min_height=675,ratio=16/9', 'max:20480'],
            'hero_heading' => 'required|string|max:255',
            'hero_description' => 'required|string',
            'hero_button_text' => 'nullable|string|max:255',
            'is_active' => [
                'nullable',
                'boolean',
                Rule::when(
                    $this->user()?->role !== Constants::USER_TYPE_SUPER_ADMIN,
                    ['in:0,1']
                ),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $domainUrl = trim((string) $this->input('domain_url', ''));

        $this->merge([
            'domain_url' => $domainUrl,
            'domain_host' => $this->extractHost($domainUrl),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Shop|null $shop */
            $shop = $this->route('shop');
            $domainHost = strtolower(trim((string) $this->input('domain_host', '')));

            if ($domainHost === '') {
                $validator->errors()->add('domain_url', 'Please provide a valid domain URL.');
                return;
            }

            $exists = Shop::query()
                ->where('domain_host', $domainHost)
                ->when($shop?->id, fn ($query) => $query->where('id', '!=', (int) $shop->id))
                ->exists();

            if ($exists) {
                $validator->errors()->add('domain_url', 'This domain host is already assigned to another shop.');
            }
        });
    }

    private function extractHost(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $host = parse_url($value, PHP_URL_HOST);
        if (! is_string($host) || trim($host) === '') {
            $host = parse_url('//' . ltrim($value, '/'), PHP_URL_HOST);
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }
}
