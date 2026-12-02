<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\Role;
use App\Models\BatchStagingRow;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\UploadBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PortalSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => Role::FalconAdmin,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
    }

    public function test_authenticated_admin_pages_render(): void
    {
        $admin = $this->admin();
        $client = Client::create(['name' => 'Acme Ltd']);
        $case = DebtCase::create([
            'client_id' => $client->id,
            'reference' => 'REF-1',
            'debtor_name' => 'Jane Doe',
            'amount_owed' => 100,
        ]);

        $batch = UploadBatch::create([
            'client_id' => $client->id,
            'uploaded_by' => $admin->id,
            'original_filename' => 'cases.csv',
            'stored_path' => 'uploads/'.$client->id.'/cases.csv',
            'mime_type' => 'text/csv',
            'size_bytes' => 10,
            'sha256' => str_repeat('a', 64),
            'status' => BatchStatus::AwaitingMapping,
            'header_row' => 1,
        ]);

        BatchStagingRow::create([
            'batch_id' => $batch->id,
            'row_number' => 2,
            'raw_data' => ['Reference' => 'REF-1', 'Debtor Name' => 'Jane Doe', 'Amount Owed' => '100'],
        ]);

        $this->actingAs($admin)->withSession(['2fa_verified' => true]);

        foreach ([
            '/dashboard',
            '/cases',
            '/cases/'.$case->id,
            '/clients',
            '/clients/create',
            '/clients/'.$client->id,
            '/clients/'.$client->id.'/edit',
            '/users',
            '/users/'.$admin->id.'/edit',
            '/invitations',
            '/audit',
            '/batches',
            '/batches/create',
            '/batches/'.$batch->id,
            '/batches/'.$batch->id.'/mapping',
            '/tasks',
            '/visits',
            '/assets',
            '/auctions',
            '/auctions/create',
            '/reports',
            '/reports/clients/'.$client->id,
            '/templates',
            '/notifications',
            '/search?q=Jane',
            '/settings',
            '/settings/api-tokens',
            '/settings/webhooks',
            '/settings/saved-views',
            '/settings/data-requests',
            '/settings/billing',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_csv_upload_mapping_and_import_flow(): void
    {
        $admin = $this->admin();
        $client = Client::create(['name' => 'Acme Ltd']);

        $csv = "Reference,Debtor Name,Amount Owed,Due Date\n";
        $csv .= "R-100,Jane Doe,\"1,250.50\",2026-01-31\n";
        $csv .= "R-101,John Smith,300.00,2026-02-15\n";

        $file = UploadedFile::fake()->createWithContent('cases.csv', $csv);

        $this->actingAs($admin)->withSession(['2fa_verified' => true])
            ->post('/batches', [
                'client_id' => $client->id,
                'file' => $file,
                'header_row' => 1,
            ])
            ->assertRedirect();

        $batch = UploadBatch::firstOrFail();
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(BatchStatus::AwaitingMapping, $batch->status);

        $this->post('/batches/'.$batch->id.'/mapping', [
            'mapping' => [
                'reference' => 'Reference',
                'debtor_name' => 'Debtor Name',
                'amount_owed' => 'Amount Owed',
                'due_date' => 'Due Date',
            ],
            'save_name' => 'Standard loan export',
        ])->assertRedirect();

        $batch->refresh();
        $this->assertSame(BatchStatus::AwaitingConfirmation, $batch->status);
        $this->assertSame(2, $batch->accepted_rows);

        $this->post('/batches/'.$batch->id.'/confirm')->assertRedirect();

        $batch->refresh();
        $this->assertSame(BatchStatus::Completed, $batch->status);

        $case = DebtCase::where('reference', 'R-100')->firstOrFail();
        $this->assertSame('Jane Doe', $case->debtor_name);
        $this->assertSame('1250.50', $case->amount_owed);
        $this->assertSame('2026-01-31', $case->due_date->toDateString());

        $this->assertDatabaseHas('debt_cases', ['reference' => 'R-101', 'client_id' => $client->id]);
    }
}
