<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('custom_design_templates', 'code')->ignore($this->route('id'))],
            'name' => 'required|string|max:120',
            'sleeve_type' => 'required|in:Short Sleeve,Long Sleeve,Sleeveless',
            'fit_type' => 'required|in:Regular Fit,Loose Fit / Oversize',
            'default_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'base_price' => 'required|numeric|min:10000',
            'description' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode template wajib diisi.',
            'code.unique' => 'Kode template sudah digunakan.',
            'name.required' => 'Nama template wajib diisi.',
            'default_color.regex' => 'Format warna utama harus hex 6 digit (contoh: #800020).',
            'accent_color.regex' => 'Format warna aksen harus hex 6 digit (contoh: #E45742).',
            'base_price.min' => 'Harga dasar minimal Rp 10.000.',
        ];
    }
}
