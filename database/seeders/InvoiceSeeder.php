<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceHistory;
use App\Models\TaxParameter;
use App\Models\Termin;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class InvoiceSeeder extends Seeder
{
    /**
     * Seed ten invoices for invoice history testing.
     */
    public function run(): void
    {
        Contract::updateOrCreate(
            ['contract_id' => 'ktr-seeder-invoice'],
            [
                'project_id' => 'prj-seeder-invoice',
                'contract_number' => 'KTR/2026/SEEDER',
                'contract_value' => 1500000000.00,
                'created_by' => 'emp-demo-007',
            ]
        );

        TaxParameter::updateOrCreate(
            ['tax_param_id' => 'pjk-seeder-invoice'],
            [
                'contract_id' => 'ktr-seeder-invoice',
                'ppn_rate' => 11.00,
                'pph_rate' => 2.00,
                'effective_from' => '2026-01-01',
                'effective_to' => null,
            ]
        );

        $dppAmounts = [
            50000000.00,
            75000000.00,
            60000000.00,
            125000000.00,
            90000000.00,
            110000000.00,
            80000000.00,
            150000000.00,
            100000000.00,
            175000000.00,
        ];

        foreach ($dppAmounts as $index => $dppAmount) {
            $sequence = $index + 1;
            $terminId = sprintf('trm-seeder-invoice-%03d', $sequence);
            $invoiceId = sprintf('inv-demo-%03d', $sequence);
            $invoiceNumber = sprintf('INV-2026-%04d', $sequence);
            $invoiceDate = Carbon::create(2026, 11, min(28, 1 + $index))->startOfDay();
            $ppnAmount = round($dppAmount * 0.11, 2);
            $pphAmount = round($dppAmount * 0.02, 2);
            $totalAmount = round($dppAmount + $ppnAmount - $pphAmount, 2);
            $status = $sequence <= 6 ? 'TERTAGIH' : 'TERBAYAR';

            Termin::updateOrCreate(
                ['termin_id' => $terminId],
                [
                    'contract_id' => 'ktr-seeder-invoice',
                    'termin_number' => $sequence,
                    'termin_value' => $dppAmount,
                    'due_date' => $invoiceDate->copy()->addDays(7)->toDateString(),
                    'status' => 'SUDAH_DITAGIHKAN',
                ]
            );

            Invoice::updateOrCreate(
                ['invoice_id' => $invoiceId],
                [
                    'invoice_number' => $invoiceNumber,
                    'termin_id' => $terminId,
                    'tax_param_id' => 'pjk-seeder-invoice',
                    'invoice_date' => $invoiceDate->toDateString(),
                    'dpp_amount' => $dppAmount,
                    'ppn_amount' => $ppnAmount,
                    'pph_amount' => $pphAmount,
                    'total_amount' => $totalAmount,
                    'status' => $status,
                    'created_by' => 'emp-demo-012',
                    'created_at' => $invoiceDate->copy()->setTime(2, 0),
                ]
            );

            InvoiceHistory::updateOrCreate(
                [
                    'invoice_id' => $invoiceId,
                    'status' => 'TERTAGIH',
                ],
                [
                    'changed_at' => $invoiceDate->copy()->setTime(2, 0),
                    'changed_by' => 'emp-demo-012',
                    'note' => 'Invoice diterbitkan oleh petugas keuangan',
                ]
            );

            if ($status === 'TERBAYAR') {
                InvoiceHistory::updateOrCreate(
                    [
                        'invoice_id' => $invoiceId,
                        'status' => 'TERBAYAR',
                    ],
                    [
                        'changed_at' => $invoiceDate->copy()->addDays(7)->setTime(4, 30),
                        'changed_by' => 'emp-demo-012',
                        'note' => 'Pembayaran invoice telah diterima',
                    ]
                );
            }
        }
    }
}
