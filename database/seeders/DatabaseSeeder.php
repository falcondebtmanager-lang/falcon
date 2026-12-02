<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo accounts are only created in the local environment. In every
        // other environment create the first admin with `php artisan falcon:create-admin`.
        if (! app()->environment('local') && ! filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@falcon.test'],
            [
                'name' => 'Falcon Admin',
                'role' => Role::FalconAdmin,
                'password' => 'Falcon-Demo-2026!',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $client = Client::firstOrCreate(
            ['name' => 'Acme Debtors'],
            [
                'registration_number' => 'DEMO-0001',
                'contact_name' => 'Acme Finance',
                'contact_email' => 'finance@acme.test',
                'status' => 'active',
            ],
        );

        User::firstOrCreate(
            ['email' => 'owner@acme.test'],
            [
                'name' => 'Acme Owner',
                'role' => Role::ClientOwner,
                'client_id' => $client->id,
                'password' => 'Falcon-Demo-2026!',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $this->call(DemoBorrowerSeeder::class);

        $this->command?->info('Local demo accounts created:');
        $this->command?->line('  Falcon admin: admin@falcon.test / Falcon-Demo-2026!  (sign in at /falcon/login)');
        $this->command?->line('  Client owner: owner@acme.test / Falcon-Demo-2026!  (sign in at /login)');
        $this->command?->line(config('auth.two_factor.required')
            ? '  Two-factor setup is required at first login.'
            : '  Two-factor authentication is disabled in this environment.');
    }
}
