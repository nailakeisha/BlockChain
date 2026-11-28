<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('product_id');
            $table->foreignId('vendor_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('sku', 100);
            $table->string('category', 100)->nullable();
            $table->decimal('unit_price', 18, 2);
            $table->integer('stock')->default(0);
            $table->string('status', 30)->default('active');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'sku']);
            $table->index(['vendor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
