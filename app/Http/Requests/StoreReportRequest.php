<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPelapor() ?? false;
    }

    public function rules(): array
    {
        $maxKb = (int) config('smart_campus.report.max_photo_kb', 5120);

        return [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'location_detail' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'min:15', 'max:1000'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ];
    }

    public function messages(): array
    {
        $maxKb = (int) config('smart_campus.report.max_photo_kb', 5120);

        return [
            'facility_id.required' => 'Pilih fasilitas yang rusak.',
            'facility_id.exists' => 'Fasilitas tidak ditemukan.',
            'location_detail.required' => 'Isi detail lokasi, misalnya dekat tangga atau di depan papan tulis.',
            'location_detail.min' => 'Detail lokasi minimal 3 karakter.',
            'description.required' => 'Tuliskan deskripsi kerusakan.',
            'description.min' => 'Deskripsi minimal 15 karakter agar bisa dinilai.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'photo.required' => 'Unggah foto bukti kerusakan.',
            'photo.image' => 'Berkas harus berupa gambar.',
            'photo.mimes' => 'Format foto harus jpg, jpeg, png, atau webp.',
            'photo.max' => 'Ukuran foto maksimal '.round($maxKb / 1024, 1).' MB.',
            'idempotency_key.required' => 'Kunci pengiriman tidak ditemukan. Muat ulang formulir.',
            'idempotency_key.regex' => 'Kunci pengiriman tidak valid. Muat ulang formulir.',
        ];
    }
}
