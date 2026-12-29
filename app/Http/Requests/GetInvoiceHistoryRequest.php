<?php

namespace App\Http\Requests;

class GetInvoiceHistoryRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'order' => 'nullable|string|in:asc,desc',
        ];
    }

    public function messages(): array
    {
        return [
            'order.in' => 'Urutan riwayat harus bernilai asc atau desc',
        ];
    }
}
