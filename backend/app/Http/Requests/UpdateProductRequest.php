<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Trim text fields when present (PATCH may send a subset).
    protected function prepareForValidation(): void
    {
        $data = [];
        if (is_string($this->name)) {
            $data['name'] = trim($this->name);
        }
        if (is_string($this->sku)) {
            $data['sku'] = trim($this->sku);
        }
        if ($data !== []) {
            $this->merge($data);
        }
    }

    // `sometimes` allows partial PATCH; `sku` uniqueness ignores the current product.
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:191'],
            'sku' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('products', 'sku')->ignore($this->route('product')),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'status_id' => ['sometimes', 'required', 'integer', 'exists:status,id'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'weight_kg' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }
}
