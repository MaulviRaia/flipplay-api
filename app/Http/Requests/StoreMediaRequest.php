<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mediaId = $this->route('media')?->id;
        $isPatch = $this->isMethod('PATCH');

        return [
            'title' => [
                $isPatch ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($mediaId),
            ],
            'type' => [$isPatch ? 'sometimes' : 'required', 'string', 'max:100'],
            'genre' => [$isPatch ? 'sometimes' : 'required', 'string', 'max:100'],
            'count' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'synopsis' => ['nullable', 'string'],
            // File upload: validasi format gambar dan batas ukuran 2 MB.
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {         # Form Request Validation 
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah terdaftar di FlipPlay.',
            'type.required' => 'Jenis media wajib diisi.',
            'genre.required' => 'Genre media wajib diisi.',
            'count.integer' => 'Jumlah episode/chapter harus berupa angka.',
            'year.integer' => 'Tahun rilis harus berupa angka.',
            'image.image' => 'File thumbnail harus berupa gambar.',
            'image.mimes' => 'Thumbnail harus berformat JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran thumbnail maksimal 2 MB.',
        ];
    }
}