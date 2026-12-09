<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isCustomer();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Validasi daftar metode yang benar-benar tersedia dilakukan di PaymentService
            // karena daftar metode dapat berasal dari API gateway.
            'metode' => ['required', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'metode.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'metode.string' => 'Metode pembayaran tidak valid.',
        ];
    }
}
