<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSarpras() ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:diproses,selesai,closed'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih status baru.',
            'status.in' => 'Status tujuan tidak sah. Status Digabung hanya lewat antrean tinjauan.',
        ];
    }
}
