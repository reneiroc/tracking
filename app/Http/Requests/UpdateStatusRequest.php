<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusRequest extends FormRequest
{
    // Como no tenemos auth, siempre retornamos true

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 'in:' valida que el valor sea uno de los permitidos
            'status' => 'required|in:in_transit,delivered,failed',
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Estado inválido. Los estados permitidos son: in_transit, delivered, failed.',
        ];
    }
}
