<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'falcon:create-admin';

    protected $description = 'Interactively create a Falcon admin (no default passwords, ever)';

    public function handle(AuditLogger $audit): int
    {
        $name = text('Full name', required: true);
        $email = text('Email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL)
            ? (User::where('email', strtolower($v))->exists() ? 'Email already in use.' : null)
            : 'Enter a valid email.');
        $pass = password('Password (min 12 chars)', required: true,
            validate: fn ($v) => strlen($v) < 12 ? 'At least 12 characters.' : null);

        $user = User::create([
            'name' => $name,
            'email' => strtolower($email),
            'role' => Role::FalconAdmin,
            'password' => $pass,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $audit->log('admin.created_via_cli', $user, [], $user);
        $this->info("Falcon admin created: {$user->email}. 2FA setup is required at first login.");

        return self::SUCCESS;
    }
}
