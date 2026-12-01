<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Owners Table
        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('share_percentage', 5, 2)->default(0); // e.g., 25.50%
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Owner Transactions Table (Taken & Given History)
        Schema::create('owner_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['capital_in', 'drawing', 'profit_distribution']);
            // capital_in = Amount Given TO business
            // drawing = Amount Taken FROM business
            // profit_distribution = Profit Share Paid
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->string('reference_no')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_transactions');
        Schema::dropIfExists('owners');
    }
};
