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
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id'); // Groups balanced entries
            $table->unsignedBigInteger('gl_account_id');
            $table->unsignedBigInteger('amount'); // Stored in cents
            $table->enum('type', ['debit', 'credit']);
            $table->date('entry_date');
            $table->text('description');
            
            // Polymorphic relation to any transaction
            $table->string('transaction_type')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            
            // Explicit foreign key to loans (for easier querying)
            $table->unsignedBigInteger('loan_id')->nullable();
            
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->timestamps();
            
            $table->foreign('gl_account_id')->references('id')->on('gl_accounts')->onDelete('restrict');
            $table->foreign('loan_id')->references('id')->on('loans')->onDelete('set null');
            
            $table->index(['batch_id']);
            $table->index(['organization_id', 'entry_date']);
            $table->index(['gl_account_id', 'entry_date']);
            $table->index(['transaction_type', 'transaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
