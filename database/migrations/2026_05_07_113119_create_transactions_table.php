<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_reference')->unique()->nullable();
            // $table->string('external_reference')->nullable();

            $table->enum('transaction_type', [
                'cash_in','cash_out','transfer','bill_payment','airtime'
            ]);

            $table->decimal('amount', 15, 2);

            $table->decimal('commission', 15, 2)->default(0);
            $table->decimal('vat', 15, 2)->default(0);

            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            // $table->string('recipient_phone')->nullable();

            $table->foreignId('network_account_id')->constrained('agent_network_accounts')->onDelete('cascade');

            $table->foreignId('performed_by')->constrained('users');
            // $table->foreignId('approved_by')->nullable()->constrained('users');

            $table->enum('transaction_status', [
                'success','failed','reversed'
            ])->default('success');

            // $table->text('network_response')->nullable();
            $table->text('failure_reason')->nullable();

            $table->timestamp('transaction_time')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
