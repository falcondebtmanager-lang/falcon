<?php

namespace Database\Seeders;

use App\Enums\CaseStage;
use App\Enums\CaseStatus;
use App\Models\BorrowerCategory;
use App\Models\Client;
use App\Models\DebtCase;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\PaymentPlanInstallment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoBorrowerSeeder extends Seeder
{
    /**
     * Seed a realistic borrower portfolio for local demos. Safe to run more
     * than once: clients that already have borrowers are skipped.
     */
    public function run(): void
    {
        if (! app()->environment('local') && ! filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $categories = BorrowerCategory::query()
            ->whereNull('client_id')
            ->pluck('id', 'slug');

        foreach (Client::query()->orderBy('name')->get() as $client) {
            if ($client->debtCases()->withTrashed()->exists()) {
                continue;
            }

            $this->seedClient($client, $categories->all());
        }
    }

    /** @param array<string, string> $categories */
    private function seedClient(Client $client, array $categories): void
    {
        $ownerId = $client->users()->where('role', 'client_owner')->value('id');
        $borrowers = [
            ['Chanda Mwale', 'civil-servant', 18500, -15, CaseStatus::Contacted, CaseStage::Soft, '0977 100 101', 'chanda.mwale@example.test'],
            ['Grace Banda', 'student-loan', 9200, -75, CaseStatus::LegalAction, CaseStage::Legal, '0966 200 202', 'grace.banda@example.test'],
            ['Mwila Enterprises Ltd', 'business-loan', 64000, -40, CaseStatus::PartialPayment, CaseStage::Soft, '0955 300 303', 'accounts@mwila.example.test'],
            ['Joseph Phiri', 'personal-loan', 12500, 10, CaseStatus::New, CaseStage::Soft, '0977 400 404', 'joseph.phiri@example.test'],
            ['Naomi Tembo', 'salary-loan', 7800, -5, CaseStatus::PromiseToPay, CaseStage::Soft, '0966 500 505', 'naomi.tembo@example.test'],
            ['Kabwe Agro Co-op', 'agricultural-loan', 45000, -120, CaseStatus::Contacted, CaseStage::Hard, '0955 600 606', 'info@kabweagro.example.test'],
            ['Linda Zulu', 'microfinance', 3600, -3, CaseStatus::Paid, CaseStage::Closed, '0977 700 707', 'linda.zulu@example.test'],
            ['Greenfield Mortgages', 'mortgage', 150000, -200, CaseStatus::Enforcement, CaseStage::Legal, '0966 800 808', 'legal@greenfield.example.test'],
            ['Ministry of Works', 'government', 90000, -30, CaseStatus::Assigned, CaseStage::Soft, '0211 900 909', 'payments@works.example.test'],
            ['Peter Nkosi', 'other', 5400, null, CaseStatus::New, CaseStage::Soft, null, null],
        ];

        $payments = [
            2 => ['amount' => 15000, 'method' => 'bank_transfer'],
            6 => ['amount' => 3600, 'method' => 'mobile_money'],
            1 => ['amount' => 2000, 'method' => 'cash'],
        ];

        foreach ($borrowers as $index => [$name, $categorySlug, $amount, $dueInDays, $status, $stage, $phone, $email]) {
            $case = DebtCase::create([
                'client_id' => $client->id,
                'reference' => 'BRW-DEMO-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'debtor_name' => $name,
                'borrower_category_id' => $categories[$categorySlug] ?? null,
                'debtor_phone' => $phone,
                'debtor_email' => $email,
                'debtor_national_id' => 'NRC-'.strtoupper(Str::random(8)),
                'debtor_address' => 'Plot '.($index + 12).', Lusaka, Zambia',
                'amount_owed' => $amount,
                'currency' => 'ZMW',
                'due_date' => $dueInDays === null ? null : now()->addDays($dueInDays)->toDateString(),
                'date_of_default' => $dueInDays !== null && $dueInDays < 0 ? now()->addDays($dueInDays)->toDateString() : null,
                'notes' => 'Demo portfolio record seeded for local testing.',
                'status' => $status->value,
                'stage' => $stage->value,
                'priority' => in_array($status, [CaseStatus::LegalAction, CaseStatus::Enforcement], true) ? 'high' : 'normal',
                'last_contacted_at' => $status !== CaseStatus::New ? now()->subDays(3 + $index) : null,
                'next_action_at' => $status !== CaseStatus::Paid && $status !== CaseStatus::ClosedWithdrawn ? now()->addDays(2 + $index) : null,
            ]);

            $case->events()->create([
                'type' => 'borrower_added',
                'description' => 'Borrower was added to the portfolio.',
                'is_internal' => false,
                'created_by' => $ownerId,
            ]);

            if (isset($payments[$index])) {
                $payment = Payment::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'recorded_by' => $ownerId,
                    'amount' => $payments[$index]['amount'],
                    'currency' => 'ZMW',
                    'paid_at' => now()->subDays(10 - $index),
                    'method' => $payments[$index]['method'],
                    'receipt_number' => 'RCPT-DEMO-'.strtoupper(Str::random(6)),
                    'status' => 'confirmed',
                ]);

                $case->events()->create([
                    'type' => 'payment',
                    'description' => 'Payment of ZMW '.number_format((float) $payment->amount, 2).' recorded ('.$payment->receipt_number.').',
                    'is_internal' => false,
                    'created_by' => $ownerId,
                ]);
            }

            if ($index === 4) {
                $plan = PaymentPlan::create([
                    'client_id' => $client->id,
                    'case_id' => $case->id,
                    'created_by' => $ownerId,
                    'total_amount' => 7800,
                    'installment_amount' => 1300,
                    'frequency' => 'monthly',
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'status' => 'active',
                    'notes' => 'Agreed over the phone.',
                ]);

                for ($i = 0; $i < 6; $i++) {
                    PaymentPlanInstallment::create([
                        'payment_plan_id' => $plan->id,
                        'due_date' => now()->startOfMonth()->addMonths($i)->toDateString(),
                        'amount' => 1300,
                        'status' => 'pending',
                    ]);
                }
            }
        }
    }
}
