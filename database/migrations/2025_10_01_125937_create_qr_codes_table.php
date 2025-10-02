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
        // This table logs every QR code generated for security and tracking.
        Schema::create('qr_codes', function (Blueprint $table) {
            $table->id();

            // User who generated the QR code (Admin, Teacher, etc.)
            $table->foreignId('generated_by_user_id')->constrained('users')->cascadeOnDelete();
            
            $table->string('payload')->unique()->comment('The unique data embedded in the QR code');
            $table->timestamp('expires_at')->comment('Makes the QR code valid only for a limited time');
            $table->unsignedInteger('uses_remaining')->default(1);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_codes');
    }
};
