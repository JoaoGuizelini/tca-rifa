<?php

namespace App\Http\Requests;

class OrganizerRequest extends BaseRequest
{
    public function messages(): array
    {
        return [
            'document.required' => 'Envie um documento de identidade para solicitar a verificação.',
            'document.file' => 'Envie um arquivo de documento de identidade válido.',
            'document.mimes' => 'O documento deve estar no formato PDF, JPG, JPEG ou PNG.',
            'document.max' => 'O documento deve ter no máximo 5 MB.',
        ];
    }

    public function rules(): array
    {
        return [
            'public_name' => 'required|string|max:100',
            'bio' => 'required|string|max:2000',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }
}
