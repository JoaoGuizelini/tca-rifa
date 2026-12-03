<?php

namespace App\Http\Requests;

class CampaignStatusRequest extends BaseRequest
{
    public function messages(): array
    {
        return [
            'action.in' => 'Selecione uma ação válida para a campanha.',
            'winner.prohibited' => 'O número vencedor é definido automaticamente pelo sorteio.',
        ];
    }

    public function rules(): array
    {
        return ['action' => 'required|in:enviar,cancelar,resultado', 'winner' => 'prohibited'];
    }
}
