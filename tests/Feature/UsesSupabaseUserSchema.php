<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

trait UsesSupabaseUserSchema
{
    protected function setUpSupabaseUserSchema(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('payments');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('businesses');
        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('user_id');
            $table->string('user_name', 100);
            $table->string('user_email', 255)->unique();
            $table->string('password');
            $table->string('role');
            $table->string('business_name', 150)->nullable();
            $table->char('nib', 15)->nullable()->unique();
            $table->string('nib_document', 255)->nullable();
            $table->text('business_address')->nullable();
            $table->string('business_category', 100)->nullable();
            $table->string('verification_status')->default('pending');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('update_at')->nullable();
        });
        Schema::create('contracts', function (Blueprint $table): void {
            $table->bigIncrements('contract_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('vendor_id');
            $table->string('contract_name', 150);
            $table->decimal('total_harga', 18, 2);
            $table->date('jadwal_kirim')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('syarat_bayar')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedInteger('versi')->default(1);
            $table->timestamp('waktu_acc')->nullable();
            $table->string('contract_code', 50)->nullable()->unique();
            $table->string('contract_template', 100)->nullable();
            $table->text('description')->nullable();
            $table->json('items')->default('[]');
            $table->string('delivery_time', 50)->nullable();
            $table->text('delivery_address')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->string('payment_scheme', 30)->default('full_payment');
            $table->date('payment_due_date')->nullable();
            $table->text('penalty_clause')->nullable();
            $table->char('document_hash', 64)->nullable()->unique();
            $table->json('document_snapshot')->nullable();
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('payment_id');
            $table->unsignedBigInteger('contract_id');
            $table->string('provider', 30);
            $table->string('order_id', 64)->unique();
            $table->string('transaction_id')->nullable()->index();
            $table->decimal('amount', 18, 2);
            $table->string('status', 30)->default('pending');
            $table->string('provider_status', 40)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->foreign('contract_id')->references('contract_id')->on('contracts')->cascadeOnDelete();
        });
        Schema::enableForeignKeyConstraints();
    }
}
