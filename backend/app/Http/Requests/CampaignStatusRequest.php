<?php

namespace App\Http\Requests;

class CampaignStatusRequest extends BaseRequest
{
    public function rules(): array
    {
        return ['action' => 'required|in:enviar,cancelar,resultado', 'winner' => 'prohibited'];
    }
}
