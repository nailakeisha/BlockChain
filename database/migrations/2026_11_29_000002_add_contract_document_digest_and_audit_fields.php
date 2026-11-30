<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contracts') && ! Schema::hasColumn('contracts', 'document_hash')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->char('document_hash', 64)->nullable();
            });
        }
        if (Schema::hasTable('contracts') && ! Schema::hasColumn('contracts', 'document_snapshot')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->json('document_snapshot')->nullable();
            });
        }

        if (Schema::hasTable('sepolia_document_records') && ! Schema::hasColumn('sepolia_document_records', 'block_number')) {
            Schema::table('sepolia_document_records', function (Blueprint $table): void {
                $table->unsignedBigInteger('block_number')->nullable();
            });
        }

        if (! Schema::hasTable('contract_status_logs')) {
            Schema::create('contract_status_logs', function (Blueprint $table): void {
                $table->bigIncrements('contract_status_log_id');
                $table->unsignedBigInteger('contract_id');
                $table->string('from_status', 30);
                $table->string('to_status', 30);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['contract_id', 'to_status', 'created_at'], 'contract_status_logs_lookup');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_status_logs');

        if (Schema::hasTable('sepolia_document_records') && Schema::hasColumn('sepolia_document_records', 'block_number')) {
            Schema::table('sepolia_document_records', function (Blueprint $table): void {
                $table->dropColumn('block_number');
            });
        }

        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'document_hash')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->dropColumn('document_hash');
            });
        }
        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'document_snapshot')) {
            Schema::table('contracts', function (Blueprint $table): void {
                $table->dropColumn('document_snapshot');
            });
        }
    }
};
