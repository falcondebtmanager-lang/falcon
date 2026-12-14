<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename legacy borrower_* schema to beneficiary_* (idempotent for prod DBs).
        if (Schema::hasTable('borrower_categories') && ! Schema::hasTable('beneficiary_categories')) {
            DB::statement('ALTER TABLE borrower_categories RENAME TO beneficiary_categories');
        }

        if (Schema::hasTable('debt_cases') && Schema::hasColumn('debt_cases', 'borrower_category_id') && ! Schema::hasColumn('debt_cases', 'beneficiary_category_id')) {
            DB::statement('ALTER TABLE debt_cases RENAME COLUMN borrower_category_id TO beneficiary_category_id');
        }

        // Refresh the Postgres sequence/index names are left as-is (harmless); FK name is unchanged but functional.
    }

    public function down(): void
    {
        if (Schema::hasTable('debt_cases') && Schema::hasColumn('debt_cases', 'beneficiary_category_id') && ! Schema::hasColumn('debt_cases', 'borrower_category_id')) {
            DB::statement('ALTER TABLE debt_cases RENAME COLUMN beneficiary_category_id TO borrower_category_id');
        }

        if (Schema::hasTable('beneficiary_categories') && ! Schema::hasTable('borrower_categories')) {
            DB::statement('ALTER TABLE beneficiary_categories RENAME TO borrower_categories');
        }
    }
};