<?php

namespace Modules\Weather\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckTrafficRequest extends FormRequest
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
        $maxPoints = max(2, (int) config('weather.traffic.max_polyline_points', 100));

        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'polyline' => ['required', 'array', 'min:2', "max:{$maxPoints}"],
            'polyline.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'polyline.*.lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Get custom validation error messages for GPS and active route polyline inputs.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxPoints = max(2, (int) config('weather.traffic.max_polyline_points', 100));

        return [
            'lat.required' => 'Lokasi GPS tidak aktif atau koordinat latitude tidak dikirim. Mohon aktifkan lokasi Anda.',
            'lat.numeric' => 'Koordinat latitude harus berupa angka.',
            'lat.between' => 'Koordinat latitude harus berada di antara -90 hingga 90.',
            'lng.required' => 'Lokasi GPS tidak aktif atau koordinat longitude tidak dikirim. Mohon aktifkan lokasi Anda.',
            'lng.numeric' => 'Koordinat longitude harus berupa angka.',
            'lng.between' => 'Koordinat longitude harus berada di antara -180 hingga 180.',
            'polyline.required' => 'Jalur rute aktif (polyline) wajib dikirim.',
            'polyline.array' => 'Format polyline harus berupa daftar koordinat.',
            'polyline.min' => 'Jalur rute aktif minimal harus memiliki 2 titik koordinat.',
            'polyline.max' => "Jalur rute aktif maksimal terdiri dari {$maxPoints} titik koordinat.",
            'polyline.*.lat.required' => 'Setiap titik polyline wajib memiliki nilai latitude.',
            'polyline.*.lat.numeric' => 'Nilai latitude pada titik polyline harus berupa angka.',
            'polyline.*.lat.between' => 'Nilai latitude pada titik polyline harus berada di antara -90 hingga 90.',
            'polyline.*.lng.required' => 'Setiap titik polyline wajib memiliki nilai longitude.',
            'polyline.*.lng.numeric' => 'Nilai longitude pada titik polyline harus berupa angka.',
            'polyline.*.lng.between' => 'Nilai longitude pada titik polyline harus berada di antara -180 hingga 180.',
        ];
    }
}
