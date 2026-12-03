<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CategoryRequest extends BaseRequest
{
    public function attributes(): array
    {
        return ['name' => 'nome da categoria'];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Já existe uma categoria com esse nome.'];
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('categories')->ignore($this->route('id')),
            ],
        ];
    }
}
