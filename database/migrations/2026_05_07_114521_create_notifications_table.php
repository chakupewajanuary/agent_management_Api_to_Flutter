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
        Schema::create('notifications', function (Blueprint $table) {

            $table->id();

            // Notification owner
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Notification heading
            $table->string('title');

            // Full notification message
            $table->text('message');

            // Notification category
            $table->enum('notification_type', [
                'transaction',
                'expense',
                'reconciliation',
                'float',
                'assistant',
                'security',
                'system'
            ]);

            // Importance
            $table->enum('priority', [
                'low',
                'medium',
                'high'
            ])->default('low');

            // Which page should open
            $table->string('action')->nullable();

            // Related record id
            $table->unsignedBigInteger('reference_id')->nullable();

            // Read status
            $table->boolean('is_read')->default(false);

            // Soft remove notification
            $table->boolean('is_deleted')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};