<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->index();
            $table->string('otp_code'); // huhifadhiwa hashed, sio plain text
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0); // kuzuia brute-force
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_otps');
    }
};
