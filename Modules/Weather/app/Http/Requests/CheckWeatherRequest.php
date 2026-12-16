<?php

namespace Modules\Weather\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckWeatherRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Get custom validation error messages for missing or invalid GPS coordinates.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lat.required' => 'Lokasi GPS tidak aktif atau koordinat latitude tidak dikirim. Mohon aktifkan lokasi Anda.',
            'lat.numeric' => 'Koordinat latitude harus berupa angka.',
            'lat.between' => 'Koordinat latitude harus berada di antara -90 hingga 90.',
            'lng.required' => 'Lokasi GPS tidak aktif atau koordinat longitude tidak dikirim. Mohon aktifkan lokasi Anda.',
            'lng.numeric' => 'Koordinat longitude harus berupa angka.',
            'lng.between' => 'Koordinat longitude harus berada di antara -180 hingga 180.',
        ];
    }
}
