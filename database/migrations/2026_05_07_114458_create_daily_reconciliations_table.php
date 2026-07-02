<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained();
            // $table->foreignId('assistant_id')->nullable()->constrained('assistants');

            $table->foreignId('recorded_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');

            $table->decimal('opening_cash_balance', 15, 2)->nullable();

            $table->decimal('opening_float_balance', 15, 2)->nullable();

            $table->decimal('closing_cash_balance', 15, 2)->nullable();

            $table->decimal('closing_float_balance', 15, 2)->nullable();

            $table->decimal('total_opening_balance', 15, 2)->nullable();

            $table->decimal('total_expenses', 15, 2)->default(0);

            $table->decimal('total_closing_balance', 15, 2)->nullable();

            $table->decimal('discrepancy', 15, 2)->nullable();
            $table->text('discrepancy_reason')->nullable();
            $table->enum('type_status', ['open', 'close'])->default('close');

            $table->enum('reconciliation_status', [
                'pending',
                'approved',
                'rejected'
            ])->default('pending');

            $table->date('reconciliation_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_reconciliations');
    }
};
