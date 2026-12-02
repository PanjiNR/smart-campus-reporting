<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSarpras() ?? false;
    }

    public function rules(): array
    {
        return [
            'priority_id' => ['required', 'integer', 'exists:priorities,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'priority_id.required' => 'Pilih prioritas.',
            'priority_id.exists' => 'Prioritas tidak ditemukan.',
        ];
    }
}
