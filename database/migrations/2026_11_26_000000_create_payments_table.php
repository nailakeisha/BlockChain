<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('payment_id');
            $table->foreignId('contract_id')->references('contract_id')->on('contracts')->cascadeOnDelete();
            $table->string('order_id', 64)->unique();
            $table->string('gateway_transaction_id')->nullable()->index();
            $table->decimal('jumlah', 18, 2);
            $table->string('metode_bayar', 40)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('payment_url')->nullable();
            $table->timestampTz('expired_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();

            $table->index(['contract_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
