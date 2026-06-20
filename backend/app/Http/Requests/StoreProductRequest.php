<?php

namespace App\Http\Requests;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Trim text; default status to disabled (safe-by-default).
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'sku' => is_string($this->sku) ? trim($this->sku) : $this->sku,
            'status_id' => $this->input('status_id', Status::DISABLE),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'status_id' => ['required', 'integer', 'exists:status,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            // >1000 kg rejects date-serial-style values.
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }
}
