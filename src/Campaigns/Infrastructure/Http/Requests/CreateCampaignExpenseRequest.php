<?php

namespace Src\Campaigns\Infrastructure\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateCampaignExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description'  => 'required|string|max:255',
            'amount'       => 'required|numeric|min:0.01|max:9999999999.99',
            'expense_date' => 'required|date_format:Y-m-d',
            'notes'        => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'description.required'     => 'Escribe en qué se gastó.',
            'amount.required'          => 'Ingresa el monto.',
            'amount.min'               => 'El monto debe ser mayor a $0.',
            'expense_date.required'    => 'Ingresa la fecha.',
            'expense_date.date_format' => 'La fecha no es válida.',
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}
