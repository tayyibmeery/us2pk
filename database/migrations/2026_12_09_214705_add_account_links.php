<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The REAL account the company used to buy the item / where COD will be deposited
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('payment_account_id')
                ->nullable()
                ->after('payment_method_id')
                ->constrained('accounts')
                ->nullOnDelete();
        });

        // Per-payment override — "this COD was deposited into Meezan, not Bank Account"
        Schema::table('shipment_payments', function (Blueprint $table) {
            $table->foreignId('account_id')
                ->nullable()
                ->after('payment_method')
                ->constrained('accounts')
                ->nullOnDelete();
        });

        // Which real account received owner capital / paid out owner drawings
        Schema::table('owner_transactions', function (Blueprint $table) {
            $table->foreignId('account_id')
                ->nullable()
                ->after('amount')
                ->constrained('accounts')
                ->nullOnDelete();
        });

        // Audit trail of consolidation payments (customs, other charges)
        Schema::create('consolidation_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consolidation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->enum('category', ['customs_duty', 'other_charges']);
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['consolidation_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consolidation_payments');
        Schema::table('owner_transactions', fn($t) => $t->dropConstrainedForeignId('account_id'));
        Schema::table('shipment_payments',  fn($t) => $t->dropConstrainedForeignId('account_id'));
        Schema::table('shipments',          fn($t) => $t->dropConstrainedForeignId('payment_account_id'));
    }
};
