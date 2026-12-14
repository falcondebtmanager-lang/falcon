<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\BeneficiaryCategory;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\UploadBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BeneficiaryPortalTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): self
    {
        return $this->actingAs($user)->withSession(['2fa_verified' => true]);
    }

    private function makeClient(string $name = 'Acme Ltd', array $attributes = []): Client
    {
        return Client::create(array_merge(['name' => $name], $attributes));
    }

    private function makeUser(Client $client, Role $role = Role::ClientOwner): User
    {
        return User::factory()->create(['role' => $role, 'client_id' => $client->id]);
    }

    private function makeCase(Client $client, string $reference = 'BRW-1', array $attributes = []): DebtCase
    {
        return DebtCase::create(array_merge([
            'client_id' => $client->id,
            'reference' => $reference,
            'debtor_name' => 'Jane Doe',
            'amount_owed' => 1200,
            'currency' => 'ZMW',
        ], $attributes));
    }

    private function category(string $slug): BeneficiaryCategory
    {
        return BeneficiaryCategory::where('slug', $slug)->whereNull('client_id')->firstOrFail();
    }

    public function test_client_can_list_and_search_only_their_own_beneficiaries(): void
    {
        $client = $this->makeClient();
        $other = $this->makeClient('Other Client');
        $owner = $this->makeUser($client);

        $this->makeCase($client, 'OWN-1', ['debtor_name' => 'Own Beneficiary', 'beneficiary_category_id' => $this->category('civil-servant')->id]);
        $this->makeCase($other, 'OTHER-1', ['debtor_name' => 'Other Beneficiary']);

        $this->signIn($owner)
            ->get('/beneficiaries')
            ->assertOk()
            ->assertSee('Own Beneficiary')
            ->assertDontSee('Other Beneficiary')
            ->assertSee('Civil Servant')
            ->assertSee('Import CSV')
            ->assertSee(route('batches.create'));

        $this->get('/beneficiaries?q=Own')->assertOk()->assertSee('Own Beneficiary');
        $this->get('/beneficiaries?q=Other')->assertOk()->assertDontSee('Other Beneficiary');
    }

    public function test_client_owner_can_create_update_remove_and_restore_a_beneficiary(): void
    {
        $client = $this->makeClient();
        $owner = $this->makeUser($client);
        $category = $this->category('business-loan');

        $this->signIn($owner)->post('/beneficiaries', [
            'debtor_name' => 'New Beneficiary',
            'debtor_phone' => '0977000111',
            'debtor_email' => 'new@example.test',
            'amount_owed' => '2500.50',
            'currency' => 'zmw',
            'beneficiary_category_id' => $category->id,
            'due_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();

        $case = DebtCase::where('debtor_name', 'New Beneficiary')->firstOrFail();
        $this->assertSame($client->id, $case->client_id);
        $this->assertSame($category->id, $case->beneficiary_category_id);
        $this->assertStringStartsWith('BRW-', $case->reference);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'type' => 'beneficiary_added']);

        $this->signIn($owner)->patch('/beneficiaries/'.$case->id, [
            'reference' => $case->reference,
            'debtor_name' => 'Updated Beneficiary',
            'amount_owed' => '3000',
            'currency' => 'ZMW',
            'beneficiary_category_id' => $this->category('personal-loan')->id,
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('Updated Beneficiary', $case->debtor_name);
        $this->assertSame('3000.00', $case->amount_owed);
        $this->assertSame($this->category('personal-loan')->id, $case->beneficiary_category_id);

        $this->delete('/beneficiaries/'.$case->id)->assertRedirect();
        $this->assertSoftDeleted('debt_cases', ['id' => $case->id]);

        $this->get('/beneficiaries?archived=1')->assertOk()->assertSee('Updated Beneficiary');
        $this->post('/beneficiaries/'.$case->id.'/restore')->assertRedirect();
        $this->assertNotSoftDeleted('debt_cases', ['id' => $case->id]);
    }

    public function test_client_viewer_can_browse_but_not_manage_beneficiaries(): void
    {
        $client = $this->makeClient();
        $viewer = $this->makeUser($client, Role::ClientViewer);
        $case = $this->makeCase($client);

        $this->signIn($viewer)->get('/beneficiaries')->assertOk()->assertSee($case->reference)->assertDontSee('Import CSV');
        $this->get('/beneficiaries/'.$case->id)->assertOk();
        $this->get('/beneficiaries/create')->assertForbidden();
        $this->post('/beneficiaries', ['debtor_name' => 'Nope', 'amount_owed' => 10, 'currency' => 'ZMW'])->assertForbidden();
    }

    public function test_beneficiaries_are_isolated_between_clients(): void
    {
        $clientA = $this->makeClient('Client A');
        $clientB = $this->makeClient('Client B');
        $owner = $this->makeUser($clientA);
        $caseB = $this->makeCase($clientB, 'B-1', ['debtor_name' => 'Beneficiary B']);

        $this->signIn($owner)
            ->get('/beneficiaries/'.$caseB->id)
            ->assertNotFound();

        $this->post('/beneficiaries/'.$caseB->id.'/restore')->assertNotFound();
    }

    public function test_client_can_manage_their_own_categories_but_not_shared_ones(): void
    {
        $client = $this->makeClient();
        $owner = $this->makeUser($client);

        $this->signIn($owner)->post('/beneficiaries/categories', [
            'name' => 'SACCO Loans',
            'color' => 'teal',
            'description' => 'Cooperative lending.',
        ])->assertRedirect();

        $category = BeneficiaryCategory::where('name', 'SACCO Loans')->firstOrFail();
        $this->assertSame($client->id, $category->client_id);

        $this->patch('/beneficiaries/categories/'.$category->id, [
            'name' => 'SACCO Book',
            'color' => 'indigo',
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('SACCO Book', $category->refresh()->name);

        $shared = $this->category('student-loan');
        $this->patch('/beneficiaries/categories/'.$shared->id, ['name' => 'Hacked', 'color' => 'rose'])->assertForbidden();

        $this->makeCase($client, 'CAT-1', ['beneficiary_category_id' => $category->id]);
        $this->delete('/beneficiaries/categories/'.$category->id)->assertRedirect()->assertSessionHasErrors('category');
        $this->assertDatabaseHas('beneficiary_categories', ['id' => $category->id]);
    }

    public function test_beneficiary_export_and_statement_pdf(): void
    {
        $client = $this->makeClient('Export Co');
        $owner = $this->makeUser($client);
        $case = $this->makeCase($client, 'EXP-1', [
            'debtor_name' => 'Export Beneficiary',
            'beneficiary_category_id' => $this->category('salary-loan')->id,
        ]);

        $export = $this->signIn($owner)->get('/beneficiaries/export')->assertOk();
        $this->assertStringContainsString('Export Beneficiary', $export->streamedContent());
        $this->assertStringContainsString('Salary Loan', $export->streamedContent());

        $this->get('/beneficiaries/'.$case->id.'/statement')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_csv_import_maps_beneficiary_categories(): void
    {
        $admin = User::factory()->create([
            'role' => Role::FalconAdmin,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
        $client = $this->makeClient('Import Co');

        $csv = "Reference,Debtor Name,Amount Owed,Category\n";
        $csv .= "IMP-1,Import Beneficiary,1000,Business Loan\n";

        $this->signIn($admin)->post('/batches', [
            'client_id' => $client->id,
            'file' => UploadedFile::fake()->createWithContent('beneficiaries.csv', $csv),
            'header_row' => 1,
        ])->assertRedirect();

        $batch = UploadBatch::firstOrFail();

        $this->post('/batches/'.$batch->id.'/mapping', [
            'mapping' => [
                'reference' => 'Reference',
                'debtor_name' => 'Debtor Name',
                'amount_owed' => 'Amount Owed',
                'beneficiary_category' => 'Category',
            ],
        ])->assertRedirect();

        $this->post('/batches/'.$batch->id.'/confirm')->assertRedirect();

        $case = DebtCase::where('reference', 'IMP-1')->firstOrFail();
        $this->assertSame($this->category('business-loan')->id, $case->beneficiary_category_id);
    }

    public function test_client_viewer_cannot_add_notes_but_owner_can(): void
    {
        $client = $this->makeClient();
        $viewer = $this->makeUser($client, Role::ClientViewer);
        $owner = $this->makeUser($client, Role::ClientOwner);
        $case = $this->makeCase($client, 'NOTE-1');

        $this->signIn($viewer)
            ->get('/beneficiaries/'.$case->id)
            ->assertOk()
            ->assertDontSee('Add a note');

        $this->signIn($viewer)
            ->post('/beneficiaries/'.$case->id.'/notes', ['description' => 'Viewer note'])
            ->assertForbidden();

        $this->signIn($owner)
            ->post('/beneficiaries/'.$case->id.'/notes', ['description' => 'Owner note'])
            ->assertRedirect();

        $this->assertDatabaseHas('case_events', [
            'case_id' => $case->id,
            'type' => 'note',
            'description' => 'Owner note',
        ]);
    }

    public function test_multi_currency_totals_and_client_dashboard_beneficiary_kpis(): void
    {
        $client = $this->makeClient('Multi Currency Co');
        $owner = $this->makeUser($client);

        $this->makeCase($client, 'ZMW-1', [
            'debtor_name' => 'Zambian Beneficiary',
            'amount_owed' => 1000,
            'currency' => 'ZMW',
            'due_date' => now()->subDays(15)->toDateString(),
        ]);

        $this->makeCase($client, 'USD-1', [
            'debtor_name' => 'Dollar Beneficiary',
            'amount_owed' => 500,
            'currency' => 'USD',
            'due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->signIn($owner)
            ->get('/beneficiaries')
            ->assertOk()
            ->assertSee('ZMW 1,000.00')
            ->assertSee('USD 500.00')
            ->assertSee('Import history');

        $this->signIn($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Total beneficiaries')
            ->assertSee('Active beneficiaries')
            ->assertSee('Portfolio ageing')
            ->assertSee('Recovery trend')
            ->assertSee('Top overdue beneficiaries')
            ->assertSee('ZMW 1,000.00')
            ->assertSee('USD 500.00')
            ->assertDontSee('Total cases')
            ->assertDontSee('Recent uploads');
    }

    public function test_bulk_import_template_rejected_export_and_breadcrumbs(): void
    {
        $client = $this->makeClient('Batch Co');
        $uploader = $this->makeUser($client, Role::ClientUploader);

        $this->signIn($uploader)
            ->get('/batches/create')
            ->assertOk()
            ->assertSee('Back to beneficiaries')
            ->assertSee('Download CSV template');

        $template = $this->signIn($uploader)
            ->get('/batches/template')
            ->assertOk();
        $this->assertStringContainsString('reference,debtor_name', $template->streamedContent());

        $csv = "Reference,Name,Amount\nOK-1,Valid Beneficiary,500\nBAD-1,,abc\n";
        $file = UploadedFile::fake()->createWithContent('mixed.csv', $csv);

        $this->signIn($uploader)->post('/batches', ['file' => $file])->assertRedirect();
        $batch = UploadBatch::latest()->firstOrFail();

        $this->signIn($uploader)->post('/batches/'.$batch->id.'/mapping', [
            'mapping' => [
                'reference' => 'Reference',
                'debtor_name' => 'Name',
                'amount_owed' => 'Amount',
            ],
        ])->assertRedirect();

        $this->signIn($uploader)
            ->get('/batches/'.$batch->id)
            ->assertOk()
            ->assertSee('Back to beneficiaries')
            ->assertSee('Export rejected rows');

        $rejected = $this->signIn($uploader)
            ->get('/batches/'.$batch->id.'/rejected')
            ->assertOk();

        $content = $rejected->streamedContent();
        $this->assertStringContainsString('Row,Reasons,Reference,Name,Amount', $content);
        $this->assertStringContainsString('BAD-1', $content);
    }
}
