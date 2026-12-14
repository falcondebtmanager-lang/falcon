<?php

namespace Database\Seeders;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\DocumentCategory;
use App\Models\BeneficiaryCategory;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PaymentPlanInstallment;
use App\Models\User;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoBeneficiarySeeder extends Seeder
{
    /** Curated online portrait paths from randomuser.me for realistic demo beneficiary selfies. */
    private const PORTRAIT_SLOTS = [
        'women/44.jpg',
        'women/68.jpg',
        'men/32.jpg',
        'men/45.jpg',
        'women/65.jpg',
        'men/52.jpg',
        'women/79.jpg',
        'men/61.jpg',
        'women/33.jpg',
        'men/75.jpg',
        'women/21.jpg',
        'men/18.jpg',
    ];

    /**
     * Seed a realistic beneficiary portfolio and beneficiary KYC documents for demos.
     * Safe to run more than once: existing beneficiaries keep their data and only
     * missing core documents are added idempotently.
     */
    public function run(): void
    {
        if (! app()->environment('local') && ! config('app.seed_demo_data', false)) {
            return;
        }

        $categories = BeneficiaryCategory::query()
            ->whereNull('client_id')
            ->pluck('id', 'slug');

        foreach (Client::query()->orderBy('name')->get() as $client) {
            if (! $client->debtCases()->withTrashed()->exists()) {
                $this->seedClient($client, $categories->all());
            }

            $this->seedMissingDocumentsForClient($client);
        }
    }

    /** @param array<string, string> $categories */
    private function seedClient(Client $client, array $categories): void
    {
        $ownerId = $client->users()->where('role', 'client_owner')->value('id');
        $beneficiaries = [
            ['Chanda Mwale', 'civil-servant', 18500, -15, CaseStatus::Contacted, CaseStage::Soft, '0977 100 101', 'chanda.mwale@example.test'],
            ['Grace Banda', 'student-loan', 9200, -75, CaseStatus::LegalAction, CaseStage::Legal, '0966 200 202', 'grace.banda@example.test'],
            ['Mwila Enterprises Ltd', 'business-loan', 64000, -40, CaseStatus::PartialPayment, CaseStage::Soft, '0955 300 303', 'accounts@mwila.example.test'],
            ['Joseph Phiri', 'personal-loan', 12500, 10, CaseStatus::New, CaseStage::Soft, '0977 400 404', 'joseph.phiri@example.test'],
            ['Naomi Tembo', 'salary-loan', 7800, -5, CaseStatus::PromiseToPay, CaseStage::Soft, '0966 500 505', 'naomi.tembo@example.test'],
            ['Kabwe Agro Co-op', 'agricultural-loan', 45000, -120, CaseStatus::Contacted, CaseStage::Hard, '0955 600 606', 'info@kabweagro.example.test'],
            ['Linda Zulu', 'microfinance', 3600, -3, CaseStatus::Paid, CaseStage::Closed, '0977 700 707', 'linda.zulu@example.test'],
            ['Greenfield Mortgages', 'mortgage', 150000, -200, CaseStatus::Enforcement, CaseStage::Legal, '0966 800 808', 'legal@greenfield.example.test'],
            ['Ministry of Works', 'government', 90000, -30, CaseStatus::Assigned, CaseStage::Soft, '0211 900 909', 'payments@works.example.test'],
            ['Peter Nkosi', 'other', 5400, null, CaseStatus::New, CaseStage::Soft, null, null],
        ];

        $payments = [
            2 => ['amount' => 15000, 'method' => 'bank_transfer'],
            6 => ['amount' => 3600, 'method' => 'mobile_money'],
            1 => ['amount' => 2000, 'method' => 'cash'],
        ];

        foreach ($beneficiaries as $index => [$name, $categorySlug, $amount, $dueInDays, $status, $stage, $phone, $email]) {
            $case = DebtCase::create([
                'client_id' => $client->id,
                'reference' => 'BRW-DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'debtor_name' => $name,
                'beneficiary_category_id' => $categories[$categorySlug] ?? null,
                'debtor_phone' => $phone,
                'debtor_email' => $email,
                'debtor_national_id' => 'NRC-'.strtoupper(Str::random(8)),
                'debtor_address' => 'Plot '.($index + 12).', Lusaka, Zambia',
                'amount_owed' => $amount,
                'currency' => 'ZMW',
                'due_date' => $dueInDays === null ? null : now()->addDays($dueInDays)->toDateString(),
                'date_of_default' => $dueInDays !== null && $dueInDays < 0 ? now()->addDays($dueInDays)->toDateString() : null,
                'notes' => 'Demo portfolio record seeded for local testing.',
                'status' => $status->value,
                'stage' => $stage->value,
                'priority' => in_array($status, [CaseStatus::LegalAction, CaseStatus::Enforcement], true) ? 'high' : 'normal',
                'last_contacted_at' => $status !== CaseStatus::New ? now()->subDays(3 + $index) : null,
                'next_action_at' => $status !== CaseStatus::Paid && $status !== CaseStatus::ClosedWithdrawn ? now()->addDays(2 + $index) : null,
            ]);

            $case->events()->create([
                'type' => 'beneficiary_added',
                'description' => 'Beneficiary was added to the portfolio.',
                'is_internal' => false,
                'created_by' => $ownerId,
            ]);

            if (isset($payments[$index])) {
                $payment = Payment::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'recorded_by' => $ownerId,
                    'amount' => $payments[$index]['amount'],
                    'currency' => 'ZMW',
                    'paid_at' => now()->subDays(10 - $index),
                    'method' => $payments[$index]['method'],
                    'receipt_number' => 'RCPT-DEMO-'.strtoupper(Str::random(6)),
                    'status' => 'confirmed',
                ]);

                $case->events()->create([
                    'type' => 'payment',
                    'description' => 'Payment of ZMW '.number_format((float) $payment->amount, 2).' recorded ('.$payment->receipt_number.').',
                    'is_internal' => false,
                    'created_by' => $ownerId,
                ]);
            }

            if ($index === 4) {
                $plan = PaymentPlan::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'created_by' => $ownerId,
                    'total_amount' => 7800,
                    'installment_amount' => 1300,
                    'frequency' => 'monthly',
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'status' => 'active',
                    'notes' => 'Agreed over the phone.',
                ]);

                for ($i = 0; $i < 6; $i++) {
                    PaymentPlanInstallment::create([
                        'payment_plan_id' => $plan->id,
                        'due_date' => now()->startOfMonth()->addMonths($i)->toDateString(),
                        'amount' => 1300,
                        'status' => 'pending',
                    ]);
                }
            }
        }
    }

    private function seedMissingDocumentsForClient(Client $client): void
    {
        $disk = app(DocumentService::class)->activeDisk();

        if ($disk === 'r2' && empty(config('filesystems.disks.r2.bucket'))) {
            $this->command?->warn('Skipping beneficiary demo documents: R2_BUCKET is not configured.');

            return;
        }

        $uploaderId = $client->users()
            ->whereIn('role', ['client_owner', 'client_uploader'])
            ->value('id')
            ?? User::query()->where('role', 'falcon_admin')->value('id');

        $cases = $client->debtCases()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->get();

        foreach ($cases as $index => $case) {
            $existing = $case->documents()
                ->withoutGlobalScopes()
                ->pluck('category')
                ->all();

            $slug = Str::slug($case->reference ?: $case->debtor_name);
            $portrait = null;

            if (! in_array(DocumentCategory::Selfie->value, $existing, true)) {
                $portrait = $this->fetchOrGenerateSelfie($case->debtor_name, $index);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::Selfie,
                    title: 'Beneficiary Selfie',
                    filename: $slug.'-selfie.'.$portrait['ext'],
                    mime: $portrait['mime'],
                    contents: $portrait['bytes'],
                    notes: 'Beneficiary KYC verification selfie.',
                );
            }

            if (! in_array(DocumentCategory::NationalId->value, $existing, true)) {
                $portrait ??= $this->fetchOrGenerateSelfie($case->debtor_name, $index);
                $photoDataUri = 'data:'.$portrait['mime'].';base64,'.base64_encode($portrait['bytes']);

                $pdfBytes = $this->renderDocumentPdf($client, $case, 'national_id', 'National ID - '.$case->debtor_name, $photoDataUri);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::NationalId,
                    title: 'National ID / NRC',
                    filename: $slug.'-national-id.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Verified National Registration Card copy.',
                );
            }

            if (! in_array(DocumentCategory::Payslip->value, $existing, true)) {
                $pdfBytes = $this->renderDocumentPdf($client, $case, 'payslip', 'Payslip - '.$case->debtor_name);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::Payslip,
                    title: 'Latest Payslip',
                    filename: $slug.'-payslip.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Most recent monthly payroll statement.',
                );
            }

            if (! in_array(DocumentCategory::ProofOfAddress->value, $existing, true)) {
                $pdfBytes = $this->renderDocumentPdf($client, $case, 'proof_of_address', 'Proof of Address - '.$case->debtor_name);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::ProofOfAddress,
                    title: 'Proof of Address',
                    filename: $slug.'-proof-of-address.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Municipal utility & residence verification bill.',
                );
            }

            if (! in_array(DocumentCategory::Agreement->value, $existing, true)) {
                $pdfBytes = $this->renderDocumentPdf($client, $case, 'agreement', 'Loan Agreement - '.$case->debtor_name);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::Agreement,
                    title: 'Signed Loan Agreement',
                    filename: $slug.'-loan-agreement.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Executed facility agreement.',
                );
            }

            if (! in_array(DocumentCategory::BankStatement->value, $existing, true)) {
                $csv = $this->buildBankStatementCsv($case);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::BankStatement,
                    title: 'Recent Bank Statement',
                    filename: $slug.'-bank-statement.csv',
                    mime: 'text/csv',
                    contents: $csv,
                    notes: '3-month account transaction extract.',
                );
            }

            if ($index % 2 === 0 && ! in_array(DocumentCategory::EmploymentLetter->value, $existing, true)) {
                $pdfBytes = $this->renderDocumentPdf($client, $case, 'employment_letter', 'Employment Letter - '.$case->debtor_name);

                $this->storeSeededDocument(
                    case: $case,
                    uploaderId: $uploaderId,
                    disk: $disk,
                    category: DocumentCategory::EmploymentLetter,
                    title: 'Employment Confirmation Letter',
                    filename: $slug.'-employment-letter.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Employer HR confirmation.',
                );
            }
        }
    }

    /** @return array{bytes: string, mime: string, ext: string} */
    private function fetchOrGenerateSelfie(string $name, int $index): array
    {
        $slot = self::PORTRAIT_SLOTS[$index % count(self::PORTRAIT_SLOTS)];
        $url = 'https://randomuser.me/api/portraits/'.$slot;

        try {
            $response = Http::timeout(8)->get($url);
            $contentType = strtolower((string) $response->header('Content-Type'));

            if ($response->successful() && str_starts_with($contentType, 'image/') && strlen($response->body()) > 500) {
                $isPng = str_contains($contentType, 'png');

                return [
                    'bytes' => $response->body(),
                    'mime' => $isPng ? 'image/png' : 'image/jpeg',
                    'ext' => $isPng ? 'png' : 'jpg',
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'bytes' => $this->generatePortraitPng($name, $index),
            'mime' => 'image/png',
            'ext' => 'png',
        ];
    }

    private function generatePortraitPng(string $name, int $index): string
    {
        $size = 320;
        $img = imagecreatetruecolor($size, $size);

        $palettes = [
            [[47, 68, 150], [255, 194, 14]],
            [[22, 101, 52], [209, 250, 229]],
            [[124, 45, 18], [254, 215, 170]],
            [[30, 58, 138], [219, 234, 254]],
        ];
        [$bgRgb, $fgRgb] = $palettes[$index % count($palettes)];

        $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $accent = imagecolorallocate($img, $fgRgb[0], $fgRgb[1], $fgRgb[2]);
        $skin = imagecolorallocate($img, 224, 184, 153);

        imagefill($img, 0, 0, $bg);
        imagefilledellipse($img, 160, 120, 110, 120, $skin);
        imagefilledellipse($img, 160, 285, 200, 160, $accent);

        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    private function renderDocumentPdf(
        Client $client,
        DebtCase $case,
        string $type,
        string $title,
        ?string $photoDataUri = null,
    ): string {
        return Pdf::loadView('seeders.beneficiary-document-pdf', [
            'client' => $client,
            'case' => $case,
            'type' => $type,
            'title' => $title,
            'photoDataUri' => $photoDataUri,
        ])->setPaper('a4')->output();
    }

    private function buildBankStatementCsv(DebtCase $case): string
    {
        $lines = [
            'Date,Description,Reference,Debit,Credit,Balance',
            sprintf('%s,Salary Deposit,SAL-%s,,8500.00,10250.00', now()->subDays(28)->toDateString(), $case->reference),
            sprintf('%s,Utility Payment,UTL-401,485.00,,9765.00', now()->subDays(20)->toDateString()),
            sprintf('%s,Loan Repayment Installment,LON-%s,1200.00,,8565.00', now()->subDays(10)->toDateString(), $case->reference),
            sprintf('%s,Closing Balance,,,,8565.00', now()->subDay()->toDateString()),
        ];

        return implode("\n", $lines)."\n";
    }

    private function storeSeededDocument(
        DebtCase $case,
        ?string $uploaderId,
        string $disk,
        DocumentCategory $category,
        string $title,
        string $filename,
        string $mime,
        string $contents,
        ?string $notes = null,
    ): void {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $path = 'documents/'.$case->client_id.'/'.$case->id.'/'.Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');

        $stored = Storage::disk($disk)->put($path, $contents);
        if (! $stored) {
            throw new \RuntimeException('Failed to write demo document ['.$path.'] to disk ['.$disk.'].');
        }

        Document::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'uploaded_by' => $uploaderId,
            'title' => $title,
            'original_filename' => $filename,
            'stored_path' => $path,
            'disk' => $disk,
            'mime_type' => $mime,
            'size_bytes' => strlen($contents),
            'category' => $category->value,
            'visibility' => 'client',
            'notes' => $notes,
        ]);

        $case->events()->create([
            'type' => 'document',
            'description' => sprintf('Document uploaded (%s): %s', $category->shortLabel(), $title),
            'is_internal' => false,
            'created_by' => $uploaderId,
        ]);
    }
}
