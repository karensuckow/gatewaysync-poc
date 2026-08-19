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
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('gateway');
            $table->string('gateway_transaction_id')->unique();
            $table->bigInteger('amount'); 
            $table->bigInteger('fee')->default(0);
            $table->bigInteger('net_amount')->default(0);
            $table->string('currency', 3); 
            $table->string('status')->index(); 
            $table->timestamp('payment_date');
            $table->string('type')->index();
            $table->string('gateway_customer_id')->nullable()->index();
            $table->string('description')->nullable();
            $table->string('payment_method')->nullable();
            $table->json('metadata')->nullable();
            $table->text('gateway_message')->nullable();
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
