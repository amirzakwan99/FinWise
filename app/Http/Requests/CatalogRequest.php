<?php

namespace App\Http\Requests;

use App\Domain\Catalog\CollectionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CatalogRequest extends FormRequest
{
    public function collection(): CollectionType
    {
        return CollectionType::from($this->route('collection'));
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        if ($this->isMethod('GET')) {
            return ['q' => 'nullable|string|max:80', 'page' => 'integer|min:1|max:100000'];
        }
        if ($this->isMethod('DELETE')) {
            return [];
        }

        return ['name' => 'required|string|max:80', 'opening_balance' => 'prohibited', 'balance' => 'prohibited', 'workspace_id' => 'prohibited'] + match ($this->collection()) {
            CollectionType::Accounts => ['currency' => 'required|string|exists:currencies,code', 'kind' => ['required', Rule::in(['asset', 'cash', 'wallet', 'liability'])], 'position' => 'sometimes|integer|between:0,99999'],
            CollectionType::Categories => ['parent_id' => 'nullable|uuid'],
            default => []
        };
    }
}
