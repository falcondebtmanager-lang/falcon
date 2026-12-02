<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ApiToken;
use App\Models\Asset;
use App\Models\Auction;
use App\Models\AuctionLot;
use App\Models\Client;
use App\Models\CommunicationTemplate;
use App\Models\DataSubjectRequest;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\FieldVisit;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PortalNotification;
use App\Models\SavedView;
use App\Models\Task;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => Role::FalconAdmin,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [],
        ]);
    }

    private function signIn(User $user): self
    {
        return $this->actingAs($user)->withSession(['2fa_verified' => true]);
    }

    private function makeClient(string $name = 'Acme Ltd', array $attributes = []): Client
    {
        return Client::create(array_merge(['name' => $name], $attributes));
    }

    private function makeCase(Client $client, string $reference = 'REF-1', array $attributes = []): DebtCase
    {
        return DebtCase::create(array_merge([
            'client_id' => $client->id,
            'reference' => $reference,
            'debtor_name' => 'Jane Doe',
            'amount_owed' => 1000,
        ], $attributes));
    }

    public function test_payments_plans_and_client_notifications(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient();
        $case = $this->makeCase($client);
        $owner = User::factory()->create(['role' => Role::ClientOwner, 'client_id' => $client->id]);

        $this->signIn($admin)->post('/cases/'.$case->id.'/payments', [
            'amount' => 250,
            'paid_at' => now()->toDateString(),
            'method' => 'bank_transfer',
            'reference' => 'TXN-1',
        ])->assertRedirect();

        $payment = Payment::firstOrFail();
        $this->assertSame('250.00', $payment->amount);
        $this->assertDatabaseHas('portal_notifications', ['user_id' => $owner->id, 'type' => 'payment']);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'type' => 'payment']);

        $this->post('/payments/'.$payment->id.'/reverse')->assertRedirect();
        $this->assertNotNull($payment->refresh()->reversed_at);
        $this->assertSame('reversed', $payment->status);

        $this->post('/cases/'.$case->id.'/payment-plans', [
            'total_amount' => 300,
            'installment_amount' => 100,
            'frequency' => 'weekly',
            'start_date' => now()->toDateString(),
        ])->assertRedirect();

        $plan = PaymentPlan::firstOrFail();
        $this->assertCount(3, $plan->installments);
        $this->assertSame('active', $plan->status);

        $installment = $plan->installments()->firstOrFail();
        $this->post('/installments/'.$installment->id.'/pay', ['method' => 'cash'])->assertRedirect();

        $this->assertSame('paid', $installment->refresh()->status);
        $this->assertNotNull($installment->payment_id);
        $this->assertSame(2, Payment::count());
    }

    public function test_task_lifecycle_and_assignment_notifications(): void
    {
        $admin = $this->admin();
        $staff = User::factory()->create(['role' => Role::FalconStaff]);
        $case = $this->makeCase($this->makeClient());

        $this->signIn($admin)->post('/cases/'.$case->id.'/tasks', [
            'title' => 'Call debtor',
            'priority' => 'high',
            'assigned_to' => $staff->id,
            'due_at' => now()->addDay()->toDateTimeString(),
        ])->assertRedirect();

        $task = Task::firstOrFail();
        $this->assertSame('open', $task->status);
        $this->assertDatabaseHas('portal_notifications', ['user_id' => $staff->id, 'type' => 'task']);

        $this->patch('/tasks/'.$task->id, [
            'status' => 'in_progress',
            'priority' => 'urgent',
            'assigned_to' => $admin->id,
            'due_at' => now()->addDays(2)->toDateTimeString(),
        ])->assertRedirect();

        $task->refresh();
        $this->assertSame('in_progress', $task->status);
        $this->assertSame($admin->id, $task->assigned_to);

        $this->post('/tasks/'.$task->id.'/complete')->assertRedirect();
        $task->refresh();
        $this->assertSame('done', $task->status);
        $this->assertNotNull($task->completed_at);

        $this->delete('/tasks/'.$task->id)->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_communications_and_templates(): void
    {
        $admin = $this->admin();
        $case = $this->makeCase($this->makeClient());

        $this->signIn($admin)->post('/templates', [
            'name' => 'Reminder',
            'channel' => 'email',
            'subject' => 'Please pay',
            'body' => 'This is a reminder.',
        ])->assertRedirect();

        $template = CommunicationTemplate::firstOrFail();
        $this->assertTrue($template->is_active);

        $this->patch('/templates/'.$template->id, [
            'name' => 'Reminder v2',
            'channel' => 'sms',
            'body' => 'Short reminder.',
            'is_active' => 0,
        ])->assertRedirect();

        $template->refresh();
        $this->assertSame('Reminder v2', $template->name);
        $this->assertFalse($template->is_active);

        $this->delete('/templates/'.$template->id)->assertRedirect();
        $this->assertDatabaseMissing('communication_templates', ['id' => $template->id]);

        $this->post('/cases/'.$case->id.'/communications', [
            'channel' => 'note',
            'body' => 'Called the debtor.',
        ])->assertRedirect();

        $this->assertDatabaseHas('communications', ['case_id' => $case->id, 'channel' => 'note']);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'type' => 'communication']);
    }

    public function test_document_upload_download_and_delete(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $case = $this->makeCase($this->makeClient());

        $file = UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf');

        $this->signIn($admin)->post('/cases/'.$case->id.'/documents', [
            'title' => 'Proof of debt',
            'file' => $file,
            'category' => 'proof_of_debt',
            'visibility' => 'client',
        ])->assertRedirect();

        $document = Document::firstOrFail();
        Storage::disk('local')->assertExists($document->stored_path);

        $this->get('/documents/'.$document->id)->assertOk();

        $this->delete('/documents/'.$document->id)->assertRedirect();
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->stored_path);
    }

    public function test_field_visit_scheduling_and_check_in_out(): void
    {
        $admin = $this->admin();
        $agent = User::factory()->create(['role' => Role::FalconStaff]);
        $case = $this->makeCase($this->makeClient());

        $this->signIn($admin)->post('/cases/'.$case->id.'/field-visits', [
            'scheduled_at' => now()->addDay()->toDateTimeString(),
            'agent_id' => $agent->id,
            'notes' => 'First visit',
        ])->assertRedirect();

        $visit = FieldVisit::firstOrFail();
        $this->assertSame('scheduled', $visit->status);
        $this->assertDatabaseHas('portal_notifications', ['user_id' => $agent->id, 'type' => 'field_visit']);

        $this->patch('/visits/'.$visit->id, [
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(2)->toDateTimeString(),
            'agent_id' => $agent->id,
        ])->assertRedirect();

        $this->post('/visits/'.$visit->id.'/check-in', [
            'latitude' => -15.4167,
            'longitude' => 28.2833,
        ])->assertRedirect();

        $visit->refresh();
        $this->assertSame('in_progress', $visit->status);
        $this->assertNotNull($visit->checked_in_at);

        $this->post('/visits/'.$visit->id.'/check-out', [
            'outcome' => 'Promise to pay',
        ])->assertRedirect();

        $visit->refresh();
        $this->assertSame('completed', $visit->status);
        $this->assertNotNull($visit->checked_out_at);
        $this->assertSame('Promise to pay', $visit->outcome);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'type' => 'field_visit']);
    }

    public function test_assets_and_auction_lots(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient();
        $case = $this->makeCase($client);

        $this->signIn($admin)->post('/cases/'.$case->id.'/assets', [
            'type' => 'Vehicle',
            'description' => 'Toyota Hilux',
            'valuation' => 50000,
            'status' => 'held',
        ])->assertRedirect();

        $asset = Asset::firstOrFail();

        $this->patch('/assets/'.$asset->id, [
            'status' => 'held',
            'valuation' => 45000,
            'custodian' => 'Falcon yard',
        ])->assertRedirect();

        $this->assertSame('45000.00', $asset->refresh()->valuation);

        $this->post('/auctions', [
            'name' => 'Q1 auction',
            'client_id' => $client->id,
            'status' => 'planned',
            'scheduled_at' => now()->addWeek()->toDateTimeString(),
        ])->assertRedirect();

        $auction = Auction::firstOrFail();

        $this->post('/auctions/'.$auction->id.'/lots', [
            'lot_number' => 'LOT-1',
            'asset_id' => $asset->id,
            'case_id' => $case->id,
            'reserve_price' => 40000,
        ])->assertRedirect();

        $lot = AuctionLot::firstOrFail();

        $this->patch('/auction-lots/'.$lot->id, [
            'status' => 'sold',
            'hammer_price' => 42000,
            'buyer_name' => 'Happy Buyer',
        ])->assertRedirect();

        $lot->refresh();
        $this->assertSame('sold', $lot->status);
        $this->assertNotNull($lot->sold_at);
        $this->assertSame('auctioned', $asset->refresh()->status);
    }

    public function test_case_compliance_and_bulk_updates(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient();
        $case = $this->makeCase($client, 'REF-1');
        $other = $this->makeCase($client, 'REF-2');

        $this->signIn($admin)->post('/cases/'.$case->id.'/compliance', [
            'priority' => 'high',
            'next_action_at' => now()->addWeek()->toDateTimeString(),
            'consent_status' => 'granted',
            'lawful_basis' => 'contract',
            'data_source' => 'CRM',
            'retention_until' => now()->addYear()->toDateString(),
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('high', $case->priority);
        $this->assertSame('granted', $case->consent_status);

        $this->patch('/cases/bulk', [
            'case_ids' => [$case->id, $other->id],
            'status' => 'contacted',
            'stage' => 'soft',
            'assigned_to' => $admin->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('debt_cases', ['id' => $case->id, 'status' => 'contacted', 'stage' => 'soft', 'assigned_to' => $admin->id]);
        $this->assertDatabaseHas('debt_cases', ['id' => $other->id, 'status' => 'contacted', 'stage' => 'soft', 'assigned_to' => $admin->id]);
        $this->assertDatabaseHas('case_events', ['case_id' => $case->id, 'type' => 'status_changed']);
    }

    public function test_settings_webhooks_saved_views_data_requests_and_invoices(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient('Billing Co', ['commission_rate' => 10]);
        $case = $this->makeCase($client);

        Payment::create([
            'client_id' => $client->id,
            'case_id' => $case->id,
            'recorded_by' => $admin->id,
            'amount' => 200,
            'currency' => 'ZMW',
            'paid_at' => now(),
            'method' => 'bank_transfer',
        ]);

        $this->signIn($admin);

        $this->post('/settings/webhooks', [
            'name' => 'Accounting hook',
            'url' => 'https://example.test/hooks',
            'events' => ['payment.recorded'],
            'client_id' => $client->id,
        ])->assertRedirect();

        $webhook = Webhook::firstOrFail();
        $this->assertSame(['payment.recorded'], $webhook->events);
        $this->delete('/settings/webhooks/'.$webhook->id)->assertRedirect();
        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);

        $this->post('/settings/saved-views', [
            'name' => 'New cases',
            'route' => 'cases.index',
            'query' => 'status=new&priority=high',
            'is_shared' => 1,
        ])->assertRedirect();

        $view = SavedView::firstOrFail();
        $this->assertSame(['status' => 'new', 'priority' => 'high'], $view->query);
        $this->assertTrue($view->is_shared);
        $this->delete('/settings/saved-views/'.$view->id)->assertRedirect();
        $this->assertDatabaseMissing('saved_views', ['id' => $view->id]);

        $this->post('/settings/data-requests', [
            'client_id' => $client->id,
            'case_id' => $case->id,
            'type' => 'access',
            'notes' => 'Please provide all records.',
        ])->assertRedirect();

        $request = DataSubjectRequest::firstOrFail();
        $this->assertSame('open', $request->status);

        $this->patch('/settings/data-requests/'.$request->id, [
            'status' => 'completed',
            'notes' => 'Records sent.',
        ])->assertRedirect();

        $request->refresh();
        $this->assertSame('completed', $request->status);
        $this->assertNotNull($request->completed_at);

        $this->post('/settings/invoices', [
            'client_id' => $client->id,
            'period_start' => now()->subMonth()->toDateString(),
            'period_end' => now()->addDay()->toDateString(),
            'commission_rate' => 10,
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('20.00', $invoice->commission_amount);

        $this->patch('/settings/invoices/'.$invoice->id, ['status' => 'issued'])->assertRedirect();
        $this->assertNotNull($invoice->refresh()->issued_at);
        $this->assertSame('issued', $invoice->status);
    }

    public function test_api_tokens_and_rest_endpoints(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient();
        $case = $this->makeCase($client);

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $plain = Str::random(64);
        ApiToken::create([
            'user_id' => $admin->id,
            'name' => 'CLI',
            'token_hash' => hash('sha256', $plain),
            'abilities' => ['cases.read', 'payments.read', 'payments.write'],
        ]);

        $this->withHeaders(['Authorization' => 'Bearer '.$plain])
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'falcon_admin');

        $this->getJson('/api/v1/cases')
            ->assertOk()
            ->assertJsonFragment(['reference' => 'REF-1']);

        $this->getJson('/api/v1/cases/'.$case->id)
            ->assertOk()
            ->assertJsonPath('data.reference', 'REF-1');

        $this->postJson('/api/v1/cases/'.$case->id.'/payments', [
            'amount' => 75,
            'paid_at' => now()->toDateString(),
            'method' => 'cash',
        ])->assertCreated()->assertJsonStructure(['data' => ['id', 'receipt_number']]);

        $this->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonFragment(['amount' => '75.00']);

        $readOnly = Str::random(64);
        ApiToken::create([
            'user_id' => $admin->id,
            'name' => 'Read only',
            'token_hash' => hash('sha256', $readOnly),
            'abilities' => ['cases.read'],
        ]);

        $this->withHeaders(['Authorization' => 'Bearer '.$readOnly])
            ->postJson('/api/v1/cases/'.$case->id.'/payments', [
                'amount' => 10,
                'paid_at' => now()->toDateString(),
                'method' => 'cash',
            ])
            ->assertForbidden();
    }

    public function test_api_tokens_respect_client_tenancy(): void
    {
        $clientA = $this->makeClient('Client A');
        $clientB = $this->makeClient('Client B');
        $this->makeCase($clientA, 'A-1');
        $this->makeCase($clientB, 'B-1');

        $owner = User::factory()->create(['role' => Role::ClientOwner, 'client_id' => $clientA->id]);

        $plain = Str::random(64);
        ApiToken::create([
            'user_id' => $owner->id,
            'name' => 'Client API',
            'token_hash' => hash('sha256', $plain),
            'abilities' => ['cases.read'],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$plain)
            ->getJson('/api/v1/cases')
            ->assertOk();

        $this->assertSame(['A-1'], array_column($response->json('data'), 'reference'));
    }

    public function test_notifications_can_be_read_individually_and_in_bulk(): void
    {
        $admin = $this->admin();

        $first = PortalNotification::send($admin, 'info', 'Welcome', 'First notification.');
        PortalNotification::send($admin, 'info', 'Second', 'Second notification.');

        $this->signIn($admin)->get('/notifications')->assertOk()->assertSee('Welcome');

        $this->post('/notifications/'.$first->id.'/read')->assertRedirect();
        $this->assertNotNull($first->refresh()->read_at);
        $this->assertSame(1, $admin->unreadNotificationCount());

        $this->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $admin->unreadNotificationCount());
    }

    public function test_search_reports_and_exports(): void
    {
        $admin = $this->admin();
        $client = $this->makeClient('Acme Search');
        $case = $this->makeCase($client, 'SR-1', ['debtor_name' => 'Jane Search']);

        Task::create([
            'client_id' => $client->id,
            'case_id' => $case->id,
            'title' => 'Call Jane Search',
            'created_by' => $admin->id,
            'priority' => 'normal',
        ]);

        Payment::create([
            'client_id' => $client->id,
            'case_id' => $case->id,
            'recorded_by' => $admin->id,
            'amount' => 100,
            'currency' => 'ZMW',
            'paid_at' => now(),
            'method' => 'cash',
        ]);

        $this->signIn($admin);

        $this->get('/search?q=Jane')->assertOk()->assertSee('SR-1');
        $this->get('/reports')->assertOk()->assertSee('Acme Search');
        $this->get('/reports/clients/'.$client->id)->assertOk()->assertSee('SR-1');
        $this->get('/reports/export/cases')->assertOk();
        $this->get('/reports/export/payments')->assertOk();
    }

    public function test_admin_can_impersonate_and_return(): void
    {
        $admin = $this->admin();
        $staff = User::factory()->create(['role' => Role::FalconStaff]);

        $this->signIn($admin)->post('/users/'.$staff->id.'/impersonate')->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($staff);
        $this->assertSame($admin->id, session('impersonator_id'));

        $this->post('/impersonation/stop')->assertRedirect(route('users.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_password_reset_request_and_completion(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-secret-123', $user->refresh()->password));
    }

    public function test_client_users_cannot_access_staff_modules(): void
    {
        $client = $this->makeClient();
        $case = $this->makeCase($client);
        $owner = User::factory()->create(['role' => Role::ClientOwner, 'client_id' => $client->id]);

        $this->signIn($owner);

        $this->post('/cases/'.$case->id.'/payments', [
            'amount' => 10,
            'paid_at' => now()->toDateString(),
            'method' => 'cash',
        ])->assertForbidden();

        $this->get('/tasks')->assertForbidden();
        $this->get('/assets')->assertForbidden();
        $this->get('/auctions')->assertForbidden();
        $this->get('/notifications')->assertOk();
        $this->get('/settings')->assertOk();
        $this->get('/search?q=Jane')->assertOk();
    }
}
