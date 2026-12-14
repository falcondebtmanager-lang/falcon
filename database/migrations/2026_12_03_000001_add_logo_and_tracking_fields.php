<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $t) {
            $t->string('logo_path')->nullable()->after('name');
            $t->string('website')->nullable()->after('contact_phone');
        });

        Schema::table('debt_cases', function (Blueprint $t) {
            $t->unsignedSmallInteger('graduation_year')->nullable()->after('beneficiary_category_id');
            $t->string('institution')->nullable()->after('graduation_year');
            $t->string('tracking_status')->default('pending')->index()->after('status');
            $t->timestamp('tracked_at')->nullable()->after('tracking_status');
            $t->foreignUuid('tracked_by')->nullable()->after('tracked_at')->constrained('users')->nullOnDelete();
            $t->text('tracking_notes')->nullable()->after('tracked_by');
        });
    }

    public function down(): void
    {
        Schema::table('debt_cases', function (Blueprint $t) {
            $t->dropConstrainedForeignId('tracked_by');
            $t->dropColumn([
                'graduation_year',
                'institution',
                'tracking_status',
                'tracked_at',
                'tracking_notes',
            ]);
        });

        Schema::table('clients', function (Blueprint $t) {
            $t->dropColumn(['logo_path', 'website']);
        });
    }
};
