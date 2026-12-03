<?php

namespace App\Http\Requests;

class CampaignRequest extends BaseRequest
{
    public function messages(): array
    {
        return [
            'quantity.between' => 'A campanha deve ter entre 1 e 2000 números.',
            'price.between' => 'O valor por número deve ficar entre R$ 0,01 e R$ 10.000,00.',
            'starts.date_format' => 'Informe a data inicial no formato AAAA-MM-DD.',
            'ends.date_format' => 'Informe a data final no formato AAAA-MM-DD.',
            'ends.after_or_equal' =>
                'A data final deve ser igual ou posterior à data inicial e à data de hoje.',
            'category_id.exists' => 'Selecione uma categoria cadastrada.',
            'photos.max' => 'Envie no máximo uma foto por campanha.',
            'photos.*.image' => 'Envie uma foto válida para a campanha.',
            'photos.*.mimes' => 'A foto deve estar no formato JPG, JPEG, PNG ou WEBP.',
            'photos.*.max' => 'Cada foto deve ter no máximo 4 MB.',
        ];
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'description' => 'required|string|max:4000',
            'prize' => 'required|string|max:200',
            'rules' => 'required|string|max:5000',
            'quantity' => 'required|integer|between:1,2000',
            'price' => 'required|integer|between:1,1000000',
            'starts' => 'required|date_format:Y-m-d',
            'ends' => 'required|date_format:Y-m-d|after_or_equal:starts|after_or_equal:today',
            'category_id' => 'required|integer|exists:categories,id',
            'photos' => 'sometimes|array|max:1',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }
}
