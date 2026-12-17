<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('password');
            $table->boolean('must_change_password')->default(false)->after('is_super_admin');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 20)->default('active')->index();
            $table->string('logo_path')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('ntn', 30)->nullable();
            $table->string('strn', 30)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->char('currency', 3)->default('PKR');
            $table->string('primary_color', 7)->default('#696cff');
            $table->string('accent_color', 7)->nullable();
            $table->string('default_invoice_template', 30)->default('classic');
            $table->string('invoice_prefix', 20)->default('INV');
            $table->boolean('invoice_number_includes_year')->default(true);
            $table->text('invoice_terms')->nullable();
            $table->string('invoice_footer', 500)->nullable();
            $table->boolean('allow_walk_in')->default(false);
            // Tax authorisation. A registration number alone does not enable charging tax.
            $table->boolean('federal_sales_tax_enabled')->default(false);
            $table->boolean('provincial_sales_tax_enabled')->default(false);
            $table->string('provincial_tax_authority', 20)->nullable();
            $table->string('provincial_tax_number', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('owner');
            $table->timestamps();
            $table->unique(['company_id', 'user_id']);
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('tax_type', 30);
            $table->string('jurisdiction', 50);
            $table->decimal('rate', 6, 3);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'effective_from']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('normalized_name');
            $table->string('sku', 100)->nullable();
            $table->string('description', 1000)->nullable();
            $table->string('unit', 30)->default('pcs');
            $table->decimal('default_selling_price', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'normalized_name']);
            $table->index(['company_id', 'sku']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('billing_address', 500)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('ntn', 30)->nullable();
            $table->string('strn', 30)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
            $table->index(['company_id', 'name']);
            $table->index(['company_id', 'phone']);
        });
    }

    public function down(): void
    {
        foreach (['customers', 'products', 'tax_rates', 'company_user', 'companies'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_super_admin', 'must_change_password']));
    }
};
