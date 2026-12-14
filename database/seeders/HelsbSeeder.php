<?php

namespace Database\Seeders;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\DocumentCategory;
use App\Enums\Role;
use App\Enums\TrackingStatus;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HelsbSeeder extends Seeder
{
    private const FEMALE_PORTRAITS = [
        'zambian-woman-1.jpg',
        'zambian-woman-2.jpg',
        'zambian-woman-3.jpg',
    ];

    private const MALE_PORTRAITS = [
        'zambian-man-1.jpg',
        'zambian-man-2.jpg',
        'zambian-man-3.jpg',
        'zambian-man-4.jpg',
    ];

    public function run(): void
    {
        $client = Client::updateOrCreate(
            ['name' => 'Higher Education Loans and Scholarships Board (HELSB)'],
            [
                'logo_path' => 'images/helsb-logo.png',
                'registration_number' => 'HELSB-ACT-2016',
                'contact_name' => 'HELSB Loan Recoveries Unit',
                'contact_email' => 'recoveries@helsb.gov.zm',
                'contact_phone' => '+260 211 447 110 / +260 770 901 243',
                'website' => 'https://helsb.gov.zm',
                'status' => 'active',
                'commission_rate' => 12.50,
                'billing_email' => 'info@helsb.gov.zm',
                'billing_address' => 'United Church of Zambia (UCZ) House, No. 8, 2nd Floor, Mosi-oa-Tunya Road, Woodlands, P.O. Box 320298, Lusaka, Zambia',
                'notes' => 'Statutory body established under the Higher Education Loans and Scholarships Act No. 31 of 2016, administering the Revolving Student Loan Fund across Zambian public universities (UNZA, CBU, MU, KMU, MKU, CHAU, KNU, PU, LMMU, ZUT).',
            ],
        );

        $owner = User::firstOrCreate(
            ['email' => 'recoveries@helsb.gov.zm'],
            [
                'name' => 'HELSB Recoveries Admin',
                'role' => Role::ClientOwner,
                'client_id' => $client->id,
                'password' => 'Falcon-Demo-2026!',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $studentLoanCategory = BeneficiaryCategory::query()
            ->where('slug', 'student-loan')
            ->first();

        $falconTracker = User::query()
            ->whereIn('role', [Role::FalconAdmin->value, Role::FalconStaff->value])
            ->first();

        if (! $client->debtCases()->withTrashed()->exists()) {
            $this->seedBeneficiaries($client, $owner, $falconTracker, $studentLoanCategory);
        }

        $this->seedDocuments($client, $owner);
    }

    private function seedBeneficiaries(Client $client, User $owner, ?User $falconTracker, ?BeneficiaryCategory $studentLoanCategory): void
    {
        // [name, sex, nrc, phone, email, address, institution, gradYear, amount, yearsOverdue, status, stage, trackingStatus, trackingNotes]
        $beneficiaries = [
            ['Mutale Mwamba', 'M', '241893/10/1', '+260 977 312 401', 'mutale.mwamba@example.zm', 'Plot 45, Kabulonga, Lusaka', 'University of Zambia (UNZA)', 2018, 68500.00, 7, CaseStatus::PartialPayment, CaseStage::Soft, TrackingStatus::Found, 'Located working as Civil Engineer at RDA Lusaka. Confirmed active payroll and started monthly installments.'],
            ['Chileshe Bwalya', 'F', '318402/67/1', '+260 966 418 202', 'chileshe.bwalya@example.zm', 'Plot 19, Riverside, Kitwe', 'Copperbelt University (CBU)', 2017, 84200.00, 8, CaseStatus::PromiseToPay, CaseStage::Soft, TrackingStatus::Found, 'Traced to Mopani Copper Mines HR office in Kitwe. Signed repayment commitment starting this month.'],
            ['Thandiwe Lungu', 'F', '194520/51/1', '+260 955 229 103', 'thandiwe.lungu@example.zm', 'House 12, Kansenshi, Ndola', 'Levy Mwanawasa Medical University (LMMU)', 2019, 92000.00, 6, CaseStatus::Contacted, CaseStage::Soft, TrackingStatus::Found, 'Located at Ndola Teaching Hospital (Ministry of Health). Verified NRC and phone contact.'],
            ['Mwansa Mulenga', 'M', '275914/10/1', '+260 977 504 304', 'mwansa.mulenga@example.zm', 'Plot 88, Roma, Lusaka', 'University of Zambia (UNZA)', 2018, 76400.00, 7, CaseStatus::LegalAction, CaseStage::Legal, TrackingStatus::Found, 'Confirmed employed at private audit firm in Lusaka; refused voluntary deductions despite 3 demand notices.'],
            ['Kondwani Phiri', 'M', '309112/41/1', '+260 966 615 405', 'kondwani.phiri@example.zm', 'Plot 7, Highridge, Kabwe', 'Mulungushi University (MU)', 2020, 54000.00, 5, CaseStatus::Assigned, CaseStage::Soft, TrackingStatus::InProgress, 'Employer check submitted to NAPSA; awaiting current workplace confirmation in Kabwe.'],
            ['Natasha Banda', 'F', '334821/10/1', '+260 977 726 506', 'natasha.banda@example.zm', 'Plot 23, Woodlands, Lusaka', 'University of Zambia (UNZA)', 2021, 48500.00, 4, CaseStatus::Contacted, CaseStage::Soft, TrackingStatus::Found, 'Located via LinkedIn and verified at Zanaco Head Office, Cairo Road.'],
            ['Chisomo Tembo', 'F', '288140/31/1', '+260 955 837 607', 'chisomo.tembo@example.zm', 'Plot 31, Moth, Chipata', 'Kwame Nkrumah University (KNU)', 2019, 41200.00, 6, CaseStatus::New, CaseStage::Hard, TrackingStatus::Pending, 'Graduated 6 years ago; no payments recorded since graduation. Queued for initial skip-trace.'],
            ['Kabwe Sinkala', 'M', '219450/67/1', '+260 966 948 708', 'kabwe.sinkala@example.zm', 'Plot 52, Nkana East, Kitwe', 'Copperbelt University (CBU)', 2017, 95600.00, 8, CaseStatus::Enforcement, CaseStage::Legal, TrackingStatus::Unreachable, 'Last known Kitwe address vacated in 2022; phone disconnected. Relatives in Kasama contacted.'],
            ['Lombe Chanda', 'F', '351290/10/1', '+260 977 159 809', 'lombe.chanda@example.zm', 'Plot 64, Chelstone, Lusaka', 'Chalimbana University (CHAU)', 2022, 36800.00, 3, CaseStatus::Assigned, CaseStage::Soft, TrackingStatus::InProgress, 'Field agent scheduled visit to Chelstone residence after unanswered calls.'],
            ['Mwewa Katongo', 'M', '264780/21/1', '+260 955 260 910', 'mwewa.katongo@example.zm', 'Plot 15, Chambeshi, Kasama', 'Kapasa Makasa University (KMU)', 2020, 44900.00, 5, CaseStatus::New, CaseStage::Soft, TrackingStatus::Pending, 'Awaiting initial tracer assignment from HELSB 2020 cohort batch.'],
            ['Bupe Musonda', 'F', '297315/67/1', '+260 966 371 011', 'bupe.musonda@example.zm', 'Plot 9, Parklands, Kitwe', 'Mukuba University (MKU)', 2019, 51300.00, 6, CaseStatus::PartialPayment, CaseStage::Soft, TrackingStatus::Found, 'Located teaching at Kitwe Boys Secondary School; ZMW 8,500 recovered so far.'],
            ['Chilufya Chibwe', 'M', '312640/51/1', '+260 977 482 112', 'chilufya.chibwe@example.zm', 'Plot 41, Northrise, Ndola', 'Copperbelt University (CBU)', 2018, 79500.00, 7, CaseStatus::Contacted, CaseStage::Hard, TrackingStatus::InProgress, 'Spoke with guarantor; beneficiary reportedly relocated to Solwezi for mine contracting work.'],
            ['Dalitso Zulu', 'M', '340918/10/1', '+260 966 593 213', 'dalitso.zulu@example.zm', 'Plot 103, Rhodes Park, Lusaka', 'University of Zambia (UNZA)', 2021, 61000.00, 4, CaseStatus::Paid, CaseStage::Closed, TrackingStatus::Found, 'Located and settled full loan balance via bank transfer.'],
            ['Nchimunya Mwanza', 'F', '283405/71/1', '+260 955 604 314', 'nchimunya.mwanza@example.zm', 'Plot 27, Highlands, Livingstone', 'Mulungushi University (MU)', 2020, 47800.00, 5, CaseStatus::New, CaseStage::Soft, TrackingStatus::Pending, 'Newly placed from HELSB arrears register; pending first trace.'],
            ['Mapalo Kalaba', 'F', '365120/10/1', '+260 977 715 415', 'mapalo.kalaba@example.zm', 'Plot 18, Olympia, Lusaka', 'University of Zambia (UNZA)', 2023, 39400.00, 2, CaseStatus::Assigned, CaseStage::Soft, TrackingStatus::InProgress, 'Grace period ended; tracing current employer via PACRA and ZRA TPIN cross-check.'],
            ['Sibongile Ngoma', 'F', '252870/71/1', '+260 966 826 516', 'sibongile.ngoma@example.zm', 'Plot 5, Dambwa North, Livingstone', 'Kwame Nkrumah University (KNU)', 2018, 58200.00, 7, CaseStatus::LegalAction, CaseStage::Legal, TrackingStatus::Unreachable, 'No response to registered mail at Livingstone address; phone unreachable for 90+ days.'],
            ['Tinashe Mumba', 'M', '327590/81/1', '+260 955 937 617', 'tinashe.mumba@example.zm', 'Plot 33, Kyawama, Solwezi', 'Copperbelt University (CBU)', 2019, 88400.00, 6, CaseStatus::PromiseToPay, CaseStage::Soft, TrackingStatus::InProgress, 'Contacted by phone; promised to submit employer details from Kansanshi Mine this week.'],
            ['Kasongo Chilinda', 'M', '271034/41/1', '+260 977 048 718', 'kasongo.chilinda@example.zm', 'Plot 22, Luangwa, Kabwe', 'Mulungushi University (MU)', 2017, 73100.00, 8, CaseStatus::New, CaseStage::Hard, TrackingStatus::Pending, '2017 graduate with zero repayments; queued for priority field trace.'],
            ['Sampa Mwila', 'F', '349812/51/1', '+260 966 159 819', 'sampa.mwila@example.zm', 'Plot 71, Itawa, Ndola', 'Levy Mwanawasa Medical University (LMMU)', 2022, 52600.00, 3, CaseStatus::New, CaseStage::Soft, TrackingStatus::Pending, 'Recently referred by HELSB recoveries; awaiting initial verification.'],
            ['Lubuto Sichone', 'M', '238670/10/1', '+260 955 260 920', 'lubuto.sichone@example.zm', 'Plot 14, Ibex Hill, Lusaka', 'University of Zambia (UNZA)', 2018, 69900.00, 7, CaseStatus::Contacted, CaseStage::Hard, TrackingStatus::Unreachable, 'Visited Ibex Hill plot; tenant confirmed beneficiary moved abroad in 2023.'],
        ];

        $paymentsMap = [
            0 => ['amount' => 12500.00, 'method' => 'bank_transfer'],
            10 => ['amount' => 8500.00, 'method' => 'mobile_money'],
            12 => ['amount' => 61000.00, 'method' => 'bank_transfer'],
        ];

        foreach ($beneficiaries as $index => $row) {
            [$name, $sex, $nrc, $phone, $email, $address, $institution, $gradYear, $amount, $yearsOverdue, $status, $stage, $trackingStatus, $trackingNotes] = $row;

            $dueDate = now()->subYears($yearsOverdue)->startOfMonth()->toDateString();
            $isTracked = $trackingStatus !== TrackingStatus::Pending;

            $case = DebtCase::create([
                'client_id' => $client->id,
                'reference' => 'HELSB-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'debtor_name' => $name,
                'beneficiary_category_id' => $studentLoanCategory?->id,
                'graduation_year' => $gradYear,
                'institution' => $institution,
                'debtor_phone' => $phone,
                'debtor_email' => $email,
                'debtor_national_id' => $nrc,
                'debtor_address' => $address,
                'amount_owed' => $amount,
                'currency' => 'ZMW',
                'due_date' => $dueDate,
                'date_of_default' => $dueDate,
                'notes' => "HELSB Student Loan ({$institution}, Class of {$gradYear}). Repayment due 12 months post-graduation at 10% p.a.",
                'status' => $status->value,
                'stage' => $stage->value,
                'tracking_status' => $trackingStatus->value,
                'tracked_at' => $isTracked ? now()->subDays(2 + $index) : null,
                'tracked_by' => $isTracked ? $falconTracker?->id : null,
                'tracking_notes' => $trackingNotes,
                'priority' => in_array($status, [CaseStatus::LegalAction, CaseStatus::Enforcement], true) || $yearsOverdue >= 7 ? 'high' : 'normal',
                'last_contacted_at' => $trackingStatus === TrackingStatus::Found ? now()->subDays(3 + $index) : null,
                'next_action_at' => $status !== CaseStatus::Paid ? now()->addDays(3 + ($index % 7)) : null,
                'closed_at' => $status === CaseStatus::Paid ? now()->subDays(5) : null,
                'data_source' => 'HELSB Revolving Fund Arrears Register',
            ]);

            $case->events()->create([
                'type' => 'beneficiary_added',
                'description' => "HELSB student loan beneficiary ({$institution}, graduated {$gradYear}) placed for recovery.",
                'is_internal' => false,
                'created_by' => $owner->id,
            ]);

            if ($isTracked) {
                $case->events()->create([
                    'type' => 'tracking_updated',
                    'description' => 'Tracking status set to '.$trackingStatus->label().': '.$trackingNotes,
                    'is_internal' => false,
                    'created_by' => $falconTracker?->id ?? $owner->id,
                ]);
            }

            if (isset($paymentsMap[$index])) {
                $payment = Payment::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'recorded_by' => $owner->id,
                    'amount' => $paymentsMap[$index]['amount'],
                    'currency' => 'ZMW',
                    'paid_at' => now()->subDays(12 - ($index % 5)),
                    'method' => $paymentsMap[$index]['method'],
                    'receipt_number' => 'HELSB-RCPT-'.str_pad((string) ($index + 101), 4, '0', STR_PAD_LEFT),
                    'status' => 'confirmed',
                ]);

                $case->events()->create([
                    'type' => 'payment',
                    'description' => 'Payment of ZMW '.number_format((float) $payment->amount, 2).' recorded ('.$payment->receipt_number.').',
                    'is_internal' => false,
                    'created_by' => $owner->id,
                ]);
            }

            if ($index === 1) {
                $plan = PaymentPlan::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'created_by' => $owner->id,
                    'total_amount' => $amount,
                    'installment_amount' => 3500.00,
                    'frequency' => 'monthly',
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'status' => 'active',
                    'notes' => 'HELSB graduate payroll deduction arrangement.',
                ]);

                for ($i = 0; $i < 6; $i++) {
                    PaymentPlanInstallment::create([
                        'payment_plan_id' => $plan->id,
                        'due_date' => now()->startOfMonth()->addMonths($i)->toDateString(),
                        'amount' => 3500.00,
                        'status' => 'pending',
                    ]);
                }
            }
        }
    }

    private function seedDocuments(Client $client, User $owner): void
    {
        $disk = app(DocumentService::class)->activeDisk();

        if ($disk === 'r2' && empty(config('filesystems.disks.r2.bucket'))) {
            return;
        }

        $cases = $client->debtCases()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('reference')
            ->get();

        $femaleIndexes = [1, 2, 5, 6, 8, 10, 13, 14, 15, 18];

        foreach ($cases as $index => $case) {
            $existing = $case->documents()
                ->withoutGlobalScopes()
                ->pluck('category')
                ->all();

            $slug = Str::slug($case->reference ?: $case->debtor_name);
            $isFemale = in_array($index, $femaleIndexes, true);
            $portrait = $this->loadZambianPortrait($isFemale, $index);
            $photoDataUri = 'data:'.$portrait['mime'].';base64,'.base64_encode($portrait['bytes']);

            if (! in_array(DocumentCategory::Selfie->value, $existing, true)) {
                $this->storeDocument(
                    case: $case,
                    uploaderId: $owner->id,
                    disk: $disk,
                    category: DocumentCategory::Selfie,
                    title: 'Beneficiary Selfie',
                    filename: $slug.'-selfie.'.$portrait['ext'],
                    mime: $portrait['mime'],
                    contents: $portrait['bytes'],
                    notes: 'HELSB beneficiary KYC verification selfie.',
                );
            }

            if (! in_array(DocumentCategory::NationalId->value, $existing, true)) {
                $pdfBytes = Pdf::loadView('seeders.zambian-nrc-pdf', [
                    'client' => $client,
                    'case' => $case,
                    'photoDataUri' => $photoDataUri,
                    'sex' => $isFemale ? 'F' : 'M',
                ])->setPaper('a4')->output();

                $this->storeDocument(
                    case: $case,
                    uploaderId: $owner->id,
                    disk: $disk,
                    category: DocumentCategory::NationalId,
                    title: 'Zambian National Registration Card (NRC)',
                    filename: $slug.'-zambian-nrc.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Zambian Green NRC ('.$case->debtor_national_id.') on file.',
                );
            }

            if (! in_array(DocumentCategory::Agreement->value, $existing, true)) {
                $pdfBytes = Pdf::loadView('seeders.beneficiary-document-pdf', [
                    'client' => $client,
                    'case' => $case,
                    'type' => 'agreement',
                    'title' => 'HELSB Student Loan Agreement - '.$case->debtor_name,
                    'photoDataUri' => null,
                ])->setPaper('a4')->output();

                $this->storeDocument(
                    case: $case,
                    uploaderId: $owner->id,
                    disk: $disk,
                    category: DocumentCategory::Agreement,
                    title: 'HELSB Student Loan Agreement',
                    filename: $slug.'-loan-agreement.pdf',
                    mime: 'application/pdf',
                    contents: $pdfBytes,
                    notes: 'Executed HELSB student loan bond agreement.',
                );
            }
        }
    }

    /** @return array{bytes: string, mime: string, ext: string} */
    private function loadZambianPortrait(bool $isFemale, int $index): array
    {
        $pool = $isFemale ? self::FEMALE_PORTRAITS : self::MALE_PORTRAITS;
        $filename = $pool[$index % count($pool)];
        $path = database_path('seeders/assets/selfies/'.$filename);

        if (is_file($path)) {
            $bytes = file_get_contents($path);
            if ($bytes !== false && strlen($bytes) > 0) {
                return [
                    'bytes' => $bytes,
                    'mime' => 'image/jpeg',
                    'ext' => 'jpg',
                ];
            }
        }

        // Fallback PNG if asset missing in CI
        $img = imagecreatetruecolor(200, 200);
        imagefill($img, 0, 0, imagecolorallocate($img, 27, 94, 32));
        ob_start();
        imagepng($img);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return ['bytes' => $bytes, 'mime' => 'image/png', 'ext' => 'png'];
    }

    private function storeDocument(
        DebtCase $case,
        string $uploaderId,
        string $disk,
        DocumentCategory $category,
        string $title,
        string $filename,
        string $mime,
        string $contents,
        string $notes,
    ): void {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $path = 'documents/'.$case->client_id.'/'.$case->id.'/'.Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');

        Storage::disk($disk)->put($path, $contents);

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
    }
}
