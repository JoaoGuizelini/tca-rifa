<?php

namespace App\Http\Requests;

class ReservationRequest extends BaseRequest
{
    public function messages(): array
    {
        return [
            'numbers.required' => 'Selecione pelo menos um número para reservar.',
            'numbers.min' => 'Selecione pelo menos um número para reservar.',
            'numbers.max' => 'Selecione no máximo 50 números por reserva.',
            'numbers.*.distinct' => 'Não repita números na mesma reserva.',
        ];
    }

    public function rules(): array
    {
        return [
            'numbers' => 'required|array|min:1|max:50',
            'numbers.*' => 'required|integer|min:1|distinct',
        ];
    }
}
