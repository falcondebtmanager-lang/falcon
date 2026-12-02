<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'client_id', 'name', 'email', 'role', 'is_active', 'password',
        'permissions', 'team', 'failed_login_attempts', 'locked_until',
        'last_login_ip', 'password_changed_at',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'password_changed_at' => 'datetime',
            'permissions' => 'array',
            'failed_login_attempts' => 'integer',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignedCases(): HasMany
    {
        return $this->hasMany(DebtCase::class, 'assigned_to');
    }

    public function invitationsSent(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invited_by');
    }

    public function isFalcon(): bool
    {
        return $this->role->isFalcon();
    }

    public function isClient(): bool
    {
        return $this->role->isClient();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::FalconAdmin;
    }

    public function canUpload(): bool
    {
        return $this->isFalcon() || $this->role->canUpload();
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class);
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** @return array<int, string> */
    public static function permissionOptions(): array
    {
        return [
            'cases.act' => 'Act on cases (status, assignment, notes)',
            'cases.view' => 'View cases',
            'clients.manage' => 'Manage client accounts',
            'clients.view' => 'View client accounts',
            'users.manage' => 'Manage users and invitations',
            'audit.view' => 'View audit log',
            'finance.manage' => 'Record payments, plans and invoices',
            'finance.view' => 'View payments and billing',
            'reports.view' => 'View and export reports',
            'tasks.manage' => 'Manage tasks and reminders',
            'docs.manage' => 'Manage documents',
            'comms.manage' => 'Send communications and manage templates',
            'legal.manage' => 'Manage legal matters',
            'field.manage' => 'Manage field visits',
            'assets.manage' => 'Manage assets and auctions',
            'settings.manage' => 'Manage webhooks and system settings',
            'data.requests' => 'Raise data subject requests',
        ];
    }

    /** @return array<int, string> */
    public function defaultPermissions(): array
    {
        return match ($this->role) {
            Role::FalconAdmin => array_keys(self::permissionOptions()),
            Role::FalconStaff => [
                'cases.act', 'cases.view', 'clients.view', 'reports.view', 'tasks.manage',
                'docs.manage', 'comms.manage', 'legal.manage', 'field.manage',
                'assets.manage', 'finance.manage', 'finance.view', 'audit.view',
            ],
            Role::ClientOwner => ['cases.view', 'clients.view', 'reports.view', 'finance.view', 'data.requests'],
            Role::ClientUploader => ['cases.view', 'clients.view', 'reports.view'],
            Role::ClientViewer => ['cases.view', 'reports.view'],
        };
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($permission, array_merge($this->defaultPermissions(), $this->permissions ?? []), true);
    }

    public function grantedPermissions(): array
    {
        return array_values(array_unique(array_merge($this->defaultPermissions(), $this->permissions ?? [])));
    }

    public function unreadNotificationCount(): int
    {
        return $this->portalNotifications()->whereNull('read_at')->count();
    }
}
