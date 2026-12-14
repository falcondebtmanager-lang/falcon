<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrower_categories') && ! Schema::hasTable('beneficiary_categories')) {
            Schema::rename('borrower_categories', 'beneficiary_categories');
        }

        if (Schema::hasTable('debt_cases') && Schema::hasColumn('debt_cases', 'borrower_category_id') && ! Schema::hasColumn('debt_cases', 'beneficiary_category_id')) {
            DB::statement('ALTER TABLE debt_cases RENAME COLUMN borrower_category_id TO beneficiary_category_id');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('debt_cases') && Schema::hasColumn('debt_cases', 'beneficiary_category_id') && ! Schema::hasColumn('debt_cases', 'borrower_category_id')) {
            DB::statement('ALTER TABLE debt_cases RENAME COLUMN beneficiary_category_id TO borrower_category_id');
        }

        if (Schema::hasTable('beneficiary_categories') && ! Schema::hasTable('borrower_categories')) {
            Schema::rename('beneficiary_categories', 'borrower_categories');
        }
    }
};