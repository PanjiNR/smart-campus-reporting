<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDuplicateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPelapor() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:link,keep'],
            'token' => ['nullable', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:reports,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Pilih tindakan terlebih dahulu.',
            'action.in' => 'Pilihan tindakan tidak sah.',
            'parent_id.exists' => 'Laporan induk tidak ditemukan.',
        ];
    }
}
