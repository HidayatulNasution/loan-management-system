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
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('participant_id');
            $table->string('provider'); // 'fazpass' or 'vida'
            $table->string('verification_id')->unique(); // Provider's verification ID
            $table->enum('status', ['pending', 'success', 'failed']);
            $table->json('request_data')->nullable(); // Sent data
            $table->json('response_data')->nullable(); // Provider response
            $table->text('failure_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->foreign('participant_id')->references('id')->on('participants')->onDelete('cascade');
            $table->index(['participant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kyc_verifications');
    }
};
