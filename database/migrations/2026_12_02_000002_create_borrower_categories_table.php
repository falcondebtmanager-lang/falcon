<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beneficiary_categories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->string('color')->default('slate');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();

            $t->unique(['client_id', 'slug']);
            $t->index('name');
            $t->index('is_active');
        });

        Schema::table('debt_cases', function (Blueprint $t) {
            $t->foreignUuid('beneficiary_category_id')
                ->nullable()
                ->after('debtor_name')
                ->constrained('beneficiary_categories')
                ->nullOnDelete();
            $t->softDeletes();
        });

        $now = now();
        $defaults = [
            ['Civil Servant', 'civil-servant', 'sky', 'Government and public-sector employees.'],
            ['Student Loan', 'student-loan', 'violet', 'Higher-education and student financing.'],
            ['Business Loan', 'business-loan', 'emerald', 'SMEs and trading businesses.'],
            ['Personal Loan', 'personal-loan', 'amber', 'Individual consumer lending.'],
            ['Salary Loan', 'salary-loan', 'teal', 'Payroll-deducted salary advances.'],
            ['Mortgage', 'mortgage', 'rose', 'Secured property lending.'],
            ['Microfinance', 'microfinance', 'orange', 'Group and micro-lending portfolios.'],
            ['Agricultural Loan', 'agricultural-loan', 'lime', 'Farming and agri-business lending.'],
            ['Government', 'government', 'indigo', 'Public-sector and municipal debt.'],
            ['Other', 'other', 'slate', 'Anything that does not fit another category.'],
        ];

        DB::table('beneficiary_categories')->insert(array_map(fn (array $category, int $index) => [
            'id' => (string) Str::uuid(),
            'client_id' => null,
            'name' => $category[0],
            'slug' => $category[1],
            'color' => $category[2],
            'description' => $category[3],
            'is_active' => true,
            'sort_order' => $index + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults, array_keys($defaults)));
    }

    public function down(): void
    {
        Schema::table('debt_cases', function (Blueprint $t) {
            $t->dropConstrainedForeignId('beneficiary_category_id');
            $t->dropSoftDeletes();
        });

        Schema::dropIfExists('beneficiary_categories');
    }
};
