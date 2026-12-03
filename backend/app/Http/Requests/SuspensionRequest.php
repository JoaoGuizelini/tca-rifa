<?php

namespace App\Http\Requests;

class SuspensionRequest extends BaseRequest
{
    public function messages(): array
    {
        return ['suspended.boolean' => 'Informe uma situação válida para a conta.'];
    }

    public function rules(): array
    {
        return ['suspended' => 'required|boolean'];
    }
}
