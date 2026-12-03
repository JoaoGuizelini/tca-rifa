<?php

namespace App\Http\Requests;

class AuditRequest extends BaseRequest
{
    public function messages(): array
    {
        return [
            'entity.required_if' =>
                'Informe o tipo de registro para consultar o histórico individual.',
            'entity_id.required_if' =>
                'Informe o ID do registro para consultar o histórico individual.',
            'entity.in' => 'Selecione um tipo de registro válido.',
            'event.in' => 'Selecione um evento de auditoria válido.',
        ];
    }

    public function rules(): array
    {
        return [
            'record' => 'sometimes|boolean',
            'entity' =>
                'required_if:record,1|nullable|in:campaign,category,organizer,reservation,user',
            'entity_id' => 'required_if:record,1|nullable|integer|min:1',
            'event' => 'nullable|in:created,updated,deleted,restored',
            'page' => 'nullable|integer|min:1|max:100000',
        ];
    }
}
