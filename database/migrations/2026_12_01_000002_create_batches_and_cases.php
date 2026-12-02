<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_batches', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('uploaded_by')->constrained('users');
            $t->string('original_filename');
            $t->string('stored_path');
            $t->string('mime_type');
            $t->unsignedBigInteger('size_bytes');
            $t->string('sha256', 64)->index();
            $t->string('status')->default('uploaded')->index();
            $t->unsignedInteger('total_rows')->default(0);
            $t->unsignedInteger('accepted_rows')->default(0);
            $t->unsignedInteger('rejected_rows')->default(0);
            $t->unsignedInteger('duplicate_rows')->default(0);
            $t->text('error_summary')->nullable();
            $t->foreignUuid('mapping_id')->nullable()->constrained('import_mappings')->nullOnDelete();
            $t->unsignedSmallInteger('header_row')->default(1);
            $t->timestamp('confirmed_at')->nullable();
            $t->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['client_id', 'status']);
        });

        Schema::create('batch_staging_rows', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('batch_id')->constrained('upload_batches')->cascadeOnDelete();
            $t->unsignedInteger('row_number');
            $t->json('raw_data');
            $t->json('mapped_data')->nullable();
            $t->json('validation_errors')->nullable();
            $t->boolean('is_duplicate')->default(false);
            $t->boolean('is_excluded')->default(false);
            $t->timestamps();
            $t->unique(['batch_id', 'row_number']);
        });

        Schema::create('debt_cases', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->foreignUuid('batch_id')->nullable()->constrained('upload_batches')->nullOnDelete();
            $t->string('reference');
            $t->string('debtor_name');
            $t->text('debtor_phone')->nullable();      // encrypted cast
            $t->text('debtor_alt_phone')->nullable();  // encrypted cast
            $t->string('debtor_email')->nullable();
            $t->text('debtor_address')->nullable();
            $t->text('debtor_national_id')->nullable(); // encrypted cast
            $t->decimal('amount_owed', 14, 2);
            $t->string('currency', 3)->default('ZMW');
            $t->date('due_date')->nullable();
            $t->date('date_of_default')->nullable();
            $t->text('notes')->nullable();
            $t->string('stage')->default('soft')->index();
            $t->string('status')->default('new')->index();
            $t->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['client_id', 'reference']); // also makes imports idempotent
            $t->index(['client_id', 'status']);
            $t->index('assigned_to');
        });

        Schema::create('case_events', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('case_id')->constrained('debt_cases')->cascadeOnDelete();
            $t->string('type')->index();
            $t->text('description')->nullable();
            $t->boolean('is_internal')->default(false); // hidden from client portal
            $t->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('metadata')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_events');
        Schema::dropIfExists('debt_cases');
        Schema::dropIfExists('batch_staging_rows');
        Schema::dropIfExists('upload_batches');
    }
};
