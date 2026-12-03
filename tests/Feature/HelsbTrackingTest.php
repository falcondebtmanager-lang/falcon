<?php

namespace Tests\Feature;

use App\Enums\DocumentCategory;
use App\Enums\Role;
use App\Enums\TrackingStatus;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\User;
use Database\Seeders\HelsbSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelsbTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_helsb_seeder_creates_client_account_logo_and_20_student_loan_borrowers(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        User::create([
            'name' => 'Falcon Admin',
            'email' => 'admin@falcon.test',
            'role' => Role::FalconAdmin,
            'password' => 'Falcon-Demo-2026!',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->seed(HelsbSeeder::class);

        $client = Client::where('name', 'Higher Education Loans and Scholarships Board (HELSB)')->first();
        $this->assertNotNull($client);
        $this->assertSame('images/helsb-logo.png', $client->logo_path);
        $this->assertSame('https://helsb.gov.zm', $client->website);

        $owner = User::where('email', 'recoveries@helsb.gov.zm')->first();
        $this->assertNotNull($owner);
        $this->assertSame($client->id, $owner->client_id);
        $this->assertSame(Role::ClientOwner, $owner->role);

        $cases = DebtCase::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->with('borrowerCategory')
            ->get();

        $this->assertCount(20, $cases);
        $this->assertTrue($cases->every(fn (DebtCase $case) => $case->borrowerCategory?->slug === 'student-loan'));
        $this->assertTrue($cases->every(fn (DebtCase $case) => preg_match('/^\d{6}\/\d{2}\/\d$/', (string) $case->debtor_national_id) === 1));

        $sample = $cases->first();
        $docs = $sample->documents()->withoutGlobalScopes()->get();
        $this->assertTrue($docs->contains('category', DocumentCategory::Selfie->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::NationalId->value));
        $this->assertTrue($docs->contains('category', DocumentCategory::Agreement->value));
    }

    public function test_falcon_admin_can_track_borrowers_and_helsb_portal_displays_tracking_kpis(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        $admin = User::create([
            'name' => 'Falcon Admin',
            'email' => 'admin@falcon.test',
            'role' => Role::FalconAdmin,
            'password' => 'Falcon-Demo-2026!',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->seed(HelsbSeeder::class);

        $client = Client::where('name', 'Higher Education Loans and Scholarships Board (HELSB)')->firstOrFail();
        $owner = User::where('email', 'recoveries@helsb.gov.zm')->firstOrFail();

        $pendingCase = DebtCase::withoutGlobalScopes()
            ->where('client_id', $client->id)
            ->where('tracking_status', TrackingStatus::Pending->value)
            ->firstOrFail();

        // Falcon admin updates tracking status to Found.
        $this->actingAs($admin)
            ->patch('/cases/'.$pendingCase->id.'/tracking', [
                'tracking_status' => TrackingStatus::Found->value,
                'tracking_notes' => 'Located working at ZESCO Head Office in Lusaka.',
            ])
            ->assertRedirect('/cases/'.$pendingCase->id);

        $pendingCase->refresh();
        $this->assertSame(TrackingStatus::Found, $pendingCase->tracking_status);
        $this->assertSame($admin->id, $pendingCase->tracked_by);
        $this->assertNotNull($pendingCase->tracked_at);

        // Falcon admin can filter cases by tracking status.
        $this->actingAs($admin)
            ->get('/cases?tracking_status=found')
            ->assertOk()
            ->assertSee($pendingCase->reference);

        // HELSB client owner sees tracking KPIs and logo on their dashboard.
        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('images/helsb-logo.png')
            ->assertSee('Borrower tracking status')
            ->assertSee('Tracked borrowers')
            ->assertSee('Found / Located')
            ->assertSee('Pending');

        // HELSB client owner can filter borrowers by tracking status.
        $this->actingAs($owner)
            ->get('/borrowers?tracking_status=found')
            ->assertOk()
            ->assertSee($pendingCase->debtor_name);
    }
}
