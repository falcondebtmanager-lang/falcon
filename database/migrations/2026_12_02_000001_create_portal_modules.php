<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->json('permissions')->nullable();
            $t->string('team')->nullable();
            $t->unsignedInteger('failed_login_attempts')->default(0);
            $t->timestamp('locked_until')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->timestamp('password_changed_at')->nullable();
        });

        Schema::table('clients', function (Blueprint $t) {
            $t->decimal('commission_rate', 5, 2)->default(0);
            $t->string('billing_email')->nullable();
            $t->text('billing_address')->nullable();
            $t->unsignedSmallInteger('retention_months')->default(84);
        });

        Schema::table('debt_cases', function (Blueprint $t) {
            $t->string('priority')->default('normal');
            $t->timestamp('next_action_at')->nullable();
            $t->timestamp('last_contacted_at')->nullable();
            $t->string('consent_status')->nullable();
            $t->string('lawful_basis')->nullable();
            $t->date('retention_until')->nullable();
            $t->string('data_source')->nullable();
            $t->string('team')->nullable();
            $t->timestamp('closed_at')->nullable();
        });

        Schema::table('upload_batches', function (Blueprint $t) {
            $t->timestamp('reversed_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('amount', 14, 2);
            $t->string('currency', 3)->default('ZMW');
            $t->timestamp('paid_at');
            $t->string('method')->default('bank_transfer');
            $t->string('reference')->nullable();
            $t->string('receipt_number')->nullable()->unique();
            $t->decimal('allocation_principal', 14, 2)->default(0);
            $t->decimal('allocation_interest', 14, 2)->default(0);
            $t->decimal('allocation_costs', 14, 2)->default(0);
            $t->text('notes')->nullable();
            $t->string('status')->default('confirmed')->index();
            $t->timestamp('remitted_at')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->foreignUuid('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['client_id', 'paid_at']);
            $t->index('case_id');
        });

        Schema::create('payment_plans', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('total_amount', 14, 2);
            $t->decimal('installment_amount', 14, 2);
            $t->string('frequency')->default('monthly');
            $t->date('start_date');
            $t->string('status')->default('active')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_plan_installments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('payment_plan_id')->constrained('payment_plans')->cascadeOnDelete();
            $t->date('due_date');
            $t->decimal('amount', 14, 2);
            $t->decimal('paid_amount', 14, 2)->default(0);
            $t->string('status')->default('pending')->index();
            $t->timestamp('paid_at')->nullable();
            $t->foreignUuid('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority')->default('normal');
            $t->timestamp('due_at')->nullable();
            $t->string('status')->default('open')->index();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['assigned_to', 'status']);
            $t->index('due_at');
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('original_filename');
            $t->string('stored_path');
            $t->string('mime_type');
            $t->unsignedBigInteger('size_bytes')->default(0);
            $t->string('category')->default('general');
            $t->string('visibility')->default('internal');
            $t->timestamps();
            $t->index(['client_id', 'case_id']);
        });

        Schema::create('communications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('channel')->default('note');
            $t->string('direction')->default('outbound');
            $t->string('contact')->nullable();
            $t->string('subject')->nullable();
            $t->text('body')->nullable();
            $t->string('status')->default('logged');
            $t->timestamp('sent_at')->nullable();
            $t->string('provider_message_id')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
            $t->index(['client_id', 'created_at']);
        });

        Schema::create('communication_templates', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name');
            $t->string('channel')->default('email');
            $t->string('subject')->nullable();
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('legal_matters', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type')->default('court');
            $t->string('court')->nullable();
            $t->string('case_number')->nullable();
            $t->string('writ_number')->nullable();
            $t->date('hearing_date')->nullable();
            $t->string('next_step')->nullable();
            $t->string('status')->default('open')->index();
            $t->string('outcome')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('field_visits', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->constrained('debt_cases')->cascadeOnDelete();
            $t->foreignUuid('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('scheduled_at');
            $t->timestamp('checked_in_at')->nullable();
            $t->timestamp('checked_out_at')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('outcome')->nullable();
            $t->text('notes')->nullable();
            $t->string('status')->default('scheduled')->index();
            $t->timestamps();
        });

        Schema::create('assets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->nullOnDelete();
            $t->string('type');
            $t->text('description');
            $t->decimal('valuation', 14, 2)->default(0);
            $t->date('valuation_date')->nullable();
            $t->string('custodian')->nullable();
            $t->string('location')->nullable();
            $t->string('status')->default('held')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('auctions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->string('name');
            $t->timestamp('scheduled_at')->nullable();
            $t->string('location')->nullable();
            $t->string('status')->default('planned')->index();
            $t->text('notes')->nullable();
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('auction_lots', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('auction_id')->constrained('auctions')->cascadeOnDelete();
            $t->foreignUuid('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->nullOnDelete();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->string('lot_number');
            $t->decimal('reserve_price', 14, 2)->default(0);
            $t->decimal('hammer_price', 14, 2)->nullable();
            $t->string('status')->default('open')->index();
            $t->string('buyer_name')->nullable();
            $t->timestamp('sold_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('portal_notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->string('type')->default('info');
            $t->string('title');
            $t->text('body')->nullable();
            $t->json('data')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('api_tokens', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('name');
            $t->string('token_hash', 64)->unique();
            $t->json('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $t->string('name');
            $t->string('url');
            $t->json('events')->nullable();
            $t->string('secret', 64);
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_fired_at')->nullable();
            $t->timestamps();
        });

        Schema::create('saved_views', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('name');
            $t->string('route');
            $t->json('query')->nullable();
            $t->boolean('is_shared')->default(false);
            $t->timestamps();
        });

        Schema::create('data_subject_requests', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('case_id')->nullable()->constrained('debt_cases')->nullOnDelete();
            $t->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type')->default('access');
            $t->string('status')->default('open')->index();
            $t->timestamp('requested_at');
            $t->timestamp('completed_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->date('period_start');
            $t->date('period_end');
            $t->decimal('commission_rate', 5, 2);
            $t->decimal('commission_amount', 14, 2);
            $t->string('status')->default('draft')->index();
            $t->timestamp('issued_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->text('notes')->nullable();
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'invoices', 'data_subject_requests', 'saved_views', 'webhooks', 'api_tokens',
            'portal_notifications', 'auction_lots', 'auctions', 'assets', 'field_visits',
            'legal_matters', 'communication_templates', 'communications', 'documents',
            'tasks', 'payment_plan_installments', 'payment_plans', 'payments',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('upload_batches', fn (Blueprint $t) => $t->dropColumn('reversed_at'));

        Schema::table('debt_cases', function (Blueprint $t) {
            $t->dropColumn(['priority', 'next_action_at', 'last_contacted_at', 'consent_status', 'lawful_basis', 'retention_until', 'data_source', 'team', 'closed_at']);
        });

        Schema::table('clients', function (Blueprint $t) {
            $t->dropColumn(['commission_rate', 'billing_email', 'billing_address', 'retention_months']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['permissions', 'team', 'failed_login_attempts', 'locked_until', 'last_login_ip', 'password_changed_at']);
        });
    }
};
