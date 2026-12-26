<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BudgetRequest extends FormRequest
{
    /** @return array<string,string> */
    public function rules(): array
    {
        $presence = $this->isMethod('GET') ? 'sometimes' : 'required';
        $filters = ['month' => $presence.'|string|date_format:Y-m|regex:/^[1-9][0-9]{3}-[0-9]{2}$/', 'currency' => $presence.'|string|exists:currencies,code', 'workspace_id' => 'prohibited'];

        return $this->isMethod('GET') ? $filters : $filters + ['category_id' => 'required|uuid', 'amount' => 'required|string|max:24', 'revision' => 'required|integer|min:0|max:2147483646', 'carry' => 'required|in:off,keep,refresh'];
    }
}
