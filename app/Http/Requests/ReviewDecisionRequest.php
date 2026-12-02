<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSarpras() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:merge,reject'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Pilih keputusan peninjauan.',
            'action.in' => 'Keputusan peninjauan tidak sah.',
        ];
    }
}
