<?php

namespace App\Http\Requests;

class CreateContractRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'projectId' => ['required', 'string', 'regex:/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-7[0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}$/'],
            'contractNumber' => 'required|string|max:50|unique:contracts,contract_number',
            'contractValue' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,2})?$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'projectId.required' => 'Project ID wajib diisi',
            'projectId.regex' => 'Project ID harus berupa UUID v7 D-1',
            'contractNumber.required' => 'Nomor kontrak wajib diisi',
            'contractNumber.unique' => 'Nomor kontrak sudah terdaftar',
            'contractValue.required' => 'Nilai kontrak wajib diisi',
            'contractValue.gt' => 'Nilai kontrak harus lebih dari 0',
            'contractValue.regex' => 'Format nominal nilai kontrak tidak valid',
        ];
    }
}
