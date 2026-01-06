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
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('participant_number')->unique();
            
            // Personal Information
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender');
            $table->date('dob');
            $table->string('occupation')->nullable();
            $table->string('identification'); // NIK/KTP
            $table->string('mobile');
            $table->string('email')->nullable();
            $table->text('address');
            $table->string('city');
            $table->string('province');
            $table->string('zipcode')->nullable();
            
            // KYC Status
            $table->enum('kyc_status', ['pending', 'verified', 'failed', 'expired'])->default('pending');
            $table->timestamp('kyc_verified_at')->nullable();
            $table->string('kyc_provider')->nullable(); // 'fazpass' or 'vida'
            
            // Credit Score
            $table->enum('credit_score_status', ['pending', 'completed', 'failed'])->default('pending');
            $table->integer('credit_score')->nullable(); // 0-1000
            $table->string('credit_rating')->nullable(); // 'A', 'B', 'C', 'D', 'E'
            $table->timestamp('credit_score_updated_at')->nullable();
            
            // Relationship to Borrower (optional)
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('set null');
            
            // Multi-tenancy
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['organization_id', 'kyc_status']);
            $table->index(['organization_id', 'credit_score_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
