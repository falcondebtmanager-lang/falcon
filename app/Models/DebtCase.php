<?php

namespace App\Models;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Enums\TrackingStatus;
use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DebtCase extends Model
{
    use BelongsToClient, HasUuids, SoftDeletes;

    protected $table = 'debt_cases';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            // Sensitive personal data is encrypted at rest with the app key.
            'debtor_phone' => 'encrypted',
            'debtor_alt_phone' => 'encrypted',
            'debtor_national_id' => 'encrypted',
            'amount_owed' => 'decimal:2',
            'due_date' => 'date',
            'date_of_default' => 'date',
            'next_action_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'closed_at' => 'datetime',
            'tracked_at' => 'datetime',
            'graduation_year' => 'integer',
            'retention_until' => 'date',
            'stage' => CaseStage::class,
            'status' => CaseStatus::class,
            'tracking_status' => TrackingStatus::class,
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(UploadBatch::class, 'batch_id');
    }

    public function beneficiaryCategory(): BelongsTo
    {
        return $this->belongsTo(BeneficiaryCategory::class, 'beneficiary_category_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function tracker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tracked_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CaseEvent::class, 'case_id')->latest();
    }

    /** Timeline entries a client is allowed to see. */
    public function clientVisibleEvents(): HasMany
    {
        return $this->events()->where('is_internal', false);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'case_id')->latest('paid_at');
    }

    public function confirmedPayments(): HasMany
    {
        return $this->payments()->whereNull('reversed_at');
    }

    public function paymentPlans(): HasMany
    {
        return $this->hasMany(PaymentPlan::class, 'case_id')->latest();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'case_id')->latest('due_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'case_id')->latest();
    }

    public function clientVisibleDocuments(): HasMany
    {
        return $this->documents()->where('visibility', 'client');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class, 'case_id')->latest();
    }

    public function legalMatters(): HasMany
    {
        return $this->hasMany(LegalMatter::class, 'case_id')->latest();
    }

    public function fieldVisits(): HasMany
    {
        return $this->hasMany(FieldVisit::class, 'case_id')->latest('scheduled_at');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'case_id')->latest();
    }

    public function recoveredAmount(): float
    {
        return (float) $this->confirmedPayments()->sum('amount');
    }

    /** Uses a pre-loaded `recovered_sum` aggregate when available. */
    public function recoveredTotal(): float
    {
        $sum = $this->getAttribute('recovered_sum');

        return $sum === null ? $this->recoveredAmount() : (float) $sum;
    }

    public function outstandingAmount(): float
    {
        return max(0, (float) $this->amount_owed - $this->recoveredTotal());
    }

    public function recoveryRate(): float
    {
        $owed = (float) $this->amount_owed;

        return $owed > 0 ? min(100, round($this->recoveredTotal() / $owed * 100, 1)) : 0.0;
    }

    public function isSettled(): bool
    {
        return in_array($this->status->value, ['paid', 'closed_unrecoverable', 'closed_withdrawn'], true);
    }

    public function daysOverdue(): int
    {
        if (! $this->due_date || $this->isSettled()) {
            return 0;
        }

        $due = $this->due_date->copy()->startOfDay();

        if ($due->gte(now()->startOfDay())) {
            return 0;
        }

        return (int) $due->diffInDays(now()->startOfDay());
    }

    public function agingBucket(): string
    {
        if ($this->isSettled()) {
            return 'settled';
        }

        $days = $this->daysOverdue();

        return match (true) {
            $days === 0 => 'current',
            $days <= 30 => '1-30',
            $days <= 60 => '31-60',
            $days <= 90 => '61-90',
            default => '90+',
        };
    }

    public function agingLabel(): string
    {
        if ($this->agingBucket() === 'settled') {
            return 'Settled';
        }

        return self::agingFilterOptions()[$this->agingBucket()] ?? '90+ days';
    }

    /** @return array<string, string> */
    public static function agingFilterOptions(): array
    {
        return [
            'current' => 'Current',
            '1-30' => '1-30 days',
            '31-60' => '31-60 days',
            '61-90' => '61-90 days',
            '90+' => '90+ days',
        ];
    }

    /** @return array{label: string, tone: string} */
    public function riskBand(): array
    {
        if ($this->isSettled()) {
            return ['label' => 'Settled', 'tone' => 'bg-emerald-100 text-emerald-800'];
        }

        $bucket = $this->agingBucket();

        return match ($bucket) {
            'current' => ['label' => 'Low', 'tone' => 'bg-emerald-100 text-emerald-800'],
            '1-30' => ['label' => 'Medium', 'tone' => 'bg-amber-100 text-amber-800'],
            '31-60' => ['label' => 'High', 'tone' => 'bg-orange-100 text-orange-800'],
            default => ['label' => 'Critical', 'tone' => 'bg-rose-100 text-rose-800'],
        };
    }
}
