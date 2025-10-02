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
        // This table stores all attendance records.
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            
            // User who marked the attendance (can be null if automated)
            $table->foreignId('marked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Optional link to the specific QR code that was used
            $table->foreignId('qr_code_id')->nullable()->constrained()->nullOnDelete();

            $table->date('date');
            $table->enum('status', ['present', 'absent', 'late', 'excused'])->default('absent');
            $table->enum('method', ['manual', 'qr_code'])->comment('How the attendance was marked');
            $table->text('remarks')->nullable()->comment('Notes from the teacher');
            
            $table->timestamps();
            $table->softDeletes();
            
            // A student can only have one attendance record per day.
            $table->unique(['student_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
