<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\TaxParameter;
use App\Models\Termin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class D1TerminsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.modul_d1.base_url' => 'http://d1.test/api/v1',
            'services.modul_d1.token' => 'integration-test-token',
        ]);

        Contract::create([
            'contract_id' => 'ktr-integration-001',
            'project_id' => self::PROJECT_ID,
            'contract_number' => 'KTR/INTEGRATION/001',
            'contract_value' => 100000.00,
            'created_by' => 'emp-demo-012',
        ]);

        Termin::create([
            'termin_id' => 'trm-integration-001',
            'contract_id' => 'ktr-integration-001',
            'termin_number' => 1,
            'termin_value' => 100000.00,
            'due_date' => '2026-12-01',
            'status' => 'SIAP_DITAGIH',
        ]);

        TaxParameter::create([
            'tax_param_id' => 'pjk-integration-001',
            'contract_id' => null,
            'ppn_rate' => 11.00,
            'pph_rate' => 2.00,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ]);
    }

    public function test_termin_refresh_returns_latest_project_metadata_from_d1(): void
    {
        $responses = [
            $this->projectResponse('202601', true),
            $this->projectResponse('202602', false),
        ];

        Http::fake(function () use (&$responses) {
            return Http::response(array_shift($responses), 200);
        });

        $headers = $this->financeHeaders();

        $this->getJson('/api/v1/termins', $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.projectId', self::PROJECT_ID)
            ->assertJsonPath('data.items.0.canonicalCode', '202601')
            ->assertJsonPath('data.items.0.clientId', 'PTFIKRI')
            ->assertJsonPath('data.items.0.projectStatus', 'REGISTERED')
            ->assertJsonPath('data.items.0.poReceived', true)
            ->assertJsonPath('data.items.0.poStatus', 'PO_ADA');

        $this->getJson('/api/v1/termins', $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.canonicalCode', '202602')
            ->assertJsonPath('data.items.0.poReceived', false)
            ->assertJsonPath('data.items.0.poStatus', 'PO_TIDAK_ADA');

        Http::assertSentCount(2);
    }

    public function test_invoice_is_blocked_when_d1_reports_no_purchase_order(): void
    {
        Http::fake([
            '*' => Http::response($this->projectResponse(null, false), 200),
        ]);

        $this->postJson('/api/v1/invoices', [
            'terminId' => 'trm-integration-001',
            'invoiceDate' => '2026-12-01',
            'dppAmount' => '100000.00',
        ], $this->financeHeaders())
            ->assertStatus(422)
            ->assertJsonPath('code', 'PO_NOT_FOUND_OR_BLOCKED');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_invoice_is_issued_when_d1_reports_an_approved_purchase_order(): void
    {
        Http::fake([
            '*' => Http::response($this->projectResponse('202601', true), 200),
        ]);

        $this->postJson('/api/v1/invoices', [
            'terminId' => 'trm-integration-001',
            'invoiceDate' => '2026-12-01',
            'dppAmount' => '100000.00',
        ], $this->financeHeaders())
            ->assertCreated()
            ->assertJsonPath('data.dppAmount', '100000.00')
            ->assertJsonPath('data.totalAmount', '109000.00');

        $this->assertDatabaseHas('termins', [
            'termin_id' => 'trm-integration-001',
            'status' => 'SUDAH_DITAGIHKAN',
        ]);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_contract_creation_persists_the_d1_project_id_and_returns_live_metadata(): void
    {
        Http::fake([
            '*' => Http::response($this->projectResponse('202601', true), 200),
        ]);

        $this->postJson('/api/v1/contracts', [
            'projectId' => self::PROJECT_ID,
            'contractNumber' => 'KTR/INTEGRATION/002',
            'contractValue' => '250000.00',
        ], [
            'Authorization' => 'Bearer integration-test-token',
            'X-User-Role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.projectId', self::PROJECT_ID)
            ->assertJsonPath('data.canonicalCode', '202601')
            ->assertJsonPath('data.clientId', 'PTFIKRI');

        $this->assertDatabaseHas('contracts', [
            'project_id' => self::PROJECT_ID,
            'contract_number' => 'KTR/INTEGRATION/002',
        ]);
    }

    public function test_termin_list_reports_dependency_failure_when_d1_is_unavailable(): void
    {
        Http::fake([
            '*' => Http::response([], 503),
        ]);

        $this->getJson('/api/v1/termins', $this->financeHeaders())
            ->assertStatus(503)
            ->assertJsonPath('code', 'DEPENDENCY_UNAVAILABLE');
    }

    private function financeHeaders(): array
    {
        return [
            'Authorization' => 'Bearer integration-test-token',
            'X-User-Role' => 'petugas_keuangan',
        ];
    }

    private function projectResponse(?string $canonicalCode, bool $poReceived): array
    {
        return [
            'projectId' => self::PROJECT_ID,
            'canonicalCode' => $canonicalCode,
            'projectName' => 'Proyek Integrasi',
            'clientId' => 'PTFIKRI',
            'clientName' => 'PT Fikri Solusi Mandiri',
            'poReceived' => $poReceived,
            'documentsComplete' => true,
            'status' => 'REGISTERED',
            'active' => true,
        ];
    }
}
