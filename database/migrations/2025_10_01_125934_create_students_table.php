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
        // This table holds all student information.
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            
            // Link to the user account for student login
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');

            // Link to the class this student belongs to
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            
            $table->string('student_id_number')->unique()->comment('Unique school-assigned ID');
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->string('phone')->nullable();
            $table->date('dob')->nullable()->comment('Date of Birth');
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->text('address')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
