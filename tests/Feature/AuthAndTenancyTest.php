<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndTenancyTest extends TestCase
{
    use RefreshDatabase;

    private function twoFactorUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ], $attributes));
    }

    public function test_two_factor_setup_is_required_when_enabled(): void
    {
        config(['auth.two_factor.required' => true]);

        $user = User::factory()->create(['role' => Role::FalconAdmin]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('two-factor.setup'));
    }

    public function test_two_factor_is_bypassed_when_disabled(): void
    {
        config(['auth.two_factor.required' => false]);

        $user = User::factory()->create(['role' => Role::FalconAdmin]);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_two_factor_verified_falcon_user_can_see_dashboard(): void
    {
        config(['auth.two_factor.required' => true]);

        $user = $this->twoFactorUser(['role' => Role::FalconAdmin]);

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome');
    }

    public function test_client_users_only_see_their_own_cases(): void
    {
        $clientA = Client::create(['name' => 'Client A']);
        $clientB = Client::create(['name' => 'Client B']);

        DebtCase::create(['client_id' => $clientA->id, 'reference' => 'A-001', 'debtor_name' => 'Alice', 'amount_owed' => 100]);
        DebtCase::create(['client_id' => $clientB->id, 'reference' => 'B-001', 'debtor_name' => 'Bob', 'amount_owed' => 200]);

        $user = $this->twoFactorUser(['role' => Role::ClientViewer, 'client_id' => $clientA->id]);

        $this->actingAs($user)
            ->withSession(['2fa_verified' => true])
            ->get('/cases')
            ->assertOk()
            ->assertSee('A-001')
            ->assertDontSee('B-001');
    }

    public function test_a_falcon_user_can_sign_in_via_the_staff_portal(): void
    {
        $user = User::factory()->create([
            'role' => Role::FalconAdmin,
            'password' => Hash::make('secret-password'),
        ]);

        $this->post('/falcon/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_client_user_can_sign_in_via_the_client_portal(): void
    {
        $client = Client::create(['name' => 'Client A']);

        $user = User::factory()->create([
            'role' => Role::ClientOwner,
            'client_id' => $client->id,
            'password' => Hash::make('secret-password'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_falcon_user_cannot_sign_in_via_the_client_portal(): void
    {
        $user = User::factory()->create([
            'role' => Role::FalconAdmin,
            'password' => Hash::make('secret-password'),
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_client_user_cannot_sign_in_via_the_staff_portal(): void
    {
        $client = Client::create(['name' => 'Client A']);

        $user = User::factory()->create([
            'role' => Role::ClientOwner,
            'client_id' => $client->id,
            'password' => Hash::make('secret-password'),
        ]);

        $this->from('/falcon/login')->post('/falcon/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/falcon/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_matching_login_portal(): void
    {
        $this->get('/clients')->assertRedirect(route('falcon.login'));
        $this->get('/users')->assertRedirect(route('falcon.login'));
        $this->get('/audit')->assertRedirect(route('falcon.login'));
        $this->get('/cases')->assertRedirect(route('login'));
    }
}
