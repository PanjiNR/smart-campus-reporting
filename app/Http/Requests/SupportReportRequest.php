<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupportReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPelapor() ?? false;
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
