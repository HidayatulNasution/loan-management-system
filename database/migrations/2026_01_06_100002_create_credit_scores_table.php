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
        Schema::create('credit_scores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('participant_id');
            $table->string('request_id')->unique(); // BPSData request ID
            $table->integer('score')->nullable(); // 0-1000
            $table->string('rating')->nullable(); // 'A', 'B', 'C', 'D', 'E'
            $table->json('score_breakdown')->nullable(); // Detailed factors
            $table->json('request_data')->nullable();
            $table->json('response_data')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed']);
            $table->text('failure_reason')->nullable();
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
        Schema::dropIfExists('credit_scores');
    }
};
