<?php

namespace App\Http\Requests;

class DecisionRequest extends BaseRequest
{
    public function messages(): array
    {
        return ['approve.boolean' => 'Informe uma decisão válida para a análise.'];
    }

    public function rules(): array
    {
        return ['approve' => 'required|boolean', 'reason' => 'required|string|max:500'];
    }
}
