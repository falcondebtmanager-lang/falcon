<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('email')->index();
            $t->string('role');
            $t->string('token_hash', 64)->unique(); // sha256 of the emailed token; raw token never stored
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->foreignUuid('invited_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('import_mappings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $t->string('name');
            $t->json('mapping'); // source column => standard field
            $t->foreignUuid('created_by')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_mappings');
        Schema::dropIfExists('invitations');
    }
};
