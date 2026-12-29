<?php

namespace App\Http\Requests;

class GetInvoicesRequest extends BaseApiRequest
{
    public function rules(): array
    {
        $dateToRules = ['nullable', 'date_format:Y-m-d'];
        if ($this->filled('dateFrom')) {
            $dateToRules[] = 'after_or_equal:dateFrom';
        }

        return [
            'status' => 'nullable|string|in:TERTAGIH,TERBAYAR',
            'projectId' => 'nullable|string|max:100',
            'contractId' => 'nullable|string|max:100',
            'search' => 'nullable|string|max:100',
            'dateFrom' => 'nullable|date_format:Y-m-d',
            'dateTo' => $dateToRules,
            'page' => 'nullable|integer|min:1',
            'pageSize' => 'nullable|integer|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status invoice harus bernilai TERTAGIH atau TERBAYAR',
            'dateFrom.date_format' => 'Format dateFrom harus YYYY-MM-DD',
            'dateTo.date_format' => 'Format dateTo harus YYYY-MM-DD',
            'dateTo.after_or_equal' => 'Tanggal dateTo harus sama dengan atau setelah dateFrom',
            'page.min' => 'Nomor halaman minimal 1',
            'pageSize.min' => 'Ukuran halaman minimal 1',
            'pageSize.max' => 'Ukuran halaman maksimal 100',
        ];
    }
}
