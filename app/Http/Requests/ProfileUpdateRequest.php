<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * Cegah perubahan alamat email secara langsung tanpa verifikasi kode OTP.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->filled('email')) {
                $submittedEmail = strtolower(trim((string) $this->input('email')));
                $currentEmail = strtolower(trim((string) $this->user()->email));

                if ($submittedEmail !== $currentEmail) {
                    $v->errors()->add(
                        'email',
                        'Perubahan alamat email wajib diverifikasi menggunakan kode OTP pada formulir Ganti Alamat Email.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.email' => 'Format alamat email tidak valid.',
        ];
    }
}
