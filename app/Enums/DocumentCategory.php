<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case NationalId = 'national_id';
    case Selfie = 'selfie';
    case Payslip = 'payslip';
    case ProofOfAddress = 'proof_of_address';
    case BankStatement = 'bank_statement';
    case EmploymentLetter = 'employment_letter';
    case GuarantorId = 'guarantor_id';
    case Agreement = 'agreement';
    case ProofOfDebt = 'proof_of_debt';
    case Collateral = 'collateral';
    case PaymentPlan = 'payment_plan';
    case Correspondence = 'correspondence';
    case Legal = 'legal';
    case General = 'general';

    /** Safe common document and image formats (excludes active scripts like html/svg/php/exe). */
    public const COMMON_EXTENSIONS = [
        'pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'tif', 'tiff', 'heic', 'heif',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'rtf', 'odt', 'ods',
    ];

    public const ID_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const SELFIE_EXTENSIONS = ['png', 'jpg', 'jpeg'];

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'National ID / Passport',
            self::Selfie => 'Beneficiary Selfie',
            self::Payslip => 'Payslip / Proof of Income',
            self::ProofOfAddress => 'Proof of Address',
            self::BankStatement => 'Bank / Mobile Money Statement',
            self::EmploymentLetter => 'Employment / Confirmation Letter',
            self::GuarantorId => 'Guarantor / Next-of-Kin ID',
            self::Agreement => 'Loan Agreement / Contract',
            self::ProofOfDebt => 'Proof of Debt / Statement',
            self::Collateral => 'Collateral / Asset Title',
            self::PaymentPlan => 'Signed Payment Plan',
            self::Correspondence => 'Correspondence',
            self::Legal => 'Legal / Court Document',
            self::General => 'Other Supporting Document',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::NationalId => 'National ID',
            self::Selfie => 'Selfie',
            self::Payslip => 'Payslip',
            self::ProofOfAddress => 'Proof of Address',
            self::BankStatement => 'Bank Statement',
            self::EmploymentLetter => 'Employment Letter',
            self::GuarantorId => 'Guarantor ID',
            self::Agreement => 'Loan Agreement',
            self::ProofOfDebt => 'Proof of Debt',
            self::Collateral => 'Collateral',
            self::PaymentPlan => 'Payment Plan',
            self::Correspondence => 'Correspondence',
            self::Legal => 'Legal',
            self::General => 'Other',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::NationalId, self::Selfie, self::GuarantorId => 'Identity & KYC',
            self::Payslip, self::ProofOfAddress, self::BankStatement, self::EmploymentLetter => 'Income & Address',
            default => 'Loan & Recovery',
        };
    }

    /** @return array<int, string> */
    public function allowedExtensions(): array
    {
        return match ($this) {
            self::NationalId => self::ID_EXTENSIONS,
            self::Selfie => self::SELFIE_EXTENSIONS,
            default => self::COMMON_EXTENSIONS,
        };
    }

    public function acceptAttribute(): string
    {
        return match ($this) {
            self::NationalId => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
            self::Selfie => '.png,.jpg,.jpeg,image/png,image/jpeg',
            default => collect($this->allowedExtensions())->map(fn (string $ext) => '.'.$ext)->implode(','),
        };
    }

    public function formatHint(): string
    {
        return match ($this) {
            self::NationalId => 'PDF, JPG, JPEG, or PNG',
            self::Selfie => 'PNG, JPG, or JPEG image',
            default => 'PDF, image, Word, Excel, CSV, or text',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::NationalId, self::Selfie, self::GuarantorId => 'bg-brand-100 text-brand-800',
            self::Payslip, self::ProofOfAddress, self::BankStatement, self::EmploymentLetter => 'bg-emerald-100 text-emerald-800',
            self::Legal, self::Collateral => 'bg-amber-100 text-amber-800',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    /** Core onboarding / KYC documents tracked in the beneficiary completeness checklist. */
    public static function checklistTypes(): array
    {
        return [
            self::NationalId,
            self::Selfie,
            self::Payslip,
            self::ProofOfAddress,
            self::Agreement,
        ];
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $cat) => [$cat->value => $cat->label()])
            ->all();
    }

    /** @return array<string, array<int, self>> */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::cases() as $case) {
            $groups[$case->group()][] = $case;
        }

        return $groups;
    }

    /** Metadata passed to frontend forms for dynamic accept attributes and format hints. */
    public static function frontendMeta(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $cat) => [
                $cat->value => [
                    'label' => $cat->label(),
                    'accept' => $cat->acceptAttribute(),
                    'hint' => $cat->formatHint(),
                ],
            ])
            ->all();
    }
}
