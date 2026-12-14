<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory;
use App\Enums\Role;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\User;
use Database\Seeders\DemoBeneficiarySeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeneficiaryDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): self
    {
        return $this->actingAs($user)->withSession(['2fa_verified' => true]);
    }

    private function makeClient(string $name = 'Acme Microfinance'): Client
    {
        return Client::create(['name' => $name]);
    }

    private function makeUser(Client $client, Role $role = Role::ClientOwner): User
    {
        return User::factory()->create(['role' => $role, 'client_id' => $client->id]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role' => Role::FalconAdmin,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
    }

    private function makeCase(Client $client, string $reference = 'BRW-DOC-1'): DebtCase
    {
        return DebtCase::create([
            'client_id' => $client->id,
            'reference' => $reference,
            'debtor_name' => 'Mulenga Banda',
            'amount_owed' => 5000,
            'currency' => 'ZMW',
        ]);
    }

    public function test_r2_filesystem_disk_is_configured_for_cloudflare_r2(): void
    {
        $r2 = config('filesystems.disks.r2');

        $this->assertIsArray($r2);
        $this->assertSame('s3', $r2['driver']);
        $this->assertSame('private', $r2['visibility']);
        $this->assertSame('when_required', $r2['request_checksum_calculation']);
        $this->assertSame('when_required', $r2['response_checksum_validation']);
        $this->assertTrue((bool) $r2['use_path_style_endpoint']);

        // Verify the S3/R2 Flysystem driver instantiates cleanly with these options.
        $disk = Storage::build(array_merge($r2, [
            'key' => 'test-key',
            'secret' => 'test-secret',
            'bucket' => 'test-bucket',
            'endpoint' => 'https://example.r2.cloudflarestorage.com',
        ]));

        $this->assertInstanceOf(Filesystem::class, $disk);
    }

    public function test_documents_are_stored_viewed_inline_opened_in_app_downloaded_and_deleted_on_r2_disk(): void
    {
        config(['filesystems.default' => 'r2']);
        Storage::fake('r2');

        $admin = $this->makeAdmin();
        $client = $this->makeClient();
        $case = $this->makeCase($client);

        $pdf = UploadedFile::fake()->createWithContent('nrc.pdf', "%PDF-1.4\n%fake-pdf\n");

        $this->signIn($admin)->post('/cases/'.$case->id.'/documents', [
            'title' => 'National Registration Card',
            'category' => DocumentCategory::NationalId->value,
            'file' => $pdf,
            'visibility' => 'client',
            'notes' => 'Front and back scan',
        ])->assertRedirect();

        $document = Document::firstOrFail();
        $this->assertSame('r2', $document->disk);
        $this->assertSame(DocumentCategory::NationalId->value, $document->category);
        $this->assertSame('Front and back scan', $document->notes);
        Storage::disk('r2')->assertExists($document->stored_path);

        // Inline view endpoint streams file and permits same-origin framing inside the in-app modal.
        $viewResponse = $this->get('/documents/'.$document->id.'/view');
        $viewResponse->assertOk();
        $viewResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $viewResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline;', (string) $viewResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $viewResponse->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('%PDF-1.4', $viewResponse->streamedContent());

        // Dedicated in-app full-page viewer renders cleanly.
        $this->get('/documents/'.$document->id.'/open')
            ->assertOk()
            ->assertSee('National Registration Card')
            ->assertSee('Front and back scan')
            ->assertSee(route('documents.view', $document));

        // Download endpoint returns attachment.
        $this->get('/documents/'.$document->id)->assertOk();

        // Deleting removes object from R2 and DB.
        $this->delete('/documents/'.$document->id)->assertRedirect();
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('r2')->assertMissing($document->stored_path);
    }

    public function test_document_category_format_validation_rules(): void
    {
        Storage::fake('local');

        $client = $this->makeClient();
        $owner = $this->makeUser($client, Role::ClientOwner);
        $case = $this->makeCase($client);

        $this->signIn($owner);

        // ID rejects non-pdf/image formats (e.g. txt/csv).
        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::NationalId->value,
            'file' => UploadedFile::fake()->createWithContent('id.txt', 'not an id'),
        ])->assertSessionHasErrors('file');

        // ID accepts pdf, jpg, jpeg, png.
        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::NationalId->value,
            'file' => UploadedFile::fake()->image('id-card.png', 200, 120),
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Selfie rejects PDF.
        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::Selfie->value,
            'file' => UploadedFile::fake()->create('selfie.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('file');

        // Selfie accepts png/jpg/jpeg.
        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::Selfie->value,
            'file' => UploadedFile::fake()->image('selfie.jpg', 200, 200),
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Payslip & Proof of address accept common formats (PDF, CSV/text, Word/Excel, images) and reject active scripts (SVG/HTML/PHP).
        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::Payslip->value,
            'file' => UploadedFile::fake()->createWithContent('payslip.csv', "month,net\nMar,4500\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::ProofOfAddress->value,
            'file' => UploadedFile::fake()->create('utility-bill.docx', 40, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post('/cases/'.$case->id.'/documents', [
            'category' => DocumentCategory::ProofOfAddress->value,
            'file' => UploadedFile::fake()->createWithContent('xss.svg', '<svg><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(4, Document::where('case_id', $case->id)->count());
    }

    public function test_beneficiary_creation_and_update_collects_kyc_and_extra_documents(): void
    {
        config(['filesystems.default' => 'r2']);
        Storage::fake('r2');

        $client = $this->makeClient();
        $owner = $this->makeUser($client, Role::ClientOwner);

        $this->signIn($owner)->post('/beneficiaries', [
            'debtor_name' => 'Chileshe Mwansa',
            'amount_owed' => '4500.00',
            'currency' => 'ZMW',
            'doc_national_id' => UploadedFile::fake()->create('nrc.pdf', 120, 'application/pdf'),
            'doc_selfie' => UploadedFile::fake()->image('selfie.png', 160, 160),
            'doc_payslip' => UploadedFile::fake()->create('payslip.xlsx', 80, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            'doc_proof_of_address' => UploadedFile::fake()->image('zesco-bill.jpg', 300, 200),
            'extra_documents' => [
                [
                    'category' => DocumentCategory::BankStatement->value,
                    'title' => 'Zanaco 3-Month Statement',
                    'file' => UploadedFile::fake()->create('statement.pdf', 150, 'application/pdf'),
                ],
            ],
        ])->assertRedirect();

        $case = DebtCase::where('debtor_name', 'Chileshe Mwansa')->firstOrFail();
        $docs = $case->documents()->get();

        $this->assertCount(5, $docs);
        $this->assertTrue($docs->every(fn (Document $d) => $d->disk === 'r2' && $d->visibility === 'client'));

        foreach ($docs as $doc) {
            Storage::disk('r2')->assertExists($doc->stored_path);
        }

        // Beneficiary show page displays all collected documents, checklist, selfie avatar, and viewer controls.
        $this->get('/beneficiaries/'.$case->id)
            ->assertOk()
            ->assertSee('4 / 5 core documents collected')
            ->assertSee('Zanaco 3-Month Statement')
            ->assertSee('National ID')
            ->assertSee('Selfie')
            ->assertSee('data-doc-view-trigger', false);

        // Editing beneficiary can attach another supporting document.
        $this->patch('/beneficiaries/'.$case->id, [
            'reference' => $case->reference,
            'debtor_name' => 'Chileshe Mwansa',
            'amount_owed' => '4500.00',
            'currency' => 'ZMW',
            'extra_documents' => [
                [
                    'category' => DocumentCategory::GuarantorId->value,
                    'title' => 'Guarantor NRC',
                    'file' => UploadedFile::fake()->image('guarantor.jpeg', 200, 150),
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(6, $case->documents()->count());
    }

    public function test_document_access_respects_client_tenancy_and_internal_visibility(): void
    {
        Storage::fake('local');

        $clientA = $this->makeClient('Client A');
        $clientB = $this->makeClient('Client B');
        $caseA = $this->makeCase($clientA, 'A-DOC-1');

        $admin = $this->makeAdmin();
        $ownerA = $this->makeUser($clientA, Role::ClientOwner);
        $viewerA = $this->makeUser($clientA, Role::ClientViewer);
        $ownerB = $this->makeUser($clientB, Role::ClientOwner);

        // Admin uploads an internal-only document and a client-visible document.
        $this->signIn($admin)->post('/cases/'.$caseA->id.'/documents', [
            'title' => 'Internal Trace Report',
            'category' => DocumentCategory::General->value,
            'file' => UploadedFile::fake()->create('trace.pdf', 60, 'application/pdf'),
            'visibility' => 'internal',
        ])->assertRedirect();

        $this->post('/cases/'.$caseA->id.'/documents', [
            'title' => 'Public Agreement',
            'category' => DocumentCategory::Agreement->value,
            'file' => UploadedFile::fake()->create('agreement.pdf', 60, 'application/pdf'),
            'visibility' => 'client',
        ])->assertRedirect();

        $internalDoc = Document::where('title', 'Internal Trace Report')->firstOrFail();
        $clientDoc = Document::where('title', 'Public Agreement')->firstOrFail();

        // Client A owner can view/open/download client-visible doc, but NOT internal doc.
        $this->signIn($ownerA);
        $this->get('/documents/'.$clientDoc->id.'/view')->assertOk();
        $this->get('/documents/'.$clientDoc->id.'/open')->assertOk();
        $this->get('/documents/'.$clientDoc->id)->assertOk();
        $this->get('/documents/'.$internalDoc->id.'/view')->assertForbidden();
        $this->get('/documents/'.$internalDoc->id.'/open')->assertForbidden();
        $this->get('/documents/'.$internalDoc->id)->assertForbidden();

        // Client A viewer cannot see the upload form on beneficiary page, but can view client-visible documents.
        $this->signIn($viewerA)
            ->get('/beneficiaries/'.$caseA->id)
            ->assertOk()
            ->assertSee('Public Agreement')
            ->assertDontSee('Internal Trace Report')
            ->assertDontSee('Upload document');

        // Client B cannot access Client A's documents at all.
        $this->signIn($ownerB);
        $this->get('/documents/'.$clientDoc->id.'/view')->assertNotFound();
        $this->get('/documents/'.$clientDoc->id.'/open')->assertNotFound();
        $this->get('/documents/'.$clientDoc->id)->assertNotFound();
    }

    public function test_demo_beneficiary_seeder_populates_existing_beneficiaries_with_online_selfies_and_all_required_documents_idempotently(): void
    {
        config([
            'app.seed_demo_data' => true,
            'filesystems.default' => 'r2',
            'filesystems.disks.r2.bucket' => 'falcon-demo-bucket',
        ]);
        Storage::fake('r2');

        // Build valid JPEG bytes > 500 bytes to simulate an online portrait download.
        $img = imagecreatetruecolor(120, 120);
        imagefill($img, 0, 0, imagecolorallocate($img, 47, 68, 150));
        ob_start();
        imagejpeg($img, null, 90);
        $jpegBytes = (string) ob_get_clean();
        imagedestroy($img);

        Http::fake([
            'randomuser.me/*' => Http::response($jpegBytes, 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $client = $this->makeClient('Existing Client');
        $owner = $this->makeUser($client, Role::ClientOwner);
        $existingCase = $this->makeCase($client, 'EXIST-001');

        $this->seed(DemoBeneficiarySeeder::class);

        $docs = $existingCase->documents()->withoutGlobalScopes()->get();
        $this->assertGreaterThanOrEqual(6, $docs->count());
        $this->assertTrue($docs->contains('category', DocumentCategory::Selfie->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::NationalId->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::Payslip->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::ProofOfAddress->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::Agreement->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::BankStatement->value));

        foreach ($docs as $doc) {
            $this->assertSame('r2', $doc->disk);
            Storage::disk('r2')->assertExists($doc->stored_path);
        }

        $selfie = $docs->firstWhere('category', DocumentCategory::Selfie->value);
        $this->signIn($owner)->get('/documents/'.$selfie->id.'/view')->assertOk();
        $this->get('/beneficiaries/'.$existingCase->id)
            ->assertOk()
            ->assertSee('5 / 5 core documents collected');

        // Running the seeder a second time must not duplicate documents.
        $countAfterFirstRun = $existingCase->documents()->withoutGlobalScopes()->count();
        $this->seed(DemoBeneficiarySeeder::class);
        $this->assertSame($countAfterFirstRun, $existingCase->documents()->withoutGlobalScopes()->count());
    }
}
