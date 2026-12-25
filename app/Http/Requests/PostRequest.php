<?php

namespace App\Http\Requests;

use App\Domain\Ledger\Kind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PostRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['key' => $this->header('Idempotency-Key')]);
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $common = ['kind' => ['required', Rule::enum(Kind::class)], 'key' => 'required|uuid', 'workspace_id' => 'prohibited', 'note' => 'nullable|string|max:180'];
        if ($this->input('kind') === 'reversal') {
            return $common + ['reversal_of' => 'required|uuid'];
        }

        return $common + [
            'account_id' => 'required|uuid', 'amount' => 'required|string|max:24', 'currency' => 'required|string|exists:currencies,code', 'effective_date' => 'required|date_format:Y-m-d|after:0001-01-01',
            'to_id' => 'required_if:kind,transfer|prohibited_unless:kind,transfer|nullable|uuid|different:account_id',
            'splits' => 'required_if:kind,income,expense,refund|prohibited_unless:kind,income,expense,refund|array|list|min:1|max:20',
            'splits.*' => 'array:category_id,amount', 'splits.*.category_id' => 'required|uuid', 'splits.*.amount' => 'required|string|max:24',
            'tags' => 'array|list|max:10', 'tags.*' => 'uuid|distinct', 'replacement_of' => 'nullable|uuid',
            'file' => 'nullable|file|max:768|mimetypes:image/png,image/jpeg|extensions:jpg,jpeg,png|dimensions:max_width=6000,max_height=6000',
        ];
    }
}
