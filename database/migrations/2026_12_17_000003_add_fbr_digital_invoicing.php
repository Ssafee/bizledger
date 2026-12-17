<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LINE_FIELDS = ['hs_code' => 12, 'fbr_uom' => 100, 'fbr_sale_type' => 100, 'fbr_sro_schedule' => 100, 'fbr_sro_item' => 50];

    public function up(): void
    {
        // Switched on or off by the Super Admin.
        Schema::table('companies', fn (Blueprint $t) => $t->boolean('fbr_allowed')->default(false)->after('status'));

        Schema::create('fbr_connections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->unique()->constrained()->restrictOnDelete();
            $t->boolean('is_enabled')->default(false);
            $t->string('environment', 20)->default('sandbox');
            $t->string('seller_registration', 13)->nullable();
            $t->text('sandbox_token')->nullable(); // encrypted
            $t->text('production_token')->nullable(); // encrypted
            $t->boolean('auto_submit')->default(true);
            $t->timestamp('tested_at')->nullable();
            $t->string('test_result', 500)->nullable();
            $t->timestamps();
        });

        Schema::table('customers', function (Blueprint $t) {
            $t->string('cnic', 20)->nullable()->after('strn');
            $t->string('fbr_registration_type', 20)->nullable()->after('cnic');
        });

        foreach (['products', 'invoice_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                foreach (self::LINE_FIELDS as $name => $length) {
                    $t->string($name, $length)->nullable();
                }
            });
        }

        Schema::table('invoice_items', function (Blueprint $t) {
            $t->decimal('further_tax_rate', 6, 3)->default(0)->after('tax_amount');
            $t->decimal('further_tax_amount', 15, 2)->default(0)->after('further_tax_rate');
        });

        Schema::table('invoices', function (Blueprint $t) {
            // Production only. Sandbox tests are kept in fbr_submissions.
            $t->string('fbr_status', 20)->nullable();
            $t->string('fbr_invoice_number', 50)->nullable();
            $t->timestamp('fbr_attempted_at')->nullable();
            $t->timestamp('fbr_submitted_at')->nullable();
            $t->text('fbr_error')->nullable();
            $t->unique(['company_id', 'fbr_invoice_number']);
        });

        Schema::create('fbr_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('environment', 20);
            $t->string('action', 20);
            $t->string('scenario', 10)->nullable();
            $t->string('outcome', 20);
            $t->unsignedSmallInteger('http_status')->nullable();
            $t->string('fbr_invoice_number', 50)->nullable();
            $t->text('error')->nullable();
            $t->json('request');
            $t->mediumText('response')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'environment', 'scenario']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fbr_submissions');
        Schema::table('invoices', function (Blueprint $t) {
            // The company_id foreign key can use this index, so another must remain (there are several).
            $t->dropUnique(['company_id', 'fbr_invoice_number']);
            $t->dropColumn(['fbr_status', 'fbr_invoice_number', 'fbr_attempted_at', 'fbr_submitted_at', 'fbr_error']);
        });
        Schema::table('invoice_items', fn (Blueprint $t) => $t->dropColumn(['further_tax_rate', 'further_tax_amount']));
        foreach (['products', 'invoice_items'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_keys(self::LINE_FIELDS)));
        }
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['cnic', 'fbr_registration_type']));
        Schema::dropIfExists('fbr_connections');
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('fbr_allowed'));
    }
};
