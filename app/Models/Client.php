<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasUuids;

    protected $fillable = [
        'name', 'logo_path', 'registration_number', 'contact_name', 'contact_email',
        'contact_phone', 'website', 'status', 'notes', 'dpa_accepted_at', 'dpa_version',
        'dpa_accepted_by', 'commission_rate', 'billing_email', 'billing_address',
        'retention_months',
    ];

    protected function casts(): array
    {
        return [
            'dpa_accepted_at' => 'datetime',
            'commission_rate' => 'decimal:2',
            'retention_months' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function debtCases(): HasMany
    {
        return $this->hasMany(DebtCase::class);
    }

    public function beneficiaryCategories(): HasMany
    {
        return $this->hasMany(BeneficiaryCategory::class);
    }

    public function uploadBatches(): HasMany
    {
        return $this->hasMany(UploadBatch::class);
    }

    public function importMappings(): HasMany
    {
        return $this->hasMany(ImportMapping::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function dataRequests(): HasMany
    {
        return $this->hasMany(DataSubjectRequest::class);
    }

    public function communicationTemplates(): HasMany
    {
        return $this->hasMany(CommunicationTemplate::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset($this->logo_path) : null;
    }
}
