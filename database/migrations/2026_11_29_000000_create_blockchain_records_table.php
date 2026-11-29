<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sepolia_document_records')) {
            return;
        }

        Schema::create('sepolia_document_records', function (Blueprint $table): void {
            $table->bigIncrements('blockchain_record_id');
            $table->unsignedBigInteger('contract_id');
            $table->char('doc_hash', 64);
            $table->string('tx_hash', 66)->nullable()->unique();
            $table->string('status', 20)->default('submitting');
            $table->timestampTz('waktu')->nullable();
            $table->timestampsTz();

            $table->unique(['contract_id', 'doc_hash']);
            $table->index(['contract_id', 'waktu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepolia_document_records');
    }
};
