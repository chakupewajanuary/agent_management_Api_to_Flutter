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
        Schema::create('float_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('network_account_id')
                ->constrained('agent_network_accounts')
                ->onDelete('cascade');

            $table->decimal('previous_balance', 15, 2)->nullable();
            $table->decimal('new_balance', 15, 2)->nullable();
            $table->decimal('change_amount', 15, 2)->nullable();

            $table->enum('change_type', [
                'transaction',
                'transaction_reverse',
                'transaction_failed',
                'manual_adjustment',
                'reconciliation'
            ]);

            $table->foreignId('related_transaction_id')
                ->nullable()
                ->constrained('transactions');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('float_logs');
    }
};
