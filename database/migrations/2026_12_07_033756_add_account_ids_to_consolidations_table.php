<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consolidations', function (Blueprint $table) {
            // Nullable = falls back to Bank Account in VoucherService
            $table->foreignId('customs_duty_account_id')
                ->nullable()
                ->after('customs_duty')
                ->constrained('accounts')
                ->nullOnDelete();

            $table->foreignId('other_charges_account_id')
                ->nullable()
                ->after('caa_charges')
                ->constrained('accounts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consolidations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customs_duty_account_id');
            $table->dropConstrainedForeignId('other_charges_account_id');
        });
    }
};
